<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;
use App\Services\BookingService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $scopedLapanganId = $user?->assignedLapanganId();

        BookingService::expirePendingBookings($user?->isOperationalAdmin() ? $scopedLapanganId : null, false);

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
            'berhasil' => Booking::tap($bookingScope)->whereIn('status', ['dikonfirmasi', 'selesai'])->count(),
            'kedaluwarsa' => Booking::tap($bookingScope)->where('status', 'expired')->count(),
            'dibatalkan' => Booking::tap($bookingScope)->whereIn('status', ['ditolak', 'dibatalkan'])->count(),
            'pembayaran_masuk' => (int) Pembayaran::tap($pembayaranScope)->where('status', 'diverifikasi')->sum('jumlah'),
            'pembayaran_menunggu' => Pembayaran::tap($pembayaranScope)->where('status', 'menunggu')->count(),
            'total_pelanggan' => Booking::tap($bookingScope)->distinct()->count('no_hp'),
        ];

        $terbaru = Booking::with(['lapangan', 'pembayaran'])->tap($bookingScope)->latest()->limit(8)->get();
        $kedaluwarsaTerbaru = Booking::with('lapangan')
            ->tap($bookingScope)
            ->where('status', 'expired')
            ->orderByDesc('expired_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $lapanganTarif = \App\Models\Lapangan::query()
            ->when($user?->isOperationalAdmin(), fn ($q) => $q->where('id', $scopedLapanganId ?? -1))
            ->orderBy('id')
            ->get();

        return view('admin.dashboard', compact('stats', 'terbaru', 'kedaluwarsaTerbaru', 'lapanganTarif'));
    }
}
