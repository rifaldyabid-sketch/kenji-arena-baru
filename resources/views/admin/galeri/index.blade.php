@extends('layouts.admin')

@section('judul', 'Galeri Foto')
@section('subjudul', 'Unggah dan kelola dokumentasi foto pemain, event/turnamen, serta suasana lapangan Kenji Arena.')

@section('konten')
{{-- Form Tambah Foto Galeri --}}
<form method="POST" action="{{ route('admin.galeri.store') }}" enctype="multipart/form-data" class="admin-card mb-4">
    @csrf
    <h2 class="h5 fw-bold mb-3">Tambah Foto Galeri</h2>
    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label" for="judul_galeri">Judul foto</label>
            <input type="text" id="judul_galeri" name="judul" class="form-control" value="{{ old('judul') }}" placeholder="Contoh: Turnamen Kenji Cup 2026 / Tim Futsal Pedekik" required maxlength="150">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="kategori_galeri">Kategori</label>
            <select id="kategori_galeri" name="kategori" class="form-select" required>
                @foreach ($kategoriList as $kode => $label)
                    <option value="{{ $kode }}" @selected(old('kategori', 'pemain') === $kode)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="tanggal_galeri">Tanggal (opsional)</label>
            <input type="date" id="tanggal_galeri" name="tanggal" class="form-control" value="{{ old('tanggal', now()->toDateString()) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="foto_galeri">Foto (JPG/PNG/WEBP, maks 5MB)</label>
            <div class="input-group">
                <input type="file" id="foto_galeri" name="foto" class="form-control file-batal-input" accept="image/*" data-clear-btn="btn_batal_foto_galeri" required>
                <button type="button" id="btn_batal_foto_galeri" class="btn btn-outline-secondary d-none">Batalkan</button>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="keterangan_galeri">Keterangan singkat (opsional)</label>
            <input type="text" id="keterangan_galeri" name="keterangan" class="form-control" value="{{ old('keterangan') }}" placeholder="Deskripsi singkat momen atau nama event" maxlength="500">
        </div>
        <div class="col-12 d-flex justify-content-end">
            <button type="submit" class="btn btn-success px-4">Simpan ke Galeri</button>
        </div>
    </div>
</form>

{{-- Filter Kategori --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.galeri.index') }}"
       class="btn btn-sm {{ ! $kategoriAktif ? 'btn-primary' : 'btn-outline-secondary bg-white' }}">
        Semua
    </a>
    @foreach ($kategoriList as $kode => $label)
        <a href="{{ route('admin.galeri.index', ['kategori' => $kode]) }}"
           class="btn btn-sm {{ $kategoriAktif === $kode ? 'btn-primary' : 'btn-outline-secondary bg-white' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

{{-- Grid Daftar Foto --}}
<div class="row g-3">
    @forelse ($daftar as $item)
        <div class="col-sm-6 col-lg-4">
            <div class="admin-card p-0 overflow-hidden h-100 d-flex flex-column">
                <div style="height: 200px; background: #0f172a;">
                    @if ($item->fotoUrl())
                        <img src="{{ $item->fotoUrl() }}" alt="{{ $item->judul }}" class="w-100 h-100" style="object-fit: cover;">
                    @endif
                </div>
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        <span class="badge {{ $item->kategori === 'event' ? 'bg-warning text-dark' : ($item->kategori === 'pemain' ? 'bg-primary' : 'bg-success') }}">
                            {{ $item->labelKategori() }}
                        </span>
                        @if ($item->tanggal)
                            <span class="small text-secondary">{{ $item->tanggal->format('d M Y') }}</span>
                        @endif
                    </div>
                    <h3 class="h6 fw-bold mb-1">{{ $item->judul }}</h3>
                    @if ($item->keterangan)
                        <p class="small text-secondary mb-3">{{ $item->keterangan }}</p>
                    @endif
                    <div class="mt-auto pt-2 border-top d-flex gap-2">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary flex-grow-1"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditGaleri{{ $item->id }}">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('admin.galeri.destroy', $item) }}" onsubmit="return confirm('Hapus foto ini dari galeri?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Edit Foto --}}
        <div class="modal fade" id="modalEditGaleri{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.galeri.update', $item) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h2 class="modal-title h6 fw-bold">Edit Foto Galeri</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-3">
                            <div>
                                <label class="form-label">Judul foto</label>
                                <input type="text" name="judul" class="form-control" value="{{ $item->judul }}" required maxlength="150">
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label">Kategori</label>
                                    <select name="kategori" class="form-select" required>
                                        @foreach ($kategoriList as $kode => $label)
                                            <option value="{{ $kode }}" @selected($item->kategori === $kode)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control" value="{{ $item->tanggal?->toDateString() }}">
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="2" maxlength="500">{{ $item->keterangan }}</textarea>
                            </div>
                            <div>
                                <label class="form-label">Ganti foto (opsional)</label>
                                <input type="file" name="foto" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success btn-sm">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="admin-card text-center text-secondary py-5">
                Belum ada foto di galeri. Unggah foto pemain atau event melalui form di atas.
            </div>
        </div>
    @endforelse
</div>

@if ($daftar->hasPages())
    <div class="mt-4">
        {{ $daftar->links() }}
    </div>
@endif
@endsection
