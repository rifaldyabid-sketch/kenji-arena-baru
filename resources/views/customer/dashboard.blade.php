@extends('layouts.panel')

@section('judul', 'Dashboard Pengguna')
@section('subjudul', 'Kelola booking lapangan futsal, pantau status pesanan, dan atur profil Anda.')

@section('konten')
{{-- Ringkasan Stat --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Lapangan tersedia</div>
            <div class="angka">{{ $lapangan->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Total bookingan saya</div>
            <div class="angka">{{ $totalBooking }}</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Menunggu / Dikonfirmasi</div>
            <div class="angka">{{ $menunggu }} / {{ $terkonfirmasi }}</div>
        </div>
    </div>
</div>

{{-- Daftar Lapangan Tersedia --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="h5 fw-bold mb-0">Lapangan Tersedia</h2>
        <a href="{{ route('jadwal') }}" class="btn btn-sm btn-success">Lihat Jadwal &amp; Booking</a>
    </div>

    <div class="row g-3">
        @forelse ($lapangan as $l)
            <div class="col-md-6 col-xl-4">
                <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column bg-white">
                    <div class="lapangan-foto" style="{{ $l->fotoUrl() ? "background-image:url('".$l->fotoUrl()."')" : '' }}; height: 155px; border-radius: 0"></div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h3 class="h6 fw-bold mb-0">{{ $l->nama }}</h3>
                            <span class="badge bg-success">Tersedia</span>
                        </div>
                        @if ($l->alamat)
                            <div class="small text-secondary mb-3">{{ $l->alamat }}</div>
                        @endif
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                            <div class="small">
                                <div>Pagi–Sore: <strong class="text-primary">{{ \App\Support\Fmt::rupiah($l->tarifPagiSore()) }}</strong>/jam</div>
                                <div>Malam ({{ \App\Support\Fmt::jam($l->jamPergantianTarif()) }}): <strong class="text-dark">{{ \App\Support\Fmt::rupiah($l->tarifMalam()) }}</strong>/jam</div>
                            </div>
                            <a href="{{ route('jadwal', ['lapangan_id' => $l->id]) }}#form-booking" class="btn btn-sm btn-success flex-shrink-0">Booking</a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <p class="text-secondary mb-0">Belum ada lapangan aktif yang tersedia.</p>
            </div>
        @endforelse
    </div>
</div>

{{-- Bookingan Terbaru --}}
<div class="admin-card">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="h5 fw-bold mb-0">Bookingan Terbaru Saya</h2>
        <a href="{{ route('user.bookingan') }}" class="btn btn-sm btn-outline-primary">Semua Bookingan</a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Lapangan</th>
                    <th>Tanggal</th>
                    <th>Jam</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookingTerbaru as $b)
                    <tr>
                        <td class="fw-bold">{{ $b->kode }}</td>
                        <td>{{ $b->lapangan->nama }}</td>
                        <td>{{ $b->tanggal->format('d M Y') }}</td>
                        <td>{{ \App\Support\Fmt::jam($b->jam_mulai) }}–{{ \App\Support\Fmt::jam($b->jam_selesai) }}</td>
                        <td>
                            <span class="badge {{ in_array($b->status, ['dikonfirmasi', 'selesai'], true) ? 'bg-success' : (in_array($b->status, ['expired', 'ditolak', 'dibatalkan'], true) ? 'bg-danger' : 'bg-warning text-dark') }} text-uppercase">
                                {{ $b->status === 'expired' ? 'EXPIRED' : $b->status }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('status', ['kode' => $b->kode, 'no_hp' => $b->no_hp]) }}" class="btn btn-sm btn-outline-primary">Bayar / Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-secondary">Belum ada riwayat booking untuk nomor {{ $user->phone ?: 'Anda' }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
