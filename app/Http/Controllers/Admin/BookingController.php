<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:menunggu,dikonfirmasi,ditolak,selesai',
            'tanggal' => 'nullable|date',
        ]);

        $query = Booking::with(['lapangan', 'pembayaran'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->query('tanggal'));
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('admin.pemesanan.index', compact('bookings'));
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
