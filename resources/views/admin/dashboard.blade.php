@extends('layouts.admin')

@section('judul', 'Dashboard Admin')
@section('subjudul', 'Ringkasan data nyata dari database.')

@section('konten')
<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl">
        <div class="admin-stat"><div class="small text-secondary">Total booking</div><div class="angka">{{ $stats['total_booking'] }}</div></div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-stat"><div class="small text-secondary">Menunggu konfirmasi</div><div class="angka">{{ $stats['menunggu'] }}</div></div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-stat"><div class="small text-secondary">Bukti menunggu verifikasi</div><div class="angka">{{ $stats['pembayaran_menunggu'] }}</div></div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-stat"><div class="small text-secondary">Pembayaran masuk (terverifikasi)</div><div class="angka">{{ \App\Support\Fmt::rupiah($stats['pembayaran_masuk']) }}</div></div>
    </div>
    <div class="col-md-6 col-xl">
        <div class="admin-stat"><div class="small text-secondary">Total pelanggan</div><div class="angka">{{ $stats['total_pelanggan'] }}</div></div>
    </div>
</div>

<div class="admin-card">
    <h2 class="h5 fw-bold mb-3">Booking terbaru</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal &amp; Jam Pesan</th><th>Tanggal Main</th><th>Jam Booking</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($terbaru as $b)
                    @php
                        $badgeStyle = match ($b->status) {
                            'dikonfirmasi', 'selesai' => 'background:#16a34a;color:#fff;',
                            'ditolak', 'dibatalkan' => 'background:#dc2626;color:#fff;',
                            default => 'background:#f59e0b;color:#111827;',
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
                        <td><span class="badge text-uppercase" style="{{ $badgeStyle }}">{{ $b->status }}</span></td>
                        <td class="text-end text-nowrap">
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
                            @else
                                <span class="small text-secondary">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-secondary">Belum ada booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
