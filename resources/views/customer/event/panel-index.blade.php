@extends('layouts.panel')

@section('judul', 'Event & Turnamen')
@section('subjudul', 'Lihat informasi lengkap, aturan turnamen, dan daftarkan tim Anda langsung di sini.')

@section('konten')
{{-- Ringkasan Event --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Event dibuka</div>
            <div class="angka">{{ $events->filter->bisaDidaftar()->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Pendaftaran tim saya</div>
            <div class="angka">{{ $myRegistrations->count() }}</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Diterima / Menunggu</div>
            <div class="angka">{{ $myRegistrations->where('status', 'diterima')->count() }} / {{ $myRegistrations->where('status', 'menunggu')->count() }}</div>
        </div>
    </div>
</div>

{{-- Filter & Pencarian --}}
<div class="admin-card mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('user.event.index', array_filter(['cari' => request('cari')])) }}"
           class="btn btn-sm {{ ! request('status') ? 'btn-success' : 'btn-outline-secondary' }}">
            Semua
        </a>
        <a href="{{ route('user.event.index', array_filter(['status' => 'buka', 'cari' => request('cari')])) }}"
           class="btn btn-sm {{ request('status') === 'buka' ? 'btn-success' : 'btn-outline-secondary' }}">
            Pendaftaran Dibuka
        </a>
        <a href="{{ route('user.event.index', array_filter(['status' => 'tutup', 'cari' => request('cari')])) }}"
           class="btn btn-sm {{ request('status') === 'tutup' ? 'btn-success' : 'btn-outline-secondary' }}">
            Ditutup
        </a>
        <a href="{{ route('user.event.index', array_filter(['status' => 'selesai', 'cari' => request('cari')])) }}"
           class="btn btn-sm {{ request('status') === 'selesai' ? 'btn-success' : 'btn-outline-secondary' }}">
            Selesai
        </a>
    </div>

    <form method="GET" action="{{ route('user.event.index') }}" class="d-flex gap-2">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <input type="text" name="cari" class="form-control form-control-sm" value="{{ request('cari') }}" placeholder="Cari nama turnamen...">
        <button class="btn btn-sm btn-outline-primary">Cari</button>
    </form>
</div>

{{-- Daftar Kartu Event --}}
<div class="row g-4 mb-4">
    @forelse ($events as $ev)
        <div class="col-md-6 col-xl-4">
            @include('customer.event._card', ['ev' => $ev])
        </div>
    @empty
        <div class="col-12">
            <div class="admin-card text-center py-5">
                <h2 class="h5 fw-bold mb-1">Belum Ada Event Turnamen</h2>
                <p class="text-secondary mb-0">Informasi turnamen terbaru akan tampil di sini saat dipublikasikan oleh admin.</p>
            </div>
        </div>
    @endforelse
</div>

{{-- Riwayat Pendaftaran Turnamen Saya --}}
<div class="admin-card">
    <h2 class="h5 fw-bold mb-3">Riwayat Pendaftaran Turnamen Saya</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Turnamen</th>
                    <th>Nama Tim</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($myRegistrations as $reg)
                    <tr>
                        <td class="fw-bold">{{ $reg->kode }}</td>
                        <td>
                            <div class="fw-semibold">{{ $reg->event?->judul ?? '-' }}</div>
                            <div class="small text-secondary">{{ $reg->event?->tanggalPelaksanaanLabel() ?? '' }}</div>
                        </td>
                        <td>{{ $reg->nama_tim }}</td>
                        <td>
                            <span class="badge {{ $reg->status === 'diterima' ? 'bg-success' : ($reg->status === 'ditolak' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                {{ $reg->labelStatus() }}
                            </span>
                            @if ($reg->catatan_admin)
                                <div class="small text-secondary mt-1">{{ $reg->catatan_admin }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($reg->event && $reg->event->status !== 'draf')
                                <a href="{{ route('event.show', $reg->event) }}" class="btn btn-sm btn-outline-primary">Detail &amp; Aturan</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-secondary">Anda belum mendaftarkan tim pada turnamen mana pun.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
