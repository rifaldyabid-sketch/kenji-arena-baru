@extends('layouts.customer')

@section('judul', 'Galeri Foto')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        {{-- Header & Identitas Visual Galeri Kenji Arena --}}
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="hero-badge mb-2">DOKUMENTASI KENJI ARENA</span>
                <h1 class="section-title mb-1">Galeri <span>Kenji Arena</span></h1>
                <p class="text-secondary mb-0">Jelajahi folder album foto pemain, keseruan event &amp; turnamen, suasana lapangan, dan momen terbaik.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('galeri.index', array_filter(['cari' => $cari ?: null, 'urut' => $urut !== 'urutan' ? $urut : null])) }}"
                   class="btn btn-sm {{ ! $kategoriAktif ? 'btn-kenji' : 'btn-outline-light' }}">
                    Semua
                </a>
                @foreach ($kategoriList as $kode => $label)
                    <a href="{{ route('galeri.index', array_filter(['kategori' => $kode, 'cari' => $cari ?: null, 'urut' => $urut !== 'urutan' ? $urut : null])) }}"
                       class="btn btn-sm {{ $kategoriAktif === $kode ? 'btn-kenji' : 'btn-outline-light' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Bar Pencarian & Pengurutan Album --}}
        <form method="GET" action="{{ route('galeri.index') }}" class="card-kenji p-3 mb-4">
            @if ($kategoriAktif)
                <input type="hidden" name="kategori" value="{{ $kategoriAktif }}">
            @endif
            <div class="row g-2 align-items-center">
                <div class="col-md-7">
                    <input type="text"
                           name="cari"
                           class="form-control"
                           value="{{ $cari }}"
                           placeholder="Cari nama folder album foto...">
                </div>
                <div class="col-7 col-md-3">
                    <select name="urut" class="form-select" aria-label="Urutkan album">
                        <option value="urutan" @selected($urut === 'urutan')>Urutan Unggulan</option>
                        <option value="terbaru" @selected($urut === 'terbaru')>Album Terbaru</option>
                        <option value="terlama" @selected($urut === 'terlama')>Album Terlama</option>
                    </select>
                </div>
                <div class="col-5 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-kenji w-100">Cari</button>
                    @if ($cari !== '' || $kategoriAktif || $urut !== 'urutan')
                        <a href="{{ route('galeri.index') }}" class="btn btn-outline-light">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Grid Folder Album Foto --}}
        <div class="row g-4">
            @forelse ($albums as $album)
                @php
                    $cover = $album->coverUrl();
                @endphp
                <div class="col-sm-6 col-lg-4">
                    <a href="{{ route('galeri.show', $album) }}" class="kenji-album-link text-decoration-none d-block h-100">
                        <article class="card-kenji kenji-album-card h-100 d-flex flex-column overflow-hidden">
                            <div class="kenji-album-cover">
                                @if ($cover)
                                    <img src="{{ $cover }}" alt="{{ $album->nama }}" class="kenji-album-img" loading="lazy">
                                @else
                                    <div class="kenji-album-placeholder d-flex flex-column align-items-center justify-content-center h-100">
                                        <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="#ffd21f" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                        </svg>
                                        <span class="small text-secondary mt-2">Folder Album</span>
                                    </div>
                                @endif
                                <div class="kenji-album-overlay"></div>
                                <span class="kenji-folder-pill">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/>
                                    </svg>
                                    <span>{{ $album->labelKategori() }}</span>
                                </span>
                                <span class="kenji-count-pill">
                                    {{ $album->photos_count }} Foto
                                </span>
                            </div>

                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="kenji-folder-icon-sm" aria-hidden="true">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                                        </svg>
                                    </span>
                                    <h2 class="h5 fw-bold text-white mb-0">{{ $album->nama }}</h2>
                                </div>

                                @if ($album->deskripsi)
                                    <p class="small text-secondary mb-3 flex-grow-1" style="line-height: 1.55;">
                                        {{ \Illuminate\Support\Str::limit($album->deskripsi, 115) }}
                                    </p>
                                @else
                                    <div class="flex-grow-1"></div>
                                @endif

                                <div class="d-flex justify-content-between align-items-center pt-3 border-top border-light border-opacity-10">
                                    <span class="small fw-semibold" style="color: var(--hijau);">
                                        {{ $album->photos_count }} foto tersimpan
                                    </span>
                                    <span class="small fw-semibold text-white kenji-album-cta">
                                        Buka Folder &rarr;
                                    </span>
                                </div>
                            </div>
                        </article>
                    </a>
                </div>
            @empty
                <div class="col-12">
                    <div class="card-kenji p-5 text-center text-secondary">
                        Belum ada folder album yang sesuai dengan pencarian atau kategori ini.
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
