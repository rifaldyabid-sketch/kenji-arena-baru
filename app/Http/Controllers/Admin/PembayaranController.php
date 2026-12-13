<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Langganan;
use App\Models\Member;
use App\Models\Pembayaran;
use App\Services\MemberService;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        return BookingController::renderUnifiedPage($request, 'pembayaran');
    }

    /** Tampilkan file bukti pembayaran langsung dari storage (tidak bergantung symlink /storage di hosting). */
    public function bukti(Pembayaran $pembayaran)
    {
        abort_unless(request()->user()->canAccessLapangan($pembayaran->booking?->lapangan_id), 403, 'Akses ditolak untuk bukti pembayaran lapangan ini.');
        abort_if(! $pembayaran->bukti || ! Storage::disk('public')->exists($pembayaran->bukti), 404);

        return response()->file(Storage::disk('public')->path($pembayaran->bukti));
    }

    /**
     * Edit data pembayaran (metode, bank/kanal, jenis, jumlah, catatan).
     */
    public function update(Request $request, Pembayaran $pembayaran)
    {
        abort_unless($request->user()->canAccessLapangan($pembayaran->booking?->lapangan_id), 403, 'Akses ditolak untuk transaksi lapangan ini.');

        $data = $request->validate([
            'metode' => 'required|in:transfer_bank,qris,ewallet,tunai',
            'kanal' => 'nullable|string|max:30',
            'jenis' => 'required|in:dp,lunas',
            'jumlah' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:500',
        ]);

        $kanal = match ($data['metode']) {
            'qris' => 'qris',
            'tunai' => 'kasir',
            'transfer_bank' => isset(PaymentConfig::BANK_KANAL[$data['kanal'] ?? '']) ? $data['kanal'] : null,
            'ewallet' => isset(PaymentConfig::EWALLET_KANAL[$data['kanal'] ?? '']) ? $data['kanal'] : null,
            default => null,
        };

        $booking = $pembayaran->booking;
        if ($booking) {
            $terverifikasiLain = (int) $booking->pembayaran()
                ->where('status', 'diverifikasi')
                ->whereKeyNot($pembayaran->id)
                ->sum('jumlah');
            $maksNominal = max(0, (int) $booking->total - $terverifikasiLain);
            if ((int) $data['jumlah'] > $maksNominal) {
                return back()->with('error', 'Nominal pembayaran melebihi sisa tagihan booking (maksimal '.\App\Support\Fmt::rupiah($maksNominal).').');
            }
            $data['jenis'] = ($terverifikasiLain + (int) $data['jumlah']) >= (int) $booking->total ? 'lunas' : 'dp';
        }

        $statusLama = $pembayaran->status;
        $pembayaran->update([
            'metode' => $data['metode'],
            'kanal' => $kanal,
            'jenis' => $data['jenis'],
            'jumlah' => $data['jumlah'],
            'catatan' => $data['catatan'],
        ]);

        $pembayaran->catatRiwayat(
            $statusLama,
            $pembayaran->status,
            $request->user()->id,
            'admin',
            'Data pembayaran diperbarui admin ('.strtoupper($data['jenis']).', '.\App\Support\Fmt::rupiah((int) $data['jumlah']).')'.($data['catatan'] ? ': '.$data['catatan'] : ''),
            $request->ip()
        );

        return back()->with('sukses', 'Data pembayaran berhasil diperbarui.');
    }

    /**
     * Simpan pengaturan rekening bank, QRIS, e-wallet, dan tunai langsung dari menu Pembayaran.
     */
    public function updatePengaturan(Request $request)
    {
        $rules = array_merge(PaymentConfig::validationRules(), [
            'lapangan_id' => 'nullable|integer|exists:lapangan,id',
        ]);
        $data = $request->validate($rules);
        $lapanganId = isset($data['lapangan_id']) ? (int) $data['lapangan_id'] : null;

        if ($request->user()->isOperationalAdmin()) {
            abort_unless($request->user()->canAccessLapangan($lapanganId), 403, 'Anda hanya dapat mengatur metode pembayaran lapangan yang ditugaskan.');
        }

        PaymentConfig::saveFromRequest($request, $data, $lapanganId);

        $namaLapangan = $lapanganId ? \App\Models\Lapangan::whereKey($lapanganId)->value('nama') : null;
        $pesan = $namaLapangan
            ? "Pengaturan bank & metode pembayaran untuk {$namaLapangan} berhasil disimpan."
            : 'Pengaturan bank & metode pembayaran disimpan.';

        \App\Services\SecurityAuditService::logAudit(
            'pengaturan_pembayaran',
            'Admin memperbarui pengaturan rekening/metode pembayaran'.($namaLapangan ? " ({$namaLapangan})" : ''),
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', $pesan);
    }

    /**
     * Verifikasi bukti. Admin bisa sekaligus mengoreksi jenis (DP/lunas) dan jumlah.
     * Setiap perubahan dicatat: siapa yang memverifikasi dan kapan.
     */
    public function verifikasi(Request $request, Pembayaran $pembayaran)
    {
        abort_unless($request->user()->canAccessLapangan($pembayaran->booking?->lapangan_id), 403, 'Akses ditolak untuk transaksi lapangan ini.');

        $data = $request->validate([
            'jenis' => 'required|in:dp,lunas',
            'jumlah' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:500',
        ]);

        $isMemberPayment = false;

        DB::transaction(function () use ($request, $pembayaran, $data, &$isMemberPayment) {
            $statusLama = $pembayaran->status;
            $jenisFinal = $data['jenis'];

            if ($pembayaran->booking) {
                $terverifikasiLain = (int) $pembayaran->booking->pembayaran()
                    ->where('status', 'diverifikasi')
                    ->whereKeyNot($pembayaran->id)
                    ->sum('jumlah');
                $maksNominal = max(0, (int) $pembayaran->booking->total - $terverifikasiLain);
                if ((int) $data['jumlah'] > $maksNominal) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'jumlah' => 'Nominal verifikasi melebihi sisa tagihan booking (maksimal '.\App\Support\Fmt::rupiah($maksNominal).').',
                    ]);
                }
                $jenisFinal = ($terverifikasiLain + (int) $data['jumlah']) >= (int) $pembayaran->booking->total ? 'lunas' : 'dp';
            }

            $pembayaran->update([
                'jenis' => $jenisFinal,
                'jumlah' => $data['jumlah'],
                'catatan' => $data['catatan'] ?? $pembayaran->catatan,
                'status' => 'diverifikasi',
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at' => now(),
            ]);

            $pembayaran->catatRiwayat(
                $statusLama,
                'diverifikasi',
                $request->user()->id,
                'admin',
                $data['catatan'] ?? 'Pembayaran diverifikasi admin ('.strtoupper($jenisFinal).')',
                $request->ip()
            );

            if ($pembayaran->booking) {
                if ($pembayaran->booking->langganan_id) {
                    $isMemberPayment = true;
                    $langganan = Langganan::find($pembayaran->booking->langganan_id);

                    if ($langganan) {
                        $langganan->update(['status' => 'aktif']);
                        Member::whereKey($langganan->member_id)->update(['status' => 'aktif']);

                        Booking::where('langganan_id', $langganan->id)
                            ->whereIn('status', ['menunggu', 'dikonfirmasi'])
                            ->update([
                                'status' => 'dikonfirmasi',
                                'updated_at' => now(),
                            ]);
                    }
                } elseif (in_array($pembayaran->booking->status, ['menunggu', 'dikonfirmasi'], true)) {
                    $pembayaran->booking->update([
                        'status' => 'dikonfirmasi',
                        'booking_status' => 'BOOKED',
                        'payment_status' => $jenisFinal === 'lunas' ? 'LUNAS' : 'DP',
                    ]);
                }
            }
        });

        $pesan = $isMemberPayment
            ? 'Pembayaran member dikonfirmasi. Seluruh jadwal member selama 1 bulan otomatis terkunci (Tidak Tersedia untuk pengguna lain).'
            : 'Pembayaran dikonfirmasi. Status booking ikut diperbarui.';

        \App\Services\SecurityAuditService::logAudit(
            'pembayaran_verifikasi',
            "Admin memverifikasi pembayaran #{$pembayaran->id} (Booking ".($pembayaran->booking?->kode ?? '-').')',
            $request->user(),
            $request
        );

        return back()->with('sukses', $pesan);
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        abort_unless($request->user()->canAccessLapangan($pembayaran->booking?->lapangan_id), 403, 'Akses ditolak untuk transaksi lapangan ini.');

        $data = $request->validate(['catatan' => 'required|string|max:500']);

        DB::transaction(function () use ($request, $pembayaran, $data) {
            $statusLama = $pembayaran->status;
            $pembayaran->update([
                'status' => 'ditolak',
                'catatan' => $data['catatan'],
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at' => now(),
            ]);

            $pembayaran->catatRiwayat(
                $statusLama,
                'ditolak',
                $request->user()->id,
                'admin',
                $data['catatan'],
                $request->ip()
            );

            if ($pembayaran->booking?->langganan_id) {
                $langganan = Langganan::find($pembayaran->booking->langganan_id);
                if ($langganan && $langganan->status === 'aktif') {
                    MemberService::batalkan($langganan);
                }
            }
        });

        \App\Services\SecurityAuditService::logAudit(
            'pembayaran_tolak',
            "Admin menolak pembayaran #{$pembayaran->id} (Booking ".($pembayaran->booking?->kode ?? '-')."): {$data['catatan']}",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', 'Bukti pembayaran ditolak.');
    }
}
