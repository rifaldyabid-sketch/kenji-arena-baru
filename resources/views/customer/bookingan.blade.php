@extends('layouts.panel')

@section('judul', 'Bookingan Saya')
@section('subjudul', 'Daftar seluruh riwayat pemesanan lapangan Anda beserta status pembayarannya.')

@section('konten')
<div class="admin-card">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="h5 fw-bold mb-0">Riwayat Bookingan</h2>
        <a href="{{ route('jadwal') }}" class="btn btn-sm btn-success">+ Booking Baru</a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Lapangan</th>
                    <th>Tanggal &amp; Jam</th>
                    <th>Total</th>
                    <th>Status Booking</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookingSaya as $b)
                    <tr>
                        <td class="fw-bold">{{ $b->kode }}</td>
                        <td>{{ $b->lapangan->nama }}</td>
                        <td>
                            <div>{{ $b->tanggal->format('d M Y') }}</div>
                            <div class="small text-secondary">{{ \App\Support\Fmt::jam($b->jam_mulai) }}–{{ \App\Support\Fmt::jam($b->jam_selesai) }}</div>
                        </td>
                        <td>{{ \App\Support\Fmt::rupiah($b->total) }}</td>
                        <td>
                            <span class="badge {{ $b->status === 'dikonfirmasi' || $b->status === 'selesai' ? 'bg-success' : (in_array($b->status, ['expired', 'ditolak', 'dibatalkan'], true) ? 'bg-danger' : 'bg-warning text-dark') }} text-uppercase">
                                {{ $b->status === 'expired' ? 'EXPIRED' : $b->status }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $b->statusBayar() === 'lunas' ? 'bg-success' : ($b->statusBayar() === 'DP' ? 'bg-warning text-dark' : ($b->statusBayar() === 'dibatalkan' ? 'bg-danger' : 'bg-light text-dark border')) }} text-uppercase">
                                {{ $b->statusBayar() }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('status', ['kode' => $b->kode, 'no_hp' => $b->no_hp]) }}" class="btn btn-sm btn-outline-primary">Bayar / Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-secondary">Belum ada bookingan. <a href="{{ route('jadwal') }}">Pesan lapangan sekarang</a>.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
