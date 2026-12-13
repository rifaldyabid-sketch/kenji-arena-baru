<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Services\BookingRecapService;
use App\Support\Fmt;
use App\Support\SimplePdfExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class RekapanController extends Controller
{
    private function scopedFilters(Request $request): array
    {
        $filters = BookingRecapService::parseFilters($request);
        $user = $request->user();

        if ($user && $user->isOperationalAdmin()) {
            $assignedId = $user->assignedLapanganId();
            if ($request->filled('lapangan_id') && (int) $request->query('lapangan_id') !== $assignedId) {
                abort(403, 'Anda hanya dapat mengakses laporan pendapatan lapangan yang ditugaskan.');
            }
            $filters['lapangan_id'] = $assignedId ?? -1;
        } elseif ($filters['lapangan_id'] === null) {
            // Pisahkan laporan pendapatan per lapangan: default langsung ke Lapangan 1 agar data antar lapangan tidak tercampur.
            $firstLapanganId = BookingRecapService::arenas()->first()?->id;
            if ($firstLapanganId !== null) {
                $filters['lapangan_id'] = (int) $firstLapanganId;
            }
        }

        return $filters;
    }

    public function index(Request $request)
    {
        $filters = $this->scopedFilters($request);

        // Ringkasan & keuangan dihitung dari seluruh booking pada periode + lapangan terpilih (tidak terpotong pagination).
        $allForPeriod = BookingRecapService::baseQuery($filters, false)->get();
        $summary = BookingRecapService::summarize($allForPeriod);

        // Data tabel mengikuti seluruh filter (bulan, tahun, status, lapangan, pencarian, pengurutan).
        $tableQuery = BookingRecapService::applySort(
            BookingRecapService::baseQuery($filters, true),
            $filters['urut']
        );
        $bookings = $tableQuery->paginate(15)->withQueryString();

        $chart = BookingRecapService::monthlyChartData($filters['tahun'], $filters['lapangan_id']);
        $years = BookingRecapService::availableYears($filters['tahun']);
        $arenas = $request->user()->isOperationalAdmin()
            ? BookingRecapService::arenas()->where('id', $request->user()->assignedLapanganId())->values()
            : BookingRecapService::arenas();
        $periodLabel = BookingRecapService::periodLabel($filters);

        // Hitung jumlah booking per lapangan pada periode aktif untuk badge tab pemisah lapangan
        [$awalPeriode, $akhirPeriode] = BookingRecapService::periodRange($filters);
        $countsByLapangan = Booking::query()
            ->whereIn('lapangan_id', $arenas->pluck('id'))
            ->whereBetween('created_at', [$awalPeriode, $akhirPeriode])
            ->selectRaw('lapangan_id, COUNT(*) as total')
            ->groupBy('lapangan_id')
            ->pluck('total', 'lapangan_id');

        return view('admin.rekapan.index', [
            'filters' => $filters,
            'ringkasan' => $summary['ringkasan'],
            'keuangan' => $summary['keuangan'],
            'bookings' => $bookings,
            'chart' => $chart,
            'years' => $years,
            'arenas' => $arenas,
            'countsByLapangan' => $countsByLapangan,
            'bulanList' => BookingRecapService::BULAN_LABELS,
            'periodLabel' => $periodLabel,
        ]);
    }

    public function cetak(Request $request)
    {
        $filters = $this->scopedFilters($request);
        $allForPeriod = BookingRecapService::baseQuery($filters, false)->get();
        $summary = BookingRecapService::summarize($allForPeriod);

        $bookings = BookingRecapService::applySort(
            BookingRecapService::baseQuery($filters, true),
            $filters['urut']
        )->get();

        $periodLabel = BookingRecapService::periodLabel($filters);
        $brandName = (string) Setting::get('nama_brand', 'Kenji Arena');
        $alamat = (string) Setting::get('alamat', '');

        return view('admin.rekapan.cetak', [
            'filters' => $filters,
            'ringkasan' => $summary['ringkasan'],
            'keuangan' => $summary['keuangan'],
            'bookings' => $bookings,
            'periodLabel' => $periodLabel,
            'brandName' => $brandName,
            'alamat' => $alamat,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $filters = $this->scopedFilters($request);
        $allForPeriod = BookingRecapService::baseQuery($filters, false)->get();
        $summary = BookingRecapService::summarize($allForPeriod);

        $bookings = BookingRecapService::applySort(
            BookingRecapService::baseQuery($filters, true),
            $filters['urut']
        )->get();

        $periodLabel = BookingRecapService::periodLabel($filters);
        $brandName = (string) Setting::get('nama_brand', 'Kenji Arena');

        $suffix = $filters['bulan'] !== null
            ? sprintf('%04d-%02d', $filters['tahun'], $filters['bulan'])
            : sprintf('%04d', $filters['tahun']);

        $html = view('admin.rekapan.excel', [
            'brandName' => $brandName,
            'periodLabel' => $periodLabel,
            'ringkasan' => $summary['ringkasan'],
            'keuangan' => $summary['keuangan'],
            'bookings' => $bookings,
        ])->render();

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekapan-pemesanan-'.$suffix.'.xls"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->scopedFilters($request);
        $allForPeriod = BookingRecapService::baseQuery($filters, false)->get();
        $summary = BookingRecapService::summarize($allForPeriod);

        $bookings = BookingRecapService::applySort(
            BookingRecapService::baseQuery($filters, true),
            $filters['urut']
        )->get();

        $periodLabel = BookingRecapService::periodLabel($filters);
        $brandName = (string) Setting::get('nama_brand', 'Kenji Arena');
        $r = $summary['ringkasan'];
        $k = $summary['keuangan'];

        $summaryRows = [
            [
                'Total Booking: '.$r['total'],
                'Menunggu: '.$r['menunggu'],
                'Dikonfirmasi: '.$r['dikonfirmasi'],
                'Selesai: '.$r['selesai'],
                'Dibatalkan: '.$r['dibatalkan'],
            ],
            [
                'Total Nilai Booking: '.Fmt::rupiah($k['total_nilai_booking']),
                'Pembayaran Diterima: '.Fmt::rupiah($k['pembayaran_diterima']),
                'Belum Lunas: '.Fmt::rupiah($k['pembayaran_belum_lunas']),
                'Nilai Dibatalkan: '.Fmt::rupiah($k['nilai_dibatalkan']),
            ],
        ];

        $headers = ['No', 'Kode', 'Pelanggan', 'Arena', 'Tgl Booking', 'Tgl Pakai', 'Jam', 'Durasi', 'Total', 'Status', 'Bayar'];
        $colWidths = [24, 62, 102, 118, 66, 66, 68, 42, 74, 88, 76];

        $rows = [];
        foreach ($bookings as $i => $b) {
            /** @var Booking $b */
            $durasi = max(1, (int) $b->jam_selesai - (int) $b->jam_mulai);
            $rows[] = [
                (string) ($i + 1),
                (string) $b->kode,
                (string) $b->nama_pelanggan,
                (string) ($b->lapangan?->nama ?? '-'),
                $b->created_at?->format('d/m/Y') ?? '-',
                $b->tanggal?->format('d/m/Y') ?? '-',
                sprintf('%02d:00-%02d:00', $b->jam_mulai, $b->jam_selesai),
                $durasi.' jam',
                Fmt::rupiah((int) $b->total),
                BookingRecapService::statusLabel((string) $b->status),
                BookingRecapService::paymentStatusFor($b),
            ];
        }

        $pdfBinary = SimplePdfExporter::buildTableReport(
            $brandName,
            'LAPORAN PENDAPATAN',
            $periodLabel,
            $summaryRows,
            $headers,
            $colWidths,
            $rows
        );

        $suffix = $filters['bulan'] !== null
            ? sprintf('%04d-%02d', $filters['tahun'], $filters['bulan'])
            : sprintf('%04d', $filters['tahun']);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="rekapan-pemesanan-'.$suffix.'.pdf"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function resetForm(Request $request)
    {
        $tahunAktif = (int) $request->query('tahun', now()->year);
        $bulanAktif = $request->filled('bulan') ? (int) $request->query('bulan') : (int) now()->month;

        $stats = [
            'total_booking' => Booking::count(),
            'menunggu' => Booking::where('status', 'menunggu')->count(),
            'dikonfirmasi' => Booking::where('status', 'dikonfirmasi')->count(),
            'selesai' => Booking::where('status', 'selesai')->count(),
            'dibatalkan' => Booking::whereIn('status', ['ditolak', 'dibatalkan'])->count(),
            'total_pembayaran' => Pembayaran::count(),
        ];

        return view('admin.rekapan.reset', [
            'stats' => $stats,
            'bulanList' => BookingRecapService::BULAN_LABELS,
            'years' => BookingRecapService::availableYears($tahunAktif),
            'arenas' => BookingRecapService::arenas(),
            'tahunAktif' => $tahunAktif,
            'bulanAktif' => $bulanAktif,
        ]);
    }

    public function resetExecute(Request $request)
    {
        $data = $request->validate([
            'cakupan' => 'required|in:periode,semua',
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'required_if:cakupan,periode|nullable|integer|min:2020|max:2100',
            'status' => 'nullable|in:semua,selesai_batal,menunggu,dikonfirmasi,selesai,ditolak',
            'lapangan_id' => 'nullable|integer|exists:lapangan,id',
            'konfirmasi_teks' => 'required|string',
            'password_admin' => 'required|string',
        ], [
            'konfirmasi_teks.required' => 'Ketik kata RESET untuk mengonfirmasi penghapusan arsip.',
            'password_admin.required' => 'Password admin wajib diisi untuk keamanan.',
        ]);

        if (strtoupper(trim($data['konfirmasi_teks'])) !== 'RESET') {
            return back()
                ->withErrors(['konfirmasi_teks' => 'Konfirmasi tidak sesuai. Ketik tepat kata RESET.'])
                ->withInput($request->except('password_admin'));
        }

        if (! Hash::check($data['password_admin'], (string) $request->user()->password)) {
            return back()
                ->withErrors(['password_admin' => 'Password admin salah. Reset arsip dibatalkan.'])
                ->withInput($request->except('password_admin'));
        }

        $query = Booking::query();
        $keteranganPeriode = 'Seluruh Arsip';

        if ($data['cakupan'] === 'periode') {
            $filters = [
                'bulan' => filled($data['bulan'] ?? null) ? (int) $data['bulan'] : null,
                'tahun' => (int) $data['tahun'],
            ];
            [$awal, $akhir] = BookingRecapService::periodRange($filters);
            $query->whereBetween('created_at', [$awal, $akhir]);
            $keteranganPeriode = BookingRecapService::periodLabel($filters);
        }

        if (! empty($data['lapangan_id'])) {
            $query->where('lapangan_id', (int) $data['lapangan_id']);
        }

        $statusFilter = $data['status'] ?? 'semua';
        if ($statusFilter === 'selesai_batal') {
            $query->whereIn('status', ['selesai', 'ditolak', 'dibatalkan']);
        } elseif ($statusFilter === 'ditolak') {
            $query->whereIn('status', ['ditolak', 'dibatalkan']);
        } elseif ($statusFilter !== 'semua') {
            $query->where('status', $statusFilter);
        }

        $bookingIds = $query->pluck('id')->all();

        if (count($bookingIds) === 0) {
            return back()
                ->with('error', 'Tidak ada data rekapan yang cocok dengan kriteria reset yang dipilih.')
                ->withInput($request->except('password_admin'));
        }

        $buktiFiles = [];

        DB::transaction(function () use ($bookingIds, &$buktiFiles) {
            $buktiFiles = Pembayaran::whereIn('booking_id', $bookingIds)
                ->whereNotNull('bukti')
                ->pluck('bukti')
                ->all();

            if (Schema::hasTable('chat_messages') && Schema::hasColumn('chat_messages', 'booking_id')) {
                ChatMessage::whereIn('booking_id', $bookingIds)->update(['booking_id' => null]);
            }

            Pembayaran::whereIn('booking_id', $bookingIds)->delete();
            Booking::whereIn('id', $bookingIds)->delete();
        });

        foreach ($buktiFiles as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        Log::warning('Security: admin mereset arsip rekapan pemesanan.', [
            'admin_id' => $request->user()->id,
            'cakupan' => $data['cakupan'],
            'periode' => $keteranganPeriode,
            'status_filter' => $statusFilter,
            'deleted_count' => count($bookingIds),
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.rekapan.index')
            ->with('sukses', 'Arsip rekapan berhasil direset: '.count($bookingIds).' data booking ('.$keteranganPeriode.') telah dihapus.');
    }
}
