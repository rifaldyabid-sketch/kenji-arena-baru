<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        return self::renderUnifiedPage($request, 'pembayaran');
    }

    /**
     * Render halaman gabungan Pemesanan & Pembayaran (dipakai bersama oleh /admin/pemesanan dan /admin/pembayaran).
     */
    public static function renderUnifiedPage(Request $request, string $activeTab = 'pemesanan')
    {
        $request->validate([
            'tab' => 'nullable|in:pemesanan,pembayaran',
            'status' => 'nullable|in:menunggu,dikonfirmasi,ditolak,selesai,diverifikasi',
            'status_bayar' => 'nullable|in:menunggu,diverifikasi,ditolak',
            'tanggal' => 'nullable|date',
        ]);

        // Filter Pemesanan reguler (pisahkan dari pemesanan member)
        $bookingQuery = Booking::with(['lapangan', 'pembayaran'])
            ->whereNull('langganan_id')
            ->latest();
        $bookingStatus = $activeTab === 'pemesanan' ? $request->query('status') : null;
        if (in_array($bookingStatus, ['menunggu', 'dikonfirmasi', 'ditolak', 'selesai'], true)) {
            $bookingQuery->where('status', $bookingStatus);
        }
        if ($request->filled('tanggal')) {
            $bookingQuery->whereDate('tanggal', $request->query('tanggal'));
        }
        $bookings = $bookingQuery->paginate(15, ['*'], 'page_booking')->withQueryString();

        // Filter Pembayaran reguler (pemesanan member dikelola di menu Member)
        $paymentQuery = Pembayaran::with(['booking.lapangan', 'verifikator'])
            ->whereHas('booking', fn ($q) => $q->whereNull('langganan_id'))
            ->latest();
        $paymentStatus = $request->query('status_bayar')
            ?: ($activeTab === 'pembayaran' ? $request->query('status') : null);
        if (in_array($paymentStatus, ['menunggu', 'diverifikasi', 'ditolak'], true)) {
            $paymentQuery->where('status', $paymentStatus);
        }
        $pembayaran = $paymentQuery->paginate(15, ['*'], 'page_bayar')->withQueryString();

        $pengaturan = Setting::pluck('value', 'key');
        $channels = PaymentConfig::channels();

        $bookingMenungguCount = Booking::whereNull('langganan_id')->where('status', 'menunggu')->count();
        $pembayaranMenungguCount = Pembayaran::where('status', 'menunggu')
            ->whereHas('booking', fn ($q) => $q->whereNull('langganan_id'))
            ->count();

        return view('admin.pemesanan.index', compact(
            'bookings',
            'pembayaran',
            'pengaturan',
            'channels',
            'activeTab',
            'bookingStatus',
            'paymentStatus',
            'bookingMenungguCount',
            'pembayaranMenungguCount'
        ));
    }

    public function konfirmasi(Booking $booking)
    {
        if ($booking->status !== 'menunggu') {
            return back()->with('error', 'Hanya booking berstatus menunggu yang bisa dikonfirmasi.');
        }

        $booking->update(['status' => 'dikonfirmasi']);

        return back()->with('sukses', "Booking {$booking->kode} dikonfirmasi.");
    }

    public function tolak(Request $request, Booking $booking)
    {
        $data = $request->validate(['catatan_admin' => 'required|string|max:500']);

        if (! in_array($booking->status, ['menunggu', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Booking ini sudah tidak bisa ditolak.');
        }

        $booking->update(['status' => 'ditolak', 'catatan_admin' => $data['catatan_admin']]);

        return back()->with('sukses', "Booking {$booking->kode} ditolak.");
    }

    public function selesai(Booking $booking)
    {
        if ($booking->status !== 'dikonfirmasi') {
            return back()->with('error', 'Hanya booking yang sudah dikonfirmasi bisa ditandai selesai.');
        }

        $booking->update(['status' => 'selesai']);

        return back()->with('sukses', "Booking {$booking->kode} ditandai selesai.");
    }
}
