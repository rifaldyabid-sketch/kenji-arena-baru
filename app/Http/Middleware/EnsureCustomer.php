<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (! Auth::user()->isPelanggan()) {
            Log::warning('Security: akses tidak sah ke halaman pengguna.', [
                'user_id' => Auth::id(),
                'role' => Auth::user()->role,
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman tersebut hanya dapat diakses oleh pengguna.'], 403);
            }

            if (Auth::user()->isAdmin()) {
                $tujuan = $request->routeIs('user.chat') ? route('admin.chat.index') : route('admin.dashboard');

                return redirect($tujuan)
                    ->with('error', 'Halaman tersebut hanya dapat diakses oleh akun pengguna.');
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
