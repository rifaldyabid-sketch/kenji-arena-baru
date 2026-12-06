<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Laporan dihitung langsung dari pembayaran yang sudah diverifikasi,
     * jadi tidak ada data pendapatan terpisah yang bisa berbeda dengan transaksi asli.
     */
    public function index(Request $request)
    {
        $data = $request->validate(['bulan' => 'nullable|date_format:Y-m']);

        $awal = Carbon::createFromFormat('Y-m', $data['bulan'] ?? now()->format('Y-m'))->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $harian = Pembayaran::where('status', 'diverifikasi')
            ->whereBetween('diverifikasi_at', [$awal, $akhir])
            ->selectRaw('DATE(diverifikasi_at) as tanggal, SUM(jumlah) as total')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get();

        $totalBulan = (int) $harian->sum('total');

        $bulanan = collect(range(11, 0))->map(function (int $lalu) {
            $mulai = now()->subMonths($lalu)->startOfMonth();

            return [
                'label' => $mulai->format('M Y'),
                'total' => (int) Pembayaran::where('status', 'diverifikasi')
                    ->whereBetween('diverifikasi_at', [$mulai, $mulai->copy()->endOfMonth()])
                    ->sum('jumlah'),
            ];
        });

        $jumlahBooking = Booking::whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $bulanDipilih = $awal->format('Y-m');

        return view('admin.laporan.index', compact('harian', 'totalBulan', 'bulanan', 'jumlahBooking', 'bulanDipilih'));
    }
}
