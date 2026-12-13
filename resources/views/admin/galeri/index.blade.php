@extends('layouts.admin')

@section('judul', 'Kelola Galeri & Folder Album')
@section('subjudul', 'Kelola folder album foto dan unggah foto tanpa batas ke setiap album Kenji Arena.')

@section('konten')
{{-- A. Kelola Folder / Album --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Folder Album Foto ({{ $albums->count() }})</h2>
            <div class="small text-secondary">Atur urutan tampil, sampul album, status aktif/nonaktif, atau buka folder untuk mengelola fotonya.</div>
        </div>
        <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahAlbum">
            + Tambah Album Baru
        </button>
    </div>

    <div class="row g-3">
        @forelse ($albums as $album)
            @php
                $isSelected = $albumAktif && $albumAktif->id === $album->id;
            @endphp
            <div class="col-md-6 col-xl-4">
                <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column bg-white {{ $isSelected ? 'border-primary border-2 shadow-sm' : '' }}">
                    <div class="position-relative" style="height: 155px; background: #0f172a;">
                        @if ($album->coverUrl())
                            <img src="{{ $album->coverUrl() }}" alt="{{ $album->nama }}" class="w-100 h-100" style="object-fit: cover;">
                        @else
                            <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-warning">
                                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                                <span class="small text-light opacity-75 mt-1">Belum ada sampul</span>
                            </div>
                        @endif
                        <span class="position-absolute top-0 start-0 m-2 badge {{ $album->is_active ? 'bg-success' : 'bg-secondary' }}">
                            {{ $album->is_active ? 'Publik' : 'Disembunyikan' }}
                        </span>
                        <span class="position-absolute top-0 end-0 m-2 badge bg-dark text-warning">
                            {{ $album->photos_count }} Foto
                        </span>
                    </div>

                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="badge bg-primary-subtle text-primary">{{ $album->labelKategori() }}</span>
                            <span class="small text-secondary">Urutan #{{ $album->urutan }}</span>
                        </div>
                        <h3 class="h6 fw-bold mb-1">{{ $album->nama }}</h3>
                        @if ($album->deskripsi)
                            <p class="small text-secondary mb-2">{{ \Illuminate\Support\Str::limit($album->deskripsi, 90) }}</p>
                        @endif
                        <div class="small text-secondary mb-3">
                            Update foto terakhir: {{ $album->latestPhoto?->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}
                        </div>

                        <div class="mt-auto pt-2 border-top d-flex flex-wrap gap-1">
                            <a href="{{ route('admin.galeri.index', ['album_id' => $album->id]) }}#daftar-foto"
                               class="btn btn-sm {{ $isSelected ? 'btn-primary' : 'btn-outline-primary' }} flex-grow-1">
                                Kelola Foto ({{ $album->photos_count }})
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalEditAlbum{{ $album->id }}">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('admin.galeri.album.toggle', $album) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $album->is_active ? 'btn-outline-warning text-dark' : 'btn-outline-success' }}">
                                    {{ $album->is_active ? 'Sembunyikan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.galeri.album.destroy', $album) }}" class="d-inline" onsubmit="return confirm('Hapus album {{ $album->nama }} beserta seluruh {{ $album->photos_count }} foto di dalamnya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal Edit Album --}}
            <div class="modal fade" id="modalEditAlbum{{ $album->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('admin.galeri.album.update', $album) }}" enctype="multipart/form-data" class="modal-content">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title h6 fw-bold">Edit Folder Album</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body row g-3">
                            <div class="col-12">
                                <label class="form-label">Nama album</label>
                                <input type="text" name="nama" class="form-control" value="{{ $album->nama }}" required maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kategori</label>
                                <select name="kategori" class="form-select" required>
                                    @foreach ($kategoriList as $kode => $label)
                                        <option value="{{ $kode }}" @selected($album->kategori === $kode)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Urutan</label>
                                <input type="number" name="urutan" class="form-control" min="0" value="{{ $album->urutan }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tampil</label>
                                <select name="is_active" class="form-select">
                                    <option value="1" @selected($album->is_active)>Aktif</option>
                                    <option value="0" @selected(! $album->is_active)>Sembunyi</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Deskripsi singkat</label>
                                <textarea name="deskripsi" class="form-control" rows="2" maxlength="600">{{ $album->deskripsi }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Ganti foto sampul (opsional, maks 5MB)</label>
                                <input type="file" name="cover_photo" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Album</button>
                        </div>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-12 text-secondary text-center py-4">Belum ada folder album.</div>
        @endforelse
    </div>
</div>

{{-- B. Upload Banyak Foto Sekaligus (Unlimited) --}}
<form method="POST" action="{{ route('admin.galeri.photos.store') }}" enctype="multipart/form-data" class="admin-card mb-4">
    @csrf
    <h2 class="h5 fw-bold mb-1">Upload Banyak Foto Sekaligus</h2>
    <p class="small text-secondary mb-3">Pilih folder album tujuan lalu pilih 1 atau banyak foto sekaligus (tidak ada batas jumlah foto per album).</p>
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="upload_album_id">Folder Album Tujuan</label>
            <select id="upload_album_id" name="album_id" class="form-select" required>
                @foreach ($albums as $alb)
                    <option value="{{ $alb->id }}" @selected((int) old('album_id', $albumAktif?->id) === $alb->id)>
                        {{ $alb->nama }} ({{ $alb->labelKategori() }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="upload_fotos">Pilih Foto (Bisa Banyak Sekaligus, JPG/PNG/WEBP maks 5MB/foto)</label>
            <input type="file" id="upload_fotos" name="fotos[]" class="form-control" accept="image/*" multiple required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="upload_tanggal">Tanggal (opsional)</label>
            <input type="date" id="upload_tanggal" name="tanggal" class="form-control" value="{{ old('tanggal', now()->toDateString()) }}">
        </div>
        <div class="col-md-5">
            <label class="form-label" for="upload_judul">Judul / Awalan Nama Foto (opsional)</label>
            <input type="text" id="upload_judul" name="judul" class="form-control" value="{{ old('judul') }}" maxlength="150" placeholder="Kosongkan untuk pakai nama file otomatis">
        </div>
        <div class="col-md-5">
            <label class="form-label" for="upload_keterangan">Keterangan singkat (opsional)</label>
            <input type="text" id="upload_keterangan" name="keterangan" class="form-control" value="{{ old('keterangan') }}" maxlength="500" placeholder="Deskripsi singkat momen">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-success w-100 fw-semibold">Upload Foto</button>
        </div>
    </div>
</form>

{{-- C. Daftar Foto dalam Album / Semua Foto --}}
<div id="daftar-foto" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h2 class="h5 fw-bold mb-0">
            @if ($albumAktif)
                Isi Album: {{ $albumAktif->nama }} ({{ $daftar->total() }} Foto)
            @else
                Semua Foto Galeri ({{ $daftar->total() }} Foto)
            @endif
        </h2>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.galeri.index') }}#daftar-foto"
           class="btn btn-sm {{ ! $albumAktif && ! $kategoriAktif ? 'btn-primary' : 'btn-outline-secondary bg-white' }}">
            Semua Foto
        </a>
        @foreach ($albums as $alb)
            <a href="{{ route('admin.galeri.index', ['album_id' => $alb->id]) }}#daftar-foto"
               class="btn btn-sm {{ $albumAktif && $albumAktif->id === $alb->id ? 'btn-primary' : 'btn-outline-secondary bg-white' }}">
                {{ $alb->nama }} ({{ $alb->photos_count }})
            </a>
        @endforeach
    </div>
</div>

<div class="row g-3">
    @forelse ($daftar as $item)
        <div class="col-sm-6 col-md-4 col-xl-3">
            <div class="admin-card p-0 overflow-hidden h-100 d-flex flex-column">
                <div class="position-relative" style="height: 175px; background: #0f172a;">
                    @if ($item->fotoUrl())
                        <img src="{{ $item->fotoUrl() }}" alt="{{ $item->judul }}" class="w-100 h-100" style="object-fit: cover;">
                    @endif
                    @if ($item->is_cover)
                        <span class="position-absolute top-0 start-0 m-2 badge bg-warning text-dark fw-bold">Sampul Utama</span>
                    @endif
                    <span class="position-absolute bottom-0 end-0 m-2 badge bg-dark bg-opacity-75">Urutan #{{ $item->urutan }}</span>
                </div>
                <div class="p-3 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="badge bg-primary-subtle text-primary text-truncate" style="max-width: 145px;">
                            {{ $item->album?->nama ?? $item->labelKategori() }}
                        </span>
                        <span class="small text-secondary">{{ $item->created_at?->format('d M Y') }}</span>
                    </div>
                    <h3 class="h6 fw-bold mb-1 text-truncate" title="{{ $item->judul }}">{{ $item->judul }}</h3>
                    @if ($item->keterangan)
                        <p class="small text-secondary mb-2">{{ \Illuminate\Support\Str::limit($item->keterangan, 75) }}</p>
                    @endif
                    <div class="mt-auto pt-2 border-top d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm btn-outline-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#modalEditGaleri{{ $item->id }}">
                            Edit
                        </button>
                        @if ($item->album_id && ! $item->is_cover)
                            <form method="POST" action="{{ route('admin.galeri.photo.cover', $item) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning text-dark" title="Jadikan foto sampul album">Sampul</button>
                            </form>
                        @endif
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
                                <label class="form-label">Nama / Judul foto</label>
                                <input type="text" name="judul" class="form-control" value="{{ $item->judul }}" required maxlength="150">
                            </div>
                            <div class="row g-2">
                                <div class="col-7">
                                    <label class="form-label">Folder Album</label>
                                    <select name="album_id" class="form-select" required>
                                        @foreach ($albums as $alb)
                                            <option value="{{ $alb->id }}" @selected($item->album_id === $alb->id)>{{ $alb->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-5">
                                    <label class="form-label">Urutan foto</label>
                                    <input type="number" name="urutan" class="form-control" min="0" value="{{ $item->urutan }}">
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" value="{{ $item->tanggal?->toDateString() }}">
                            </div>
                            <div>
                                <label class="form-label">Deskripsi foto</label>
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
                Belum ada foto pada album ini. Unggah banyak foto sekaligus melalui form di atas.
            </div>
        </div>
    @endforelse
</div>

@if ($daftar->hasPages())
    <div class="mt-4">{{ $daftar->links() }}</div>
@endif

{{-- Modal Tambah Album Baru --}}
<div class="modal fade" id="modalTambahAlbum" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.galeri.album.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title h6 fw-bold">Tambah Folder Album Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="new_album_nama">Nama Album</label>
                    <input type="text" id="new_album_nama" name="nama" class="form-control" required maxlength="150" placeholder="Contoh: Turnamen Kenji Cup 2026">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="new_album_kat">Kategori</label>
                    <select id="new_album_kat" name="kategori" class="form-select" required>
                        @foreach ($kategoriList as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="new_album_urut">Urutan</label>
                    <input type="number" id="new_album_urut" name="urutan" class="form-control" min="0" value="{{ $albums->count() + 1 }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="new_album_active">Status</label>
                    <select id="new_album_active" name="is_active" class="form-select">
                        <option value="1" selected>Aktif</option>
                        <option value="0">Sembunyi</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="new_album_desc">Deskripsi singkat</label>
                    <textarea id="new_album_desc" name="deskripsi" class="form-control" rows="2" maxlength="600" placeholder="Ceritakan isi dokumentasi album ini"></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="new_album_cover">Foto sampul album (opsional, maks 5MB)</label>
                    <input type="file" id="new_album_cover" name="cover_photo" class="form-control" accept="image/*">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Buat Album</button>
            </div>
        </form>
    </div>
</div>
@endsection
