<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();
        if (! $user || ! $user->isSuperAdmin()) {
            Log::warning('Security: akses ditolak ke halaman khusus Super Admin.', [
                'user_id' => $user?->id,
                'role' => $user?->role,
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman ini hanya dapat diakses oleh Admin Utama (Super Admin).'], 403);
            }

            if ($user && $user->isAdmin()) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Akses ditolak. Menu tersebut hanya untuk Admin Utama (Super Admin).');
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
