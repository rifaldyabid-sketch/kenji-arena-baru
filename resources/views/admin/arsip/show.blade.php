@extends('layouts.admin')

@section('judul', 'Detail Arsip — '.$arsip->lapangan_nama)
@section('subjudul', 'Periode '.$arsip->periode_label.' • Status: '.strtoupper($arsip->status))

@section('konten')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('admin.arsip.index', ['lapangan_id' => $arsip->lapangan_id, 'tahun' => $arsip->tahun]) }}" class="btn btn-sm btn-outline-secondary">
        &larr; Kembali ke Arsip {{ $arsip->lapangan_nama }}
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if (! $arsip->isLocked())
            <form method="POST" action="{{ route('admin.arsip.refresh', $arsip) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary">Perbarui Draft</button>
            </form>
            <form method="POST" action="{{ route('admin.arsip.finalize', $arsip) }}" class="d-inline" onsubmit="return confirm('Sahkan dan kunci arsip {{ $arsip->lapangan_nama }} periode {{ $arsip->periode_label }}? Setelah disahkan, arsip tidak dapat diubah lagi.')">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning fw-semibold text-dark">Sahkan & Kunci Arsip</button>
            </form>
        @else
            <span class="badge bg-success d-inline-flex align-items-center px-3">
                DISAHKAN {{ $arsip->disahkan_at?->format('d M Y H:i') }}
            </span>
        @endif
        <a href="{{ route('admin.arsip.cetak', $arsip) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark">Cetak Laporan</a>
        <a href="{{ route('admin.arsip.pdf', $arsip) }}" class="btn btn-sm btn-danger">Download PDF</a>
        <a href="{{ route('admin.arsip.excel', $arsip) }}" class="btn btn-sm btn-success">Export Excel</a>
    </div>
</div>

{{-- Ringkasan Booking --}}
<div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#1e6fe8;">
            <div class="small text-secondary">Total Booking</div>
            <div class="angka">{{ number_format($arsip->total_booking, 0, ',', '.') }}</div>
            <div class="small text-secondary">{{ $arsip->periode_label }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#16a34a;">
            <div class="small text-secondary">Booking Berhasil</div>
            <div class="angka text-success">{{ number_format($arsip->booking_berhasil, 0, ',', '.') }}</div>
            <div class="small text-secondary">Dikonfirmasi & selesai</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#f59e0b;">
            <div class="small text-secondary">Menunggu Konfirmasi</div>
            <div class="angka text-warning">{{ number_format($arsip->booking_menunggu, 0, ',', '.') }}</div>
            <div class="small text-secondary">Belum diverifikasi</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#dc2626;">
            <div class="small text-secondary">Booking Dibatalkan</div>
            <div class="angka text-danger">{{ number_format($arsip->booking_dibatalkan, 0, ',', '.') }}</div>
            <div class="small text-secondary">Tidak masuk pendapatan</div>
        </div>
    </div>
</div>

{{-- Rekapitulasi Keuangan --}}
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl">
        <div class="admin-card h-100 border-start border-4 border-primary">
            <div class="small text-secondary fw-semibold">Total Nilai Booking</div>
            <div class="fs-5 fw-bold mt-1">{{ \App\Support\Fmt::rupiah($arsip->total_nilai_booking) }}</div>
            <div class="small text-secondary">Booking aktif</div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-card h-100 border-start border-4 border-success">
            <div class="small text-secondary fw-semibold">Pembayaran Diterima</div>
            <div class="fs-5 fw-bold text-success mt-1">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_diterima) }}</div>
            <div class="small text-secondary">Terverifikasi</div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-card h-100 border-start border-4 border-info">
            <div class="small text-secondary fw-semibold">Pembayaran DP</div>
            <div class="fs-5 fw-bold text-info mt-1">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_dp) }}</div>
            <div class="small text-secondary">Uang muka terverifikasi</div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-card h-100 border-start border-4 border-dark">
            <div class="small text-secondary fw-semibold">Pembayaran Lunas</div>
            <div class="fs-5 fw-bold text-dark mt-1">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_lunas) }}</div>
            <div class="small text-secondary">Pelunasan terverifikasi</div>
        </div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-card h-100 border-start border-4 border-warning">
            <div class="small text-secondary fw-semibold">Sisa Tagihan</div>
            <div class="fs-5 fw-bold text-warning mt-1">{{ \App\Support\Fmt::rupiah($arsip->sisa_tagihan) }}</div>
            <div class="small text-secondary">Belum dibayar</div>
        </div>
    </div>
</div>

{{-- Tabel Riwayat Transaksi Snapshot --}}
<div class="admin-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0">Riwayat Transaksi — {{ $arsip->lapangan_nama }} ({{ $arsip->periode_label }})</h2>
            <div class="small text-secondary">Snapshot tersimpan permanen. Transaksi baru di bulan berikutnya tidak akan mengubah arsip ini.</div>
        </div>
        <span class="badge bg-light text-dark border">{{ count($transaksi) }} Transaksi</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Tgl Booking</th>
                    <th>Tgl Main</th>
                    <th>Jam</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Diterima</th>
                    <th class="text-end">Sisa</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $i => $t)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="fw-semibold text-nowrap">{{ $t['kode'] ?? '-' }}</td>
                        <td>
                            <div class="fw-semibold">{{ $t['nama_pelanggan'] ?? '-' }}</div>
                            <div class="text-secondary" style="font-size:.75rem;">{{ $t['no_hp'] ?? '-' }}</div>
                        </td>
                        <td class="text-nowrap">{{ $t['tgl_booking'] ?? '-' }}</td>
                        <td class="text-nowrap">{{ $t['tgl_pakai'] ?? '-' }}</td>
                        <td class="text-nowrap">{{ $t['jam'] ?? '-' }}</td>
                        <td class="text-end fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah((int) ($t['total'] ?? 0)) }}</td>
                        <td class="text-end text-success fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah((int) ($t['diterima'] ?? 0)) }}</td>
                        <td class="text-end text-warning fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah((int) ($t['sisa'] ?? 0)) }}</td>
                        <td><span class="badge bg-secondary">{{ $t['status_label'] ?? '-' }}</span></td>
                        <td>{{ $t['status_bayar'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center text-secondary py-4">Tidak ada transaksi pada periode arsip ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Riwayat Perubahan & Audit Arsip --}}
<div class="admin-card">
    <h2 class="h6 fw-bold mb-3">Riwayat Perubahan & Pengesahan Arsip</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>Admin / Sistem</th>
                    <th>Aksi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($arsip->logs as $log)
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="fw-semibold">{{ $log->user_name }}</td>
                        <td><span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $log->aksi) }}</span></td>
                        <td>{{ $log->deskripsi }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-secondary text-center py-3">Belum ada riwayat log.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
