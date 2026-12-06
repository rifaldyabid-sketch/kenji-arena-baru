<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegisteredForBooking
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan daftar atau login terlebih dahulu.'], 401);
            }

            return redirect()->route('daftar')
                ->with('info', 'Silakan daftar akun terlebih dahulu sebelum melakukan booking lapangan.');
        }

        if (! Auth::user()->isPelanggan()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman tersebut hanya dapat diakses oleh pengguna.'], 403);
            }

            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Halaman pemesanan hanya dapat diakses oleh akun pengguna.');
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
