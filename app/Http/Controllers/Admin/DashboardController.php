<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $scopedLapanganId = $user?->assignedLapanganId();

        $bookingScope = fn ($q) => $q->when(
            $user?->isOperationalAdmin(),
            fn ($sq) => $sq->where('lapangan_id', $scopedLapanganId ?? -1)
        );

        $pembayaranScope = fn ($q) => $q->when(
            $user?->isOperationalAdmin(),
            fn ($sq) => $sq->whereHas('booking', fn ($bq) => $bq->where('lapangan_id', $scopedLapanganId ?? -1))
        );

        $stats = [
            'total_booking' => Booking::tap($bookingScope)->count(),
            'menunggu' => Booking::tap($bookingScope)->where('status', 'menunggu')->count(),
            'pembayaran_masuk' => (int) Pembayaran::tap($pembayaranScope)->where('status', 'diverifikasi')->sum('jumlah'),
            'pembayaran_menunggu' => Pembayaran::tap($pembayaranScope)->where('status', 'menunggu')->count(),
            'total_pelanggan' => Booking::tap($bookingScope)->distinct()->count('no_hp'),
        ];

        $terbaru = Booking::with('lapangan')->tap($bookingScope)->latest()->limit(6)->get();

        return view('admin.dashboard', compact('stats', 'terbaru'));
    }
}
