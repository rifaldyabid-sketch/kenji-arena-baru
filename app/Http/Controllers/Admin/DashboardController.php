<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_booking' => Booking::count(),
            'menunggu' => Booking::where('status', 'menunggu')->count(),
            'pembayaran_masuk' => (int) Pembayaran::where('status', 'diverifikasi')->sum('jumlah'),
            'pembayaran_menunggu' => Pembayaran::where('status', 'menunggu')->count(),
            'total_pelanggan' => Booking::distinct()->count('no_hp'),
        ];

        $terbaru = Booking::with('lapangan')->latest()->limit(6)->get();

        return view('admin.dashboard', compact('stats', 'terbaru'));
    }
}
