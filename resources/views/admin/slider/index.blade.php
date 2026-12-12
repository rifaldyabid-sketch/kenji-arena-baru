@extends('layouts.admin')

@section('judul', 'Slider Beranda')
@section('subjudul', 'Kelola 4 slide otomatis di sebelah panel Live Status Lapangan (urutan, status aktif/nonaktif, gambar cover, dan teks).')

@section('konten')
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small text-secondary">
            Setiap slide otomatis terhubung ke data asli website. Kelola isi masing-masing kategori melalui pintasan berikut:
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.galeri.index') }}" class="btn btn-sm btn-outline-primary">Kelola Galeri</a>
            <a href="{{ route('admin.jadwal.index') }}" class="btn btn-sm btn-outline-primary">Kelola Jadwal</a>
            <a href="{{ route('admin.pengaturan.index') }}" class="btn btn-sm btn-outline-primary">Kelola Fasilitas</a>
            <a href="{{ route('admin.event.index') }}" class="btn btn-sm btn-outline-primary">Kelola Event</a>
        </div>
    </div>
</div>

<div class="row g-4">
    @foreach ($slides as $slide)
        @php
            $badgeColor = match ($slide->kategori) {
                'galeri' => 'bg-primary',
                'jadwal' => 'bg-success',
                'fasilitas' => 'bg-info text-dark',
                'event' => 'bg-warning text-dark',
                default => 'bg-secondary',
            };
        @endphp
        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.slider.update', $slide) }}" enctype="multipart/form-data" class="admin-card h-100">
                @csrf
                @method('PUT')
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-2 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge {{ $badgeColor }} text-uppercase">Slide {{ $slide->kategori }}</span>
                        <span class="badge {{ $slide->is_active ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }}">
                            {{ $slide->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="active_{{ $slide->id }}" name="is_active" value="1" @checked($slide->is_active)>
                        <label class="form-check-label small fw-semibold" for="active_{{ $slide->id }}">Tampilkan di Beranda</label>
                    </div>
                </div>

                @if ($slide->coverUrl())
                    <div class="mb-3 position-relative rounded overflow-hidden border" style="height: 150px; background: #0b1f3a;">
                        <img src="{{ $slide->coverUrl() }}" alt="{{ $slide->judul }}" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="hapus_cover_{{ $slide->id }}" name="hapus_cover" value="1">
                        <label class="form-check-label small text-danger" for="hapus_cover_{{ $slide->id }}">Hapus cover kustom (gunakan foto otomatis dari database)</label>
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold" for="urutan_{{ $slide->id }}">Urutan</label>
                        <input type="number" id="urutan_{{ $slide->id }}" name="urutan" class="form-control form-control-sm" min="1" max="20" value="{{ $slide->urutan }}" required>
                    </div>
                    <div class="col-8">
                        <label class="form-label small fw-semibold" for="subjudul_{{ $slide->id }}">Badge / Subjudul</label>
                        <input type="text" id="subjudul_{{ $slide->id }}" name="subjudul" class="form-control form-control-sm" value="{{ $slide->subjudul }}" maxlength="120">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="judul_{{ $slide->id }}">Judul Slide</label>
                        <input type="text" id="judul_{{ $slide->id }}" name="judul" class="form-control form-control-sm" value="{{ $slide->judul }}" required maxlength="150">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="deskripsi_{{ $slide->id }}">Deskripsi</label>
                        <textarea id="deskripsi_{{ $slide->id }}" name="deskripsi" class="form-control form-control-sm" rows="2" maxlength="600">{{ $slide->deskripsi }}</textarea>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="tombol_{{ $slide->id }}">Teks Tombol</label>
                        <input type="text" id="tombol_{{ $slide->id }}" name="tombol_teks" class="form-control form-control-sm" value="{{ $slide->tombol_teks }}" required maxlength="60">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="cover_{{ $slide->id }}">Gambar Cover (opsional)</label>
                        <input type="file" id="cover_{{ $slide->id }}" name="cover_image" class="form-control form-control-sm" accept="image/*">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-sm btn-primary px-4">Simpan Slide {{ ucfirst($slide->kategori) }}</button>
                    </div>
                </div>
            </form>
        </div>
    @endforeach
</div>
@endsection
