<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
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
            'status' => 'nullable|in:menunggu,dikonfirmasi,ditolak,selesai,diverifikasi,expired',
            'status_bayar' => 'nullable|in:menunggu,diverifikasi,ditolak,expired',
            'tanggal' => 'nullable|date',
            'lapangan_id' => 'nullable|integer|exists:lapangan,id',
        ]);

        $user = $request->user();
        $assignedLapId = $user?->assignedLapanganId();

        \App\Services\BookingService::expirePendingBookings(
            $user && $user->isOperationalAdmin() ? $assignedLapId : null,
            false
        );

        // Isolasi backend ketat: Admin 1 & Admin 2 hanya boleh mengakses lapangan yang ditugaskan.
        if ($user && $user->isOperationalAdmin()) {
            if ($request->filled('lapangan_id') && (int) $request->query('lapangan_id') !== $assignedLapId) {
                abort(403, 'Anda tidak memiliki akses ke data pemesanan lapangan tersebut.');
            }
            $lapanganList = $assignedLapId ? Lapangan::whereKey($assignedLapId)->get() : collect();
            $lapanganAktifId = $assignedLapId ?? -1;
        } else {
            $lapanganList = Lapangan::orderBy('id')->get();
            $lapanganAktifId = $request->filled('lapangan_id')
                ? (int) $request->query('lapangan_id')
                : ($lapanganList->first()?->id);
        }
        $lapanganAktif = $lapanganList->firstWhere('id', $lapanganAktifId);

        // Hitung jumlah booking aktif (menunggu / dikonfirmasi, belum selesai) per lapangan untuk notification badge di tab lapangan
        $menungguPerLapangan = [];
        foreach ($lapanganList as $lap) {
            $menungguPerLapangan[$lap->id] = Booking::whereNull('langganan_id')
                ->where('lapangan_id', $lap->id)
                ->whereIn('status', ['menunggu', 'dikonfirmasi'])
                ->count();
        }

        // Query terpadu berbasis Booking reguler khusus untuk lapangan yang dipilih
        $statusFilter = $request->query('status_bayar') ?: $request->query('status');
        $bookingQuery = Booking::with(['lapangan', 'pembayaran.verifikator', 'pembayaran.riwayatStatus.pengubah'])
            ->whereNull('langganan_id')
            ->when($lapanganAktifId !== null, fn ($q) => $q->where('lapangan_id', $lapanganAktifId))
            ->latest();

        if ($statusFilter === 'menunggu') {
            $bookingQuery->where(function ($q) {
                $q->where('status', 'menunggu')
                    ->orWhereHas('pembayaran', fn ($pq) => $pq->where('status', 'menunggu'));
            });
        } elseif (in_array($statusFilter, ['dikonfirmasi', 'diverifikasi'], true)) {
            $bookingQuery->where(function ($q) {
                $q->where('status', 'dikonfirmasi')
                    ->orWhereHas('pembayaran', fn ($pq) => $pq->where('status', 'diverifikasi'));
            });
        } elseif ($statusFilter === 'ditolak') {
            $bookingQuery->where(function ($q) {
                $q->whereIn('status', ['ditolak', 'dibatalkan'])
                    ->orWhereHas('pembayaran', fn ($pq) => $pq->where('status', 'ditolak'));
            });
        } elseif ($statusFilter === 'selesai') {
            $bookingQuery->where('status', 'selesai');
        } elseif ($statusFilter === 'expired') {
            $bookingQuery->where('status', 'expired');
        }

        if ($request->filled('tanggal')) {
            $bookingQuery->whereDate('tanggal', $request->query('tanggal'));
        }

        $bookings = $bookingQuery->paginate(15)->withQueryString();
        $pembayaran = $bookings->getCollection()
            ->map(fn (Booking $b) => $b->pembayaran->sortByDesc('id')->first())
            ->filter()
            ->values();

        // Pengaturan rekening bank, QRIS, e-wallet, & tunai terpisah sesuai lapangan yang aktif
        $pengaturan = PaymentConfig::settingsFor($lapanganAktifId);
        $channels = PaymentConfig::channels($lapanganAktifId);

        $bookingStatus = $statusFilter;
        $paymentStatus = $statusFilter;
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
            'pembayaranMenungguCount',
            'lapanganList',
            'lapanganAktif',
            'lapanganAktifId',
            'menungguPerLapangan'
        ));
    }

    public function konfirmasi(Booking $booking)
    {
        abort_unless(request()->user()->canAccessLapangan($booking->lapangan_id), 403, 'Akses ditolak untuk lapangan ini.');

        $booking = \App\Services\BookingService::expireIfNeeded($booking);

        if ($booking->status !== 'menunggu') {
            return back()->with('error', 'Hanya booking berstatus menunggu yang bisa dikonfirmasi.');
        }

        $booking->update([
            'status' => 'dikonfirmasi',
            'booking_status' => 'BOOKED',
        ]);
        \App\Services\SecurityAuditService::logAudit(
            'transaksi_konfirmasi',
            "Admin mengonfirmasi booking {$booking->kode} ({$booking->nama_pelanggan})",
            request()->user(),
            request()
        );

        return back()->with('sukses', "Booking {$booking->kode} dikonfirmasi.");
    }

    public function tolak(Request $request, Booking $booking)
    {
        abort_unless($request->user()->canAccessLapangan($booking->lapangan_id), 403, 'Akses ditolak untuk lapangan ini.');

        $data = $request->validate(['catatan_admin' => 'required|string|max:500']);

        if (! in_array($booking->status, ['menunggu', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Booking ini sudah tidak bisa ditolak.');
        }

        $booking->update([
            'status' => 'ditolak',
            'booking_status' => 'DIBATALKAN',
            'payment_status' => 'DIBATALKAN',
            'catatan_admin' => $data['catatan_admin'],
        ]);

        return back()->with('sukses', "Booking {$booking->kode} ditolak.");
    }

    public function batalkan(Request $request, Booking $booking)
    {
        abort_unless($request->user()->canAccessLapangan($booking->lapangan_id), 403, 'Akses ditolak untuk lapangan ini.');

        if (! in_array($booking->status, ['menunggu', 'dikonfirmasi'], true)) {
            return back()->with('error', 'Booking ini sudah tidak bisa dibatalkan.');
        }

        $alasan = trim((string) $request->input('catatan_admin', ''));
        $catatan = $alasan !== '' ? $alasan : 'Dibatalkan oleh admin.';

        $booking->update([
            'status' => 'ditolak',
            'booking_status' => 'DIBATALKAN',
            'payment_status' => 'DIBATALKAN',
            'catatan_admin' => $catatan,
        ]);

        $pembayaranAktif = $booking->pembayaran()->whereIn('status', ['menunggu', 'diverifikasi'])->get();
        foreach ($pembayaranAktif as $p) {
            $statusLama = $p->status;
            $p->update([
                'status' => 'ditolak',
                'catatan' => $catatan,
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at' => now(),
            ]);
            $p->catatRiwayat(
                $statusLama,
                'ditolak',
                $request->user()->id,
                'admin',
                $catatan,
                $request->ip()
            );
        }

        \App\Services\SecurityAuditService::logAudit(
            'transaksi_batalkan',
            "Admin membatalkan booking {$booking->kode} ({$booking->nama_pelanggan}): {$catatan}",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', "Booking {$booking->kode} dibatalkan dan jadwal kembali tersedia.");
    }

    public function selesai(Booking $booking)
    {
        abort_unless(request()->user()->canAccessLapangan($booking->lapangan_id), 403, 'Akses ditolak untuk lapangan ini.');

        if ($booking->status !== 'dikonfirmasi') {
            return back()->with('error', 'Hanya booking yang sudah dikonfirmasi bisa ditandai selesai.');
        }

        $booking->update([
            'status' => 'selesai',
            'booking_status' => 'SELESAI',
        ]);

        return back()->with('sukses', "Booking {$booking->kode} ditandai selesai.");
    }
}
