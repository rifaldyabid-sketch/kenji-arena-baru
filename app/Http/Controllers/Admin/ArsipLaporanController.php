<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\RevenueArchive;
use App\Models\Setting;
use App\Services\BookingRecapService;
use App\Services\RevenueArchiveService;
use App\Support\Fmt;
use App\Support\SimplePdfExporter;
use Illuminate\Http\Request;

class ArsipLaporanController extends Controller
{
    private function ensureCanAccessLapangan(Request $request, int $lapanganId): void
    {
        $user = $request->user();
        if (! $user || ! $user->canAccessLapangan($lapanganId)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses arsip laporan lapangan ini.');
        }
    }

    private function allowedLapanganList(Request $request)
    {
        $user = $request->user();
        $query = Lapangan::orderBy('id');

        if ($user && $user->isOperationalAdmin()) {
            $assignedId = $user->assignedLapanganId();
            $query->where('id', $assignedId ?? -1);
        }

        return $query->get();
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'lapangan_id' => 'nullable|integer|exists:lapangan,id',
            'tahun' => 'nullable|integer|min:2020|max:2100',
            'bulan' => 'nullable|integer|min:1|max:12',
        ]);

        $user = $request->user();
        $lapanganList = $this->allowedLapanganList($request);

        if ($request->filled('lapangan_id')) {
            $selectedLapanganId = (int) $data['lapangan_id'];
            $this->ensureCanAccessLapangan($request, $selectedLapanganId);
        } else {
            $selectedLapanganId = $lapanganList->first()?->id;
        }

        $filterTahun = $request->filled('tahun') ? (int) $data['tahun'] : null;
        $filterBulan = $request->filled('bulan') ? (int) $data['bulan'] : null;

        $selectedLapangan = $lapanganList->firstWhere('id', $selectedLapanganId);

        $archivesQuery = RevenueArchive::query()
            ->when($selectedLapanganId !== null, fn ($q) => $q->where('lapangan_id', $selectedLapanganId))
            ->when($filterTahun !== null, fn ($q) => $q->where('tahun', $filterTahun))
            ->when($filterBulan !== null, fn ($q) => $q->where('bulan', $filterBulan))
            ->orderByDesc('tahun')
            ->orderByDesc('bulan');

        $archives = $selectedLapanganId !== null ? $archivesQuery->get() : collect();

        // Kelompokkan arsip berdasarkan Tahun -> Bulan (terbaru di atas)
        $groupedByYear = $archives->groupBy('tahun');

        // Hitung jumlah arsip per lapangan untuk badge tab (hanya lapangan yang diizinkan)
        $countsByLapangan = RevenueArchive::query()
            ->whereIn('lapangan_id', $lapanganList->pluck('id'))
            ->selectRaw('lapangan_id, COUNT(*) as total')
            ->groupBy('lapangan_id')
            ->pluck('total', 'lapangan_id');

        $dbYears = RevenueArchive::query()
            ->whereIn('lapangan_id', $lapanganList->pluck('id'))
            ->distinct()
            ->pluck('tahun')
            ->map(fn ($y) => (int) $y)
            ->all();

        $currentYear = (int) now()->year;
        $years = collect(array_merge([$currentYear, $currentYear + 1, $currentYear + 2, 2026, 2027, 2028], $dbYears))
            ->unique()
            ->sortDesc()
            ->values();

        return view('admin.arsip.index', [
            'lapanganList' => $lapanganList,
            'selectedLapangan' => $selectedLapangan,
            'selectedLapanganId' => $selectedLapanganId,
            'countsByLapangan' => $countsByLapangan,
            'groupedByYear' => $groupedByYear,
            'archives' => $archives,
            'years' => $years,
            'bulanList' => BookingRecapService::BULAN_LABELS,
            'filterTahun' => $filterTahun,
            'filterBulan' => $filterBulan,
            'defaultTahun' => $currentYear,
            'defaultBulan' => (int) now()->month,
            'isSuperAdmin' => $user->isSuperAdmin(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lapangan_id' => 'required|integer|exists:lapangan,id',
            'tahun' => 'required|integer|min:2020|max:2100',
            'bulan' => 'required|integer|min:1|max:12',
            'catatan' => 'nullable|string|max:500',
        ], [
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'tahun.required' => 'Tahun arsip wajib dipilih.',
            'bulan.required' => 'Bulan arsip wajib dipilih.',
        ]);

        $this->ensureCanAccessLapangan($request, (int) $data['lapangan_id']);

        $lapangan = Lapangan::findOrFail((int) $data['lapangan_id']);

        $result = RevenueArchiveService::archivePeriod(
            $lapangan,
            (int) $data['tahun'],
            (int) $data['bulan'],
            $request->user(),
            false,
            false,
            filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
            $request
        );

        if ($result['status'] === 'duplicate' || $result['status'] === 'locked') {
            return redirect()
                ->route('admin.arsip.show', $result['archive'])
                ->with('info', $result['message']);
        }

        return redirect()
            ->route('admin.arsip.show', $result['archive'])
            ->with('sukses', $result['message']);
    }

    public function show(Request $request, RevenueArchive $arsip)
    {
        $this->ensureCanAccessLapangan($request, (int) $arsip->lapangan_id);

        $arsip->load(['lapangan', 'archivedByUser', 'disahkanByUser', 'logs']);

        return view('admin.arsip.show', [
            'arsip' => $arsip,
            'transaksi' => $arsip->riwayat_transaksi ?? [],
        ]);
    }

    public function refresh(Request $request, RevenueArchive $arsip)
    {
        $this->ensureCanAccessLapangan($request, (int) $arsip->lapangan_id);

        if ($arsip->isLocked()) {
            return back()->with('error', 'Arsip ini sudah disahkan dan tidak boleh diubah lagi.');
        }

        $lapangan = $arsip->lapangan ?? Lapangan::findOrFail($arsip->lapangan_id);

        $result = RevenueArchiveService::archivePeriod(
            $lapangan,
            (int) $arsip->tahun,
            (int) $arsip->bulan,
            $request->user(),
            false,
            true,
            $arsip->catatan,
            $request
        );

        return back()->with('sukses', $result['message']);
    }

    public function finalize(Request $request, RevenueArchive $arsip)
    {
        $this->ensureCanAccessLapangan($request, (int) $arsip->lapangan_id);

        if ($arsip->isLocked()) {
            return back()->with('info', 'Arsip ini sudah disahkan sebelumnya.');
        }

        RevenueArchiveService::finalize($arsip, $request->user(), $request);

        return back()->with('sukses', "Arsip {$arsip->lapangan_nama} periode {$arsip->periode_label} berhasil disahkan dan dikunci.");
    }

    public function cetak(Request $request, RevenueArchive $arsip)
    {
        $this->ensureCanAccessLapangan($request, (int) $arsip->lapangan_id);

        return view('admin.arsip.cetak', [
            'arsip' => $arsip,
            'transaksi' => $arsip->riwayat_transaksi ?? [],
            'brandName' => (string) Setting::get('nama_brand', 'Kenji Arena'),
            'alamat' => (string) Setting::get('alamat', ''),
        ]);
    }

    public function exportExcel(Request $request, RevenueArchive $arsip)
    {
        $this->ensureCanAccessLapangan($request, (int) $arsip->lapangan_id);

        RevenueArchiveService::recordLog(
            $arsip,
            'unduh_excel',
            "Mengunduh Excel arsip {$arsip->lapangan_nama} periode {$arsip->periode_label}.",
            $request->user()
        );

        $brandName = (string) Setting::get('nama_brand', 'Kenji Arena');
        $html = view('admin.arsip.excel', [
            'arsip' => $arsip,
            'transaksi' => $arsip->riwayat_transaksi ?? [],
            'brandName' => $brandName,
        ])->render();

        $slugLap = preg_replace('/[^a-z0-9]+/i', '-', strtolower($arsip->lapangan_nama));
        $filename = sprintf('arsip-%s-%04d-%02d.xls', trim($slugLap, '-'), $arsip->tahun, $arsip->bulan);

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportPdf(Request $request, RevenueArchive $arsip)
    {
        $this->ensureCanAccessLapangan($request, (int) $arsip->lapangan_id);

        RevenueArchiveService::recordLog(
            $arsip,
            'unduh_pdf',
            "Mengunduh PDF arsip {$arsip->lapangan_nama} periode {$arsip->periode_label}.",
            $request->user()
        );

        $brandName = (string) Setting::get('nama_brand', 'Kenji Arena');
        $pdfBinary = $this->buildSingleArchivePdf($arsip, $brandName);

        $slugLap = preg_replace('/[^a-z0-9]+/i', '-', strtolower($arsip->lapangan_nama));
        $filename = sprintf('arsip-%s-%04d-%02d.pdf', trim($slugLap, '-'), $arsip->tahun, $arsip->bulan);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function downloadPeriod(Request $request)
    {
        $data = $request->validate([
            'lapangan_id' => 'required|integer|exists:lapangan,id',
            'tahun' => 'required|integer|min:2020|max:2100',
            'bulan' => 'nullable|integer|min:1|max:12',
            'format' => 'required|in:pdf,excel',
        ]);

        $lapanganId = (int) $data['lapangan_id'];
        $this->ensureCanAccessLapangan($request, $lapanganId);

        $lapangan = Lapangan::findOrFail($lapanganId);
        $tahun = (int) $data['tahun'];
        $bulan = $request->filled('bulan') ? (int) $data['bulan'] : null;

        $archives = RevenueArchive::query()
            ->where('lapangan_id', $lapangan->id)
            ->where('tahun', $tahun)
            ->when($bulan !== null, fn ($q) => $q->where('bulan', $bulan))
            ->orderBy('bulan')
            ->get();

        if ($archives->isEmpty()) {
            return back()->with('error', 'Belum ada arsip tersimpan pada periode dan lapangan yang dipilih.');
        }

        $brandName = (string) Setting::get('nama_brand', 'Kenji Arena');
        $periodTitle = $bulan !== null
            ? (BookingRecapService::BULAN_LABELS[$bulan] ?? $bulan).' '.$tahun
            : 'Tahun '.$tahun;
        $slugLap = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($lapangan->nama)), '-');

        if ($data['format'] === 'excel') {
            $html = view('admin.arsip.excel-periode', [
                'brandName' => $brandName,
                'lapangan' => $lapangan,
                'periodTitle' => $periodTitle,
                'archives' => $archives,
            ])->render();

            $filename = sprintf('arsip-periode-%s-%s.xls', $slugLap, $bulan ? sprintf('%04d-%02d', $tahun, $bulan) : $tahun);

            return response("\xEF\xBB\xBF".$html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
            ]);
        }

        $summaryRows = [
            [
                'Lapangan: '.$lapangan->nama,
                'Jumlah Arsip: '.$archives->count().' bulan',
                'Total Booking: '.$archives->sum('total_booking'),
                'Berhasil: '.$archives->sum('booking_berhasil'),
                'Dibatalkan: '.$archives->sum('booking_dibatalkan'),
            ],
            [
                'Nilai Booking: '.Fmt::rupiah((int) $archives->sum('total_nilai_booking')),
                'Diterima: '.Fmt::rupiah((int) $archives->sum('total_pembayaran_diterima')),
                'DP: '.Fmt::rupiah((int) $archives->sum('total_pembayaran_dp')),
                'Lunas: '.Fmt::rupiah((int) $archives->sum('total_pembayaran_lunas')),
                'Sisa Tagihan: '.Fmt::rupiah((int) $archives->sum('sisa_tagihan')),
            ],
        ];

        $headers = ['No', 'Periode', 'Status', 'Total', 'Berhasil', 'Menunggu', 'Batal', 'Nilai Booking', 'Diterima', 'DP', 'Lunas', 'Sisa'];
        $colWidths = [24, 92, 58, 38, 48, 52, 38, 86, 86, 86, 86, 86];
        $rows = [];
        foreach ($archives as $i => $a) {
            $rows[] = [
                (string) ($i + 1),
                $a->periode_label,
                strtoupper($a->status),
                (string) $a->total_booking,
                (string) $a->booking_berhasil,
                (string) $a->booking_menunggu,
                (string) $a->booking_dibatalkan,
                Fmt::rupiah($a->total_nilai_booking),
                Fmt::rupiah($a->total_pembayaran_diterima),
                Fmt::rupiah($a->total_pembayaran_dp),
                Fmt::rupiah($a->total_pembayaran_lunas),
                Fmt::rupiah($a->sisa_tagihan),
            ];
        }

        $pdfBinary = SimplePdfExporter::buildTableReport(
            $brandName,
            'ARSIP LAPORAN PENDAPATAN - '.strtoupper($lapangan->nama),
            $periodTitle,
            $summaryRows,
            $headers,
            $colWidths,
            $rows
        );

        $filename = sprintf('arsip-periode-%s-%s.pdf', $slugLap, $bulan ? sprintf('%04d-%02d', $tahun, $bulan) : $tahun);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function buildSingleArchivePdf(RevenueArchive $arsip, string $brandName): string
    {
        $summaryRows = [
            [
                'Lapangan: '.$arsip->lapangan_nama,
                'Status Arsip: '.strtoupper($arsip->status),
                'Total Booking: '.$arsip->total_booking,
                'Berhasil: '.$arsip->booking_berhasil,
                'Menunggu: '.$arsip->booking_menunggu,
                'Dibatalkan: '.$arsip->booking_dibatalkan,
            ],
            [
                'Total Nilai Booking: '.Fmt::rupiah($arsip->total_nilai_booking),
                'Diterima: '.Fmt::rupiah($arsip->total_pembayaran_diterima),
                'DP: '.Fmt::rupiah($arsip->total_pembayaran_dp),
                'Lunas: '.Fmt::rupiah($arsip->total_pembayaran_lunas),
                'Sisa Tagihan: '.Fmt::rupiah($arsip->sisa_tagihan),
            ],
        ];

        $headers = ['No', 'Kode', 'Pelanggan', 'Tgl Booking', 'Tgl Main', 'Jam', 'Total', 'Diterima', 'Sisa', 'Status', 'Bayar'];
        $colWidths = [24, 64, 118, 76, 62, 66, 74, 74, 68, 80, 74];

        $rows = [];
        foreach (($arsip->riwayat_transaksi ?? []) as $i => $t) {
            $rows[] = [
                (string) ($i + 1),
                (string) ($t['kode'] ?? '-'),
                (string) ($t['nama_pelanggan'] ?? '-'),
                (string) ($t['tgl_booking'] ?? '-'),
                (string) ($t['tgl_pakai'] ?? '-'),
                (string) ($t['jam'] ?? '-'),
                Fmt::rupiah((int) ($t['total'] ?? 0)),
                Fmt::rupiah((int) ($t['diterima'] ?? 0)),
                Fmt::rupiah((int) ($t['sisa'] ?? 0)),
                (string) ($t['status_label'] ?? '-'),
                (string) ($t['status_bayar'] ?? '-'),
            ];
        }

        return SimplePdfExporter::buildTableReport(
            $brandName,
            'ARSIP LAPORAN PENDAPATAN - '.strtoupper($arsip->lapangan_nama),
            $arsip->periode_label,
            $summaryRows,
            $headers,
            $colWidths,
            $rows
        );
    }
}
