<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (! Auth::user()->isAdmin()) {
            Log::warning('Security: akses tidak sah ke halaman admin.', [
                'user_id' => Auth::id(),
                'role' => Auth::user()->role,
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman tersebut hanya dapat diakses oleh admin.'], 403);
            }

            if (Auth::user()->isPelanggan()) {
                return redirect()->route('user.dashboard')
                    ->with('error', 'Halaman tersebut hanya dapat diakses oleh admin.');
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
