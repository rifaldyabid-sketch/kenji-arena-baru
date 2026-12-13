@extends('layouts.admin')

@section('judul', 'Laporan Pendapatan')
@section('subjudul', 'Rekapitulasi pendapatan & aktivitas pembookingan Kenji Arena — Periode '.$periodLabel)

@section('konten')
@php
    $exportParams = array_filter([
        'bulan' => $filters['bulan'],
        'tahun' => $filters['tahun'],
        'status' => $filters['status'],
        'lapangan_id' => $filters['lapangan_id'],
        'cari' => $filters['cari'],
        'urut' => $filters['urut'],
    ], fn ($v) => $v !== null && $v !== '');
@endphp

{{-- Tab Pemisah Laporan Pendapatan Per Lapangan --}}
@if ($arenas->isNotEmpty())
<div class="admin-card mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <div class="fw-bold small text-uppercase text-secondary">Pilih Laporan Lapangan</div>
            <div class="small text-secondary">Laporan pendapatan setiap lapangan dipisahkan agar transaksi tidak tercampur.</div>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @foreach ($arenas as $arena)
            @php
                $isActiveArena = (int) $filters['lapangan_id'] === (int) $arena->id;
                $tabParams = array_filter([
                    'lapangan_id' => $arena->id,
                    'bulan' => $filters['bulan'],
                    'tahun' => $filters['tahun'],
                    'status' => $filters['status'],
                    'cari' => $filters['cari'],
                    'urut' => $filters['urut'],
                ], fn ($v) => $v !== null && $v !== '');
                $lapCount = (int) ($countsByLapangan[$arena->id] ?? 0);
            @endphp
            <a href="{{ route('admin.rekapan.index', $tabParams) }}"
               class="btn {{ $isActiveArena ? 'btn-dark text-warning border-warning' : 'btn-outline-secondary' }} d-flex align-items-center gap-2 fw-semibold">
                <span>Laporan {{ $arena->nama }}</span>
                <span class="badge rounded-pill {{ $isActiveArena ? 'bg-warning text-dark' : 'bg-secondary' }}">{{ $lapCount }}</span>
            </a>
        @endforeach
    </div>
</div>
@endif

{{-- Tombol Aksi Cetak & Export --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small text-secondary">
        Periode aktif: <strong class="text-dark">{{ $periodLabel }}</strong>
        @if ($filters['lapangan_id'])
            @php
                $selectedArena = $arenas->firstWhere('id', $filters['lapangan_id']);
            @endphp
            @if ($selectedArena)
                • Lapangan: <strong class="text-dark">{{ $selectedArena->nama }}</strong>
            @endif
        @endif
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.rekapan.cetak', $exportParams) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">
            Cetak Laporan
        </a>
        <a href="{{ route('admin.rekapan.pdf', $exportParams) }}" class="btn btn-sm btn-danger">
            Export PDF
        </a>
        <a href="{{ route('admin.rekapan.excel', $exportParams) }}" class="btn btn-sm btn-success">
            Export Excel
        </a>
        @if (auth()->user()?->isSuperAdmin())
            <a href="{{ route('admin.rekapan.reset.form', ['bulan' => $filters['bulan'], 'tahun' => $filters['tahun']]) }}" class="btn btn-sm btn-outline-danger">
                Reset Arsip
            </a>
        @endif
    </div>
</div>

{{-- 1. Ringkasan Booking (5 Kartu Sejajar) --}}
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#1e6fe8;">
            <div class="text-secondary small">Total Booking</div>
            <div class="angka">{{ number_format($ringkasan['total'], 0, ',', '.') }}</div>
            <div class="small text-secondary">Periode {{ $periodLabel }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#f59e0b;">
            <div class="text-secondary small">Menunggu Konfirmasi</div>
            <div class="angka text-warning">{{ number_format($ringkasan['menunggu'], 0, ',', '.') }}</div>
            <div class="small text-secondary">Perlu tindakan admin</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#0d6efd;">
            <div class="text-secondary small">Dikonfirmasi</div>
            <div class="angka text-primary">{{ number_format($ringkasan['dikonfirmasi'], 0, ',', '.') }}</div>
            <div class="small text-secondary">Jadwal sudah disetujui</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#16a34a;">
            <div class="text-secondary small">Selesai</div>
            <div class="angka text-success">{{ number_format($ringkasan['selesai'], 0, ',', '.') }}</div>
            <div class="small text-secondary">Pemakaian tuntas</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#dc2626;">
            <div class="text-secondary small">Dibatalkan</div>
            <div class="angka text-danger">{{ number_format($ringkasan['dibatalkan'], 0, ',', '.') }}</div>
            <div class="small text-secondary">Ditolak / batal</div>
        </div>
    </div>
</div>

{{-- 2. Rekapan Keuangan (4 Kartu) --}}
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="admin-card h-100 border-start border-4 border-primary">
            <div class="text-secondary small fw-semibold">Total Nilai Booking</div>
            <div class="fs-5 fw-bold text-dark mt-1">{{ \App\Support\Fmt::rupiah($keuangan['total_nilai_booking']) }}</div>
            <div class="small text-secondary">Booking aktif (tidak termasuk batal)</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="admin-card h-100 border-start border-4 border-success">
            <div class="text-secondary small fw-semibold">Pembayaran Diterima</div>
            <div class="fs-5 fw-bold text-success mt-1">{{ \App\Support\Fmt::rupiah($keuangan['pembayaran_diterima']) }}</div>
            <div class="small text-secondary">Sudah dikonfirmasi admin</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="admin-card h-100 border-start border-4 border-warning">
            <div class="text-secondary small fw-semibold">Pembayaran Belum Lunas</div>
            <div class="fs-5 fw-bold text-warning mt-1">{{ \App\Support\Fmt::rupiah($keuangan['pembayaran_belum_lunas']) }}</div>
            <div class="small text-secondary">Sisa tagihan booking aktif</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="admin-card h-100 border-start border-4 border-danger">
            <div class="text-secondary small fw-semibold">Total Booking Dibatalkan</div>
            <div class="fs-5 fw-bold text-danger mt-1">{{ \App\Support\Fmt::rupiah($keuangan['nilai_dibatalkan']) }}</div>
            <div class="small text-secondary">{{ $keuangan['jumlah_dibatalkan'] }} transaksi (tidak masuk pendapatan)</div>
        </div>
    </div>
</div>

{{-- 3. Filter Rekapan --}}
<form method="GET" action="{{ route('admin.rekapan.index') }}" class="admin-card mb-4">
    @if ($filters['lapangan_id'])
        <input type="hidden" name="lapangan_id" value="{{ $filters['lapangan_id'] }}">
    @endif
    <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-2">
            <label for="filter-bulan" class="form-label small fw-semibold mb-1">Bulan</label>
            <select id="filter-bulan" name="bulan" class="form-select form-select-sm">
                <option value="">Semua Bulan</option>
                @foreach ($bulanList as $num => $nama)
                    <option value="{{ $num }}" @selected($filters['bulan'] === $num)>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="filter-tahun" class="form-label small fw-semibold mb-1">Tahun</label>
            <select id="filter-tahun" name="tahun" class="form-select form-select-sm">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($filters['tahun'] === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="filter-status" class="form-label small fw-semibold mb-1">Status Booking</label>
            <select id="filter-status" name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                <option value="menunggu" @selected($filters['status'] === 'menunggu')>Menunggu Konfirmasi</option>
                <option value="dikonfirmasi" @selected($filters['status'] === 'dikonfirmasi')>Dikonfirmasi</option>
                <option value="selesai" @selected($filters['status'] === 'selesai')>Selesai</option>
                <option value="ditolak" @selected($filters['status'] === 'ditolak')>Dibatalkan / Ditolak</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="filter-cari" class="form-label small fw-semibold mb-1">Pencarian</label>
            <input id="filter-cari" type="text" name="cari" value="{{ $filters['cari'] }}" class="form-control form-control-sm" placeholder="Kode / nama / HP">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="filter-urut" class="form-label small fw-semibold mb-1">Urutkan</label>
            <select id="filter-urut" name="urut" class="form-select form-select-sm">
                <option value="terbaru" @selected($filters['urut'] === 'terbaru')>Tgl Booking Terbaru</option>
                <option value="terlama" @selected($filters['urut'] === 'terlama')>Tgl Booking Terlama</option>
                <option value="pemakaian_terbaru" @selected($filters['urut'] === 'pemakaian_terbaru')>Tgl Pemakaian Terbaru</option>
                <option value="pemakaian_terlama" @selected($filters['urut'] === 'pemakaian_terlama')>Tgl Pemakaian Terlama</option>
                <option value="total_tertinggi" @selected($filters['urut'] === 'total_tertinggi')>Total Harga Tertinggi</option>
                <option value="total_terendah" @selected($filters['urut'] === 'total_terendah')>Total Harga Terendah</option>
            </select>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2 pt-1">
            <button type="submit" class="btn btn-sm btn-primary px-3">Tampilkan Data</button>
            <a href="{{ route('admin.rekapan.index', $filters['lapangan_id'] ? ['lapangan_id' => $filters['lapangan_id']] : []) }}" class="btn btn-sm btn-outline-secondary px-3">Reset Filter</a>
        </div>
    </div>
</form>

{{-- 4. Grafik Statistik Booking Bulanan --}}
<div class="admin-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Statistik Booking Bulanan — Tahun {{ $filters['tahun'] }}</h2>
            <div class="small text-secondary">Perbandingan jumlah booking, dikonfirmasi, selesai, dan dibatalkan setiap bulan</div>
        </div>
        <span class="badge bg-light text-dark border">Data Asli Database</span>
    </div>
    <div style="position:relative; height:300px; width:100%;">
        <canvas id="rekapanBookingChart"></canvas>
    </div>
</div>

{{-- 5. Tabel Rekapan Booking --}}
<div class="admin-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Daftar Rekapan Pemesanan</h2>
        <div class="small text-secondary">
            Menampilkan {{ $bookings->count() }} dari {{ $bookings->total() }} booking
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.88rem;">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width:48px;">No</th>
                    <th>Kode Booking</th>
                    <th>Nama Pelanggan</th>
                    <th>Nama Arena</th>
                    <th>Tgl Booking</th>
                    <th>Tgl Pemakaian</th>
                    <th>Jam Mulai</th>
                    <th>Jam Selesai</th>
                    <th>Durasi</th>
                    <th class="text-end">Total Harga</th>
                    <th>Status Booking</th>
                    <th>Status Bayar</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $idx => $b)
                    @php
                        $nomor = ($bookings->firstItem() ?? 1) + $idx;
                        $durasi = max(1, (int) $b->jam_selesai - (int) $b->jam_mulai);
                        $statusLabel = \App\Services\BookingRecapService::statusLabel((string) $b->status);
                        $statusBadge = match ($b->status) {
                            'dikonfirmasi' => 'bg-primary',
                            'selesai' => 'bg-success',
                            'ditolak', 'dibatalkan' => 'bg-danger',
                            default => 'bg-warning text-dark',
                        };
                        $statusBayar = \App\Services\BookingRecapService::paymentStatusFor($b);
                        $bayarBadge = match ($statusBayar) {
                            'Lunas' => 'bg-success',
                            'DP' => 'bg-info text-dark',
                            default => 'bg-secondary',
                        };
                        $terverifikasi = (int) $b->pembayaran->where('status', 'diverifikasi')->sum('jumlah');
                        $sisaTagihan = max(0, (int) $b->total - $terverifikasi);
                        $detailPayload = [
                            'kode' => $b->kode,
                            'nama_pelanggan' => $b->nama_pelanggan,
                            'no_hp' => $b->no_hp,
                            'arena' => $b->lapangan?->nama ?? '-',
                            'tgl_booking' => $b->created_at?->format('d M Y, H:i') ?? '-',
                            'tgl_pemakaian' => $b->tanggal?->format('d M Y') ?? '-',
                            'jam_mulai' => sprintf('%02d:00', $b->jam_mulai),
                            'jam_selesai' => sprintf('%02d:00', $b->jam_selesai),
                            'durasi' => $durasi.' jam',
                            'total' => \App\Support\Fmt::rupiah((int) $b->total),
                            'terverifikasi' => \App\Support\Fmt::rupiah($terverifikasi),
                            'sisa' => \App\Support\Fmt::rupiah($sisaTagihan),
                            'status_booking' => $statusLabel,
                            'status_bayar' => $statusBayar,
                            'catatan_admin' => $b->catatan_admin ?: '-',
                            'pembayaran' => $b->pembayaran->map(fn ($p) => [
                                'metode' => $p->labelMetode(),
                                'jenis' => strtoupper((string) $p->jenis),
                                'jumlah' => \App\Support\Fmt::rupiah((int) $p->jumlah),
                                'status' => $p->labelStatus(),
                                'waktu' => $p->created_at?->format('d M Y H:i') ?? '-',
                            ])->values()->all(),
                        ];
                    @endphp
                    <tr>
                        <td class="text-center text-secondary">{{ $nomor }}</td>
                        <td class="fw-bold text-primary text-nowrap">{{ $b->kode }}</td>
                        <td>
                            <div class="fw-semibold">{{ $b->nama_pelanggan }}</div>
                            <div class="small text-secondary">{{ $b->no_hp }}</div>
                        </td>
                        <td>{{ $b->lapangan?->nama ?? '-' }}</td>
                        <td class="text-nowrap">{{ $b->created_at?->format('d M Y') ?? '-' }}</td>
                        <td class="text-nowrap">{{ $b->tanggal?->format('d M Y') ?? '-' }}</td>
                        <td class="text-nowrap">{{ sprintf('%02d:00', $b->jam_mulai) }}</td>
                        <td class="text-nowrap">{{ sprintf('%02d:00', $b->jam_selesai) }}</td>
                        <td class="text-nowrap">{{ $durasi }} jam</td>
                        <td class="text-end fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah((int) $b->total) }}</td>
                        <td><span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span></td>
                        <td><span class="badge {{ $bayarBadge }}">{{ $statusBayar }}</span></td>
                        <td class="text-center">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary btn-detail-rekapan"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalDetailRekapan"
                                    data-detail='@json($detailPayload)'>
                                Detail
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="text-center text-secondary py-4">
                            Belum ada data pemesanan untuk periode dan filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($bookings->hasPages())
        <div class="mt-3 d-flex justify-content-end">
            {{ $bookings->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>

{{-- Modal Detail Booking --}}
<div class="modal fade" id="modalDetailRekapan" tabindex="-1" aria-labelledby="modalDetailRekapanLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="modalDetailRekapanLabel">Detail Pemesanan <span id="det-kode" class="text-warning"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="small text-secondary">Nama Pelanggan</div>
                        <div class="fw-bold" id="det-nama">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Nomor Telepon / WhatsApp</div>
                        <div class="fw-bold" id="det-hp">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Nama Arena</div>
                        <div class="fw-semibold" id="det-arena">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Tanggal Booking Dibuat</div>
                        <div class="fw-semibold" id="det-tgl-booking">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-secondary">Tanggal Pemakaian</div>
                        <div class="fw-semibold" id="det-tgl-pakai">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-secondary">Jam Pemakaian</div>
                        <div class="fw-semibold" id="det-jam">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-secondary">Durasi</div>
                        <div class="fw-semibold" id="det-durasi">-</div>
                    </div>
                </div>

                <div class="row g-3 p-3 rounded bg-light border mb-3">
                    <div class="col-md-4">
                        <div class="small text-secondary">Total Harga</div>
                        <div class="fw-bold text-dark" id="det-total">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-secondary">Pembayaran Diterima</div>
                        <div class="fw-bold text-success" id="det-bayar">-</div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-secondary">Sisa Tagihan</div>
                        <div class="fw-bold text-danger" id="det-sisa">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Status Booking</div>
                        <div class="fw-semibold" id="det-status-booking">-</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-secondary">Status Pembayaran</div>
                        <div class="fw-semibold" id="det-status-bayar">-</div>
                    </div>
                    <div class="col-12">
                        <div class="small text-secondary">Catatan Admin</div>
                        <div id="det-catatan">-</div>
                    </div>
                </div>

                <h6 class="fw-bold mb-2">Riwayat Pembayaran</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Waktu</th>
                                <th>Metode</th>
                                <th>Jenis</th>
                                <th class="text-end">Jumlah</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="det-riwayat-body">
                            <tr><td colspan="5" class="text-center text-secondary">Belum ada pembayaran.</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const chartData = @json($chart);
    const canvas = document.getElementById('rekapanBookingChart');

    if (canvas && typeof Chart !== 'undefined') {
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Jumlah Booking',
                        data: chartData.total,
                        backgroundColor: 'rgba(30, 111, 232, 0.80)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Dikonfirmasi',
                        data: chartData.dikonfirmasi,
                        backgroundColor: 'rgba(13, 202, 240, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Selesai',
                        data: chartData.selesai,
                        backgroundColor: 'rgba(22, 163, 74, 0.85)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Dibatalkan',
                        data: chartData.dibatalkan,
                        backgroundColor: 'rgba(220, 38, 38, 0.80)',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    document.querySelectorAll('.btn-detail-rekapan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            let d = {};
            try { d = JSON.parse(btn.dataset.detail || '{}'); } catch (_) {}

            document.getElementById('det-kode').textContent = d.kode || '';
            document.getElementById('det-nama').textContent = d.nama_pelanggan || '-';
            document.getElementById('det-hp').textContent = d.no_hp || '-';
            document.getElementById('det-arena').textContent = d.arena || '-';
            document.getElementById('det-tgl-booking').textContent = d.tgl_booking || '-';
            document.getElementById('det-tgl-pakai').textContent = d.tgl_pemakaian || '-';
            document.getElementById('det-jam').textContent = (d.jam_mulai || '-') + ' - ' + (d.jam_selesai || '-');
            document.getElementById('det-durasi').textContent = d.durasi || '-';
            document.getElementById('det-total').textContent = d.total || '-';
            document.getElementById('det-bayar').textContent = d.terverifikasi || '-';
            document.getElementById('det-sisa').textContent = d.sisa || '-';
            document.getElementById('det-status-booking').textContent = d.status_booking || '-';
            document.getElementById('det-status-bayar').textContent = d.status_bayar || '-';
            document.getElementById('det-catatan').textContent = d.catatan_admin || '-';

            const tbody = document.getElementById('det-riwayat-body');
            const list = Array.isArray(d.pembayaran) ? d.pembayaran : [];
            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center text-secondary">Belum ada riwayat pembayaran.</td></tr>';
            } else {
                tbody.innerHTML = list.map(function (p) {
                    return '<tr>' +
                        '<td>' + escapeHtml(p.waktu) + '</td>' +
                        '<td>' + escapeHtml(p.metode) + '</td>' +
                        '<td>' + escapeHtml(p.jenis) + '</td>' +
                        '<td class="text-end fw-semibold">' + escapeHtml(p.jumlah) + '</td>' +
                        '<td>' + escapeHtml(p.status) + '</td>' +
                    '</tr>';
                }).join('');
            }
        });
    });
})();
</script>
@endpush
