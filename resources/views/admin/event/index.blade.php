@extends('layouts.admin')

@section('judul', 'Kelola Event & Turnamen')
@section('subjudul', 'Tambah, edit informasi turnamen, dan verifikasi pendaftaran tim.')

@section('konten')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('admin.event.create') }}" class="btn btn-success">+ Tambah Event</a>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Event / Turnamen</th>
                    <th>Jadwal &amp; Batas Daftar</th>
                    <th>Biaya &amp; Hadiah</th>
                    <th>Kuota &amp; Pendaftar</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $ev)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                @if ($ev->posterUrl())
                                    <img src="{{ $ev->posterUrl() }}" alt="" width="64" height="48" class="rounded object-fit-cover">
                                @endif
                                <div>
                                    <div class="fw-bold">{{ $ev->judul }}</div>
                                    <div class="small text-secondary">{{ $ev->kategori }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $ev->tanggalPelaksanaanLabel() }}</div>
                            <div class="text-secondary">
                                Batas daftar: {{ $ev->batas_daftar ? $ev->batas_daftar->format('d M Y') : '-' }}
                            </div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $ev->biaya_daftar > 0 ? \App\Support\Fmt::rupiah($ev->biaya_daftar) : 'Gratis' }}</div>
                            <div class="text-secondary">{{ $ev->total_hadiah ?: '-' }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $ev->jumlahTerdaftar() }} / {{ $ev->kuota_tim }} tim</div>
                            <div class="text-secondary">
                                Menunggu: {{ $ev->menunggu_count }} &bull; Diterima: {{ $ev->diterima_count }}
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $ev->status === 'buka' ? 'bg-success' : ($ev->status === 'draf' ? 'bg-secondary' : 'bg-dark') }}">
                                {{ $ev->labelStatus() }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.event.show', $ev) }}" class="btn btn-sm btn-outline-primary">
                                Peserta ({{ $ev->jumlahTerdaftar() }})
                            </a>
                            <a href="{{ route('admin.event.edit', $ev) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <form method="POST" action="{{ route('admin.event.destroy', $ev) }}" class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus event {{ $ev->judul }}?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-secondary">Belum ada data event turnamen.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
