<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:menunggu,diverifikasi,ditolak']);

        $query = Pembayaran::with(['booking.lapangan', 'verifikator'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $pembayaran = $query->paginate(15)->withQueryString();
        $pengaturan = Setting::pluck('value', 'key');
        $channels = PaymentConfig::channels();

        return view('admin.pembayaran.index', compact('pembayaran', 'pengaturan', 'channels'));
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
        $data = $request->validate(PaymentConfig::validationRules());

        PaymentConfig::saveFromRequest($request, $data);

        return back()->with('sukses', 'Pengaturan bank & metode pembayaran disimpan.');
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

        DB::transaction(function () use ($request, $pembayaran, $data) {
            $pembayaran->update([
                'jenis' => $data['jenis'],
                'jumlah' => $data['jumlah'],
                'catatan' => $data['catatan'] ?? $pembayaran->catatan,
                'status' => 'diverifikasi',
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_at' => now(),
            ]);

            if ($pembayaran->booking && $pembayaran->booking->status === 'menunggu') {
                $pembayaran->booking->update(['status' => 'dikonfirmasi']);
            }
        });

        return back()->with('sukses', 'Pembayaran dikonfirmasi. Status booking ikut diperbarui.');
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate(['catatan' => 'required|string|max:500']);

        $pembayaran->update([
            'status' => 'ditolak',
            'catatan' => $data['catatan'],
            'diverifikasi_oleh' => $request->user()->id,
            'diverifikasi_at' => now(),
        ]);

        return back()->with('sukses', 'Bukti pembayaran ditolak.');
    }
}
