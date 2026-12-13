@extends('layouts.admin')

@section('judul', 'Kelola Lapangan')
@section('subjudul', 'Perubahan di sini langsung tampil di halaman pelanggan.')

@section('konten')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.lapangan.create') }}" class="btn btn-success">+ Tambah lapangan</a>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Foto</th><th>Nama &amp; Alamat</th><th>Tarif / jam</th><th>Status</th><th>Booking</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($lapangan as $l)
                    <tr>
                        <td>
                            @if ($l->fotoUrl())
                                <img src="{{ $l->fotoUrl() }}" alt="" width="70" height="45" class="rounded" style="object-fit:cover">
                            @else
                                <span class="small text-secondary">Tidak ada</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $l->nama }}</div>
                            @if ($l->alamat)
                                <div class="small text-secondary">{{ $l->alamat }}</div>
                            @endif
                        </td>
                        <td class="text-nowrap small">
                            <div>Pagi–Sore: <strong class="text-primary">{{ \App\Support\Fmt::rupiah($l->tarifPagiSore()) }}</strong></div>
                            <div>Malam ({{ \App\Support\Fmt::jam($l->jamPergantianTarif()) }}): <strong>{{ \App\Support\Fmt::rupiah($l->tarifMalam()) }}</strong></div>
                        </td>
                        <td><span class="badge {{ $l->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($l->status) }}</span></td>
                        <td>{{ $l->bookings_count }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.lapangan.edit', $l) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('admin.lapangan.destroy', $l) }}" class="d-inline" onsubmit="return confirm('Hapus lapangan ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-secondary">Belum ada lapangan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
