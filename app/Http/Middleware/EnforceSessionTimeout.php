<?php

namespace App\Http\Middleware;

use App\Services\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionTimeout
{
    /** Batas waktu tidak aktif sebelum sesi direset: 10 menit (600 detik). */
    public const MAX_IDLE_SECONDS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user && ! $user->isActive()) {
                return $this->forceRelogin($request, 'Akun Anda telah dinonaktifkan oleh admin.');
            }

            $now = now()->timestamp;
            $lastActivity = (int) $request->session()->get('auth_last_activity', 0);
            $maxIdleSeconds = max(60, (int) SecurityAuditService::setting('sec_session_timeout_minutes') * 60);

            // Bind sesi ke sidik jari User-Agent untuk mencegah session hijacking lintas browser.
            $uaHash = self::userAgentHash($request);
            $storedUa = $request->session()->get('auth_user_agent');
            if (is_string($storedUa) && $storedUa !== '' && ! hash_equals($storedUa, $uaHash)) {
                SecurityAuditService::logAudit(
                    'session_hijack_blocked',
                    'Sesi dihentikan otomatis karena perubahan User-Agent/perangkat.',
                    $user,
                    $request,
                    'diblokir',
                    true
                );
                Log::warning('Security: sesi ditolak karena perubahan User-Agent.', [
                    'user_id' => Auth::id(),
                    'ip' => $request->ip(),
                    'path' => $request->path(),
                ]);

                return $this->forceRelogin($request, 'Sesi tidak valid. Silakan login kembali.');
            }
            if (! is_string($storedUa) || $storedUa === '') {
                $request->session()->put('auth_user_agent', $uaHash);
            }

            if ($lastActivity > 0 && ($now - $lastActivity) >= $maxIdleSeconds) {
                return $this->forceRelogin($request, 'Sesi Anda telah berakhir. Silakan login kembali.');
            }

            if (! $this->isBackgroundPolling($request)) {
                $request->session()->put('auth_last_activity', $now);
            }
        }

        $response = $next($request);

        if (Auth::check()) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }

    private function forceRelogin(Request $request, string $message): Response
    {
        $recallerCookie = self::clearSession($request);

        if ($request->expectsJson()) {
            return response()
                ->json([
                    'message' => $message,
                    'redirect' => route('login'),
                ], 401)
                ->withCookie($recallerCookie);
        }

        return redirect()
            ->route('login')
            ->withCookie($recallerCookie)
            ->with('error', $message)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public static function userAgentHash(Request $request): string
    {
        return hash('sha256', (string) $request->userAgent());
    }

    /** Hapus semua sesi aktif milik user tertentu (misal saat ganti password atau ubah role). */
    public static function revokeUserSessions(int $userId, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = config('session.table', 'sessions');
        DB::table($table)
            ->where('user_id', $userId)
            ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }

    private function isBackgroundPolling(Request $request): bool
    {
        return $request->isMethod('GET') && (
            $request->routeIs(
                'user.chat.unread',
                'user.chat.messages',
                'user.notifikasi.index',
                'admin.chat.unread',
                'admin.chat.threads',
                'admin.chat.messages',
                'admin.notifikasi.index'
            )
        );
    }

    /** Hapus sesi, remember_token, data tabel sessions, dan kembalikan cookie penghapus recaller. */
    public static function clearSession(Request $request): SymfonyCookie
    {
        $user = $request->user();
        $oldSessionId = $request->session()->getId();

        if ($user) {
            $user->forceFill(['remember_token' => null])->save();
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if (config('session.driver') === 'database') {
            $table = config('session.table', 'sessions');
            DB::table($table)
                ->where('id', $oldSessionId)
                ->when($user, fn ($q) => $q->orWhere('user_id', $user->id))
                ->delete();
        }

        return Cookie::forget(Auth::guard('web')->getRecallerName());
    }
}
