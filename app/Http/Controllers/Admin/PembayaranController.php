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
        abort_if(! $pembayaran->bukti || ! Storage::disk('public')->exists($pembayaran->bukti), 404);

        return response()->file(Storage::disk('public')->path($pembayaran->bukti));
    }

    /**
     * Edit data pembayaran (metode, bank/kanal, jenis, jumlah, catatan).
     */
    public function update(Request $request, Pembayaran $pembayaran)
    {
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

        $pembayaran->update([
            'metode' => $data['metode'],
            'kanal' => $kanal,
            'jenis' => $data['jenis'],
            'jumlah' => $data['jumlah'],
            'catatan' => $data['catatan'],
        ]);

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

        PaymentConfig::saveFromRequest($request, $data, $lapanganId);

        $namaLapangan = $lapanganId ? \App\Models\Lapangan::whereKey($lapanganId)->value('nama') : null;
        $pesan = $namaLapangan
            ? "Pengaturan bank & metode pembayaran untuk {$namaLapangan} berhasil disimpan."
            : 'Pengaturan bank & metode pembayaran disimpan.';

        return back()->with('sukses', $pesan);
    }

    /**
     * Verifikasi bukti. Admin bisa sekaligus mengoreksi jenis (DP/lunas) dan jumlah.
     * Setiap perubahan dicatat: siapa yang memverifikasi dan kapan.
     */
    public function verifikasi(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'jenis' => 'required|in:dp,lunas',
            'jumlah' => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:500',
        ]);

        $isMemberPayment = false;

        DB::transaction(function () use ($request, $pembayaran, $data, &$isMemberPayment) {
            $pembayaran->update([
                'jenis' => $data['jenis'],
                'jumlah' => $data['jumlah'],
                'catatan' => $data['catatan'] ?? $pembayaran->catatan,
                'status' => 'diverifikasi',
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at' => now(),
            ]);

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
                } elseif ($pembayaran->booking->status === 'menunggu') {
                    $pembayaran->booking->update(['status' => 'dikonfirmasi']);
                }
            }
        });

        $pesan = $isMemberPayment
            ? 'Pembayaran member dikonfirmasi. Seluruh jadwal member selama 1 bulan otomatis terkunci (Tidak Tersedia untuk pengguna lain).'
            : 'Pembayaran dikonfirmasi. Status booking ikut diperbarui.';

        return back()->with('sukses', $pesan);
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate(['catatan' => 'required|string|max:500']);

        DB::transaction(function () use ($request, $pembayaran, $data) {
            $pembayaran->update([
                'status' => 'ditolak',
                'catatan' => $data['catatan'],
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at' => now(),
            ]);

            if ($pembayaran->booking?->langganan_id) {
                $langganan = Langganan::find($pembayaran->booking->langganan_id);
                if ($langganan && $langganan->status === 'aktif') {
                    MemberService::batalkan($langganan);
                }
            }
        });

        return back()->with('sukses', 'Bukti pembayaran ditolak.');
    }
}
