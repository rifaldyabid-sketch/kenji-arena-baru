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
            <thead><tr><th>Kode</th><th>Pelanggan</th><th>Lapangan</th><th>Tanggal</th><th>Jam</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($terbaru as $b)
                    <tr>
                        <td class="fw-semibold">{{ $b->kode }}</td>
                        <td>{{ $b->nama_pelanggan }}<div class="small text-secondary">{{ $b->no_hp }}</div></td>
                        <td>{{ $b->lapangan->nama }}</td>
                        <td>{{ $b->tanggal->format('d M Y') }}</td>
                        <td>{{ \App\Support\Fmt::jam($b->jam_mulai) }}–{{ \App\Support\Fmt::jam($b->jam_selesai) }}</td>
                        <td><span class="badge bg-secondary text-uppercase">{{ $b->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-secondary">Belum ada booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
