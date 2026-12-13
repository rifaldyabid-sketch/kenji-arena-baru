@extends('layouts.admin')

@section('judul', 'Dashboard Admin')
@section('subjudul', 'Ringkasan data nyata dari database termasuk pemantauan booking 10 menit.')

@section('konten')
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-warning">
            <div class="small text-secondary">Booking Menunggu Pembayaran</div>
            <div class="angka text-warning-emphasis">{{ $stats['menunggu'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-success">
            <div class="small text-secondary">Booking Berhasil</div>
            <div class="angka text-success">{{ $stats['berhasil'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-danger">
            <div class="small text-secondary">Booking Kedaluwarsa</div>
            <div class="angka text-danger">{{ $stats['kedaluwarsa'] }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-secondary">
            <div class="small text-secondary">Booking Dibatalkan</div>
            <div class="angka">{{ $stats['dibatalkan'] }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="admin-stat"><div class="small text-secondary">Bukti menunggu verifikasi</div><div class="angka">{{ $stats['pembayaran_menunggu'] }}</div></div>
    </div>
    <div class="col-md-4">
        <div class="admin-stat"><div class="small text-secondary">Pembayaran masuk (terverifikasi)</div><div class="angka">{{ \App\Support\Fmt::rupiah($stats['pembayaran_masuk']) }}</div></div>
    </div>
    <div class="col-md-4">
        <div class="admin-stat"><div class="small text-secondary">Total pelanggan</div><div class="angka">{{ $stats['total_pelanggan'] }}</div></div>
    </div>
</div>

{{-- Tarif Sewa Lapangan Aktif --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Tarif Sewa Lapangan Berlaku</h2>
            <div class="small text-secondary">Tarif dihitung otomatis berdasarkan jam Pagi–Sore dan Malam.</div>
        </div>
        @if (auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.lapangan.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                Kelola Tarif di Lapangan
            </a>
        @endif
    </div>
    <div class="row g-3">
        @foreach ($lapanganTarif as $lt)
            <div class="col-md-6">
                <div class="border rounded-3 p-3 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="fw-bold">{{ $lt->nama }}</div>
                        <div class="small text-secondary">
                            Pagi–Sore ({{ \App\Support\Fmt::jam(\App\Services\BookingService::jamBuka()) }}–{{ \App\Support\Fmt::jam($lt->jamPergantianTarif()) }}):
                            <strong class="text-primary">{{ \App\Support\Fmt::rupiah($lt->tarifPagiSore()) }}/jam</strong>
                        </div>
                        <div class="small text-secondary">
                            Malam ({{ \App\Support\Fmt::jam($lt->jamPergantianTarif()) }}–{{ \App\Support\Fmt::jam(\App\Services\BookingService::jamTutup()) }}):
                            <strong class="text-dark">{{ \App\Support\Fmt::rupiah($lt->tarifMalam()) }}/jam</strong>
                        </div>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border">Pergantian {{ \App\Support\Fmt::jam($lt->jamPergantianTarif()) }}</span>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Booking Terbaru &amp; Menunggu Konfirmasi</h2>
            <div class="small text-secondary">Konfirmasi pembayaran DP/Lunas atau kelola bukti pembayaran pelanggan secara langsung.</div>
        </div>
        <a href="{{ route('admin.pemesanan.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">Buka Semua Pemesanan &amp; Bukti</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal &amp; Jam Pesan</th><th>Tanggal Main</th><th>Jam Booking</th><th>Total &amp; Bayar</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($terbaru as $b)
                    @php
                        $badgeStyle = match ($b->status) {
                            'dikonfirmasi', 'selesai' => 'background:#16a34a;color:#fff;',
                            'ditolak', 'dibatalkan', 'expired' => 'background:#dc2626;color:#fff;',
                            default => 'background:#f59e0b;color:#111827;',
                        };
                        $bayarLabel = $b->labelStatusPembayaran();
                        $bayarBadgeClass = match ($bayarLabel) {
                            'LUNAS' => 'bg-success',
                            'DP DIBAYAR' => 'bg-primary',
                            'MENUNGGU VERIFIKASI' => 'bg-warning text-dark',
                            'DITOLAK', 'DIBATALKAN' => 'bg-danger',
                            default => 'bg-light text-dark border',
                        };
                    @endphp
                    <tr>
                        <td class="fw-semibold text-primary">{{ $b->kode }}</td>
                        <td>{{ $b->nama_pelanggan }}<div class="small text-secondary">{{ $b->no_hp }}</div></td>
                        <td>{{ $b->lapangan->nama }}</td>
                        <td class="text-nowrap">
                            <div>{{ $b->created_at?->timezone('Asia/Jakarta')->format('d M Y') ?? '-' }}</div>
                            <div class="small text-secondary">{{ $b->created_at ? $b->created_at->timezone('Asia/Jakarta')->format('H:i').' WIB' : '' }}</div>
                        </td>
                        <td class="text-nowrap">{{ $b->tanggal->format('d M Y') }}</td>
                        <td class="text-nowrap">{{ \App\Support\Fmt::jam($b->jam_mulai) }}–{{ \App\Support\Fmt::jam($b->jam_selesai) }}</td>
                        <td class="text-nowrap">
                            <div class="fw-semibold">{{ \App\Support\Fmt::rupiah($b->total) }}</div>
                            <span class="badge {{ $bayarBadgeClass }}" style="font-size:.66rem;">{{ $bayarLabel }}</span>
                        </td>
                        <td>
                            <span class="badge text-uppercase" style="{{ $badgeStyle }}">{{ $b->labelStatusBooking() }}</span>
                            @if ($b->status === 'menunggu' && $b->expires_at)
                                <div class="small text-secondary mt-1" style="font-size: .72rem;">
                                    Batas: {{ $b->expires_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                </div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.pemesanan.index', ['lapangan_id' => $b->lapangan_id]) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            @if ($b->status === 'menunggu')
                                <form method="POST" action="{{ route('admin.pemesanan.konfirmasi', $b) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Konfirmasi</button>
                                </form>
                            @elseif ($b->status === 'dikonfirmasi')
                                <form method="POST" action="{{ route('admin.pemesanan.batalkan', $b) }}" class="d-inline" onsubmit="return confirm('Batalkan booking ini? Jadwal akan kembali tersedia.')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Dibatalkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-secondary">Belum ada booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Riwayat Booking Kedaluwarsa --}}
<div class="admin-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Riwayat Booking Kedaluwarsa</h2>
            <div class="small text-secondary">Daftar pemesanan sementara yang melewati batas waktu pembayaran 10 menit (data riwayat tetap tersimpan untuk audit &amp; laporan).</div>
        </div>
        <span class="badge bg-danger">{{ $stats['kedaluwarsa'] }} Total Kedaluwarsa</span>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kode Booking</th>
                    <th>Lapangan</th>
                    <th>Tanggal Booking</th>
                    <th>Jam Booking</th>
                    <th>Total Pembayaran</th>
                    <th>Waktu Kedaluwarsa</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kedaluwarsaTerbaru as $exp)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $exp->nama_pelanggan }}</div>
                            <div class="small text-secondary">{{ $exp->no_hp }}</div>
                        </td>
                        <td class="fw-semibold text-danger">{{ $exp->kode }}</td>
                        <td>{{ $exp->lapangan?->nama ?? '-' }}</td>
                        <td class="text-nowrap">{{ $exp->tanggal->format('d M Y') }}</td>
                        <td class="text-nowrap">{{ \App\Support\Fmt::jam($exp->jam_mulai) }}–{{ \App\Support\Fmt::jam($exp->jam_selesai) }}</td>
                        <td class="fw-semibold">{{ \App\Support\Fmt::rupiah($exp->total) }}</td>
                        <td class="text-nowrap small">
                            {{ $exp->expired_at ? $exp->expired_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s').' WIB' : ($exp->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB') }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-secondary text-center py-3">Belum ada riwayat booking kedaluwarsa.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
