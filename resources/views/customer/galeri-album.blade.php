@extends('layouts.customer')

@section('judul', $album->nama.' — Galeri Foto')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        {{-- Breadcrumb & Tombol Kembali --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('beranda') }}" class="text-decoration-none">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('galeri.index') }}" class="text-decoration-none">Galeri</a></li>
                    <li class="breadcrumb-item active text-white fw-semibold" aria-current="page">{{ $album->nama }}</li>
                </ol>
            </nav>
            <a href="{{ route('galeri.index') }}" class="btn btn-sm btn-outline-light fw-semibold">
                &larr; Kembali ke Semua Album
            </a>
        </div>

        {{-- Header Detail Album --}}
        <div class="card-kenji p-4 mb-4">
            <div class="row g-4 align-items-center">
                @if ($album->coverUrl())
                    <div class="col-md-4 col-lg-3">
                        <div class="rounded-3 overflow-hidden border border-primary border-opacity-25" style="aspect-ratio: 4/3; background: #09152b;">
                            <img src="{{ $album->coverUrl() }}" alt="Sampul {{ $album->nama }}" class="w-100 h-100" style="object-fit: cover;">
                        </div>
                    </div>
                @endif
                <div class="{{ $album->coverUrl() ? 'col-md-8 col-lg-9' : 'col-12' }}">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="hero-badge mb-0">{{ strtoupper($album->labelKategori()) }}</span>
                        <span class="badge bg-warning text-dark fw-bold px-3 py-2">{{ $totalPhotos }} Foto</span>
                    </div>
                    <h1 class="section-title mb-2">{{ $album->nama }}</h1>
                    @if ($album->deskripsi)
                        <p class="text-secondary mb-0">{{ $album->deskripsi }}</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Photo Gallery Grid --}}
        @php
            $lightboxItems = $photos->getCollection()->values()->map(function ($item, $idx) use ($photos) {
                $globalNum = (($photos->currentPage() - 1) * $photos->perPage()) + $idx + 1;
                return [
                    'url' => $item->fotoUrl(),
                    'judul' => $item->judul,
                    'keterangan' => $item->keterangan ?? '',
                    'tanggal' => $item->tanggal ? $item->tanggal->translatedFormat('d F Y') : '',
                    'nomor' => $globalNum,
                ];
            })->all();
        @endphp

        <div class="row g-3 g-md-4" id="kenji-album-grid">
            @forelse ($photos as $idx => $item)
                <div class="col-6 col-md-4 col-lg-3">
                    <button type="button"
                            class="card-kenji kenji-photo-tile w-100 p-0 border-0 text-start overflow-hidden d-flex flex-column h-100"
                            data-lightbox-index="{{ $idx }}"
                            aria-label="Perbesar foto {{ $item->judul }}">
                        <div class="kenji-photo-frame w-100">
                            @if ($item->fotoUrl())
                                <img src="{{ $item->fotoUrl() }}" alt="{{ $item->judul }}" class="kenji-photo-img" loading="lazy">
                            @endif
                            <span class="kenji-photo-zoom-hint" aria-hidden="true">&#128269;</span>
                        </div>
                        <div class="p-3 w-100">
                            <div class="fw-bold text-white small text-truncate">{{ $item->judul }}</div>
                            @if ($item->keterangan)
                                <div class="small text-secondary text-truncate mt-1" style="font-size: .76rem;">{{ $item->keterangan }}</div>
                            @endif
                        </div>
                    </button>
                </div>
            @empty
                <div class="col-12">
                    <div class="card-kenji p-5 text-center text-secondary">
                        Belum ada foto di dalam album <strong>{{ $album->nama }}</strong>.
                    </div>
                </div>
            @endforelse
        </div>

        @if ($photos->hasPages())
            <div class="mt-4 d-flex justify-content-center">
                {{ $photos->links() }}
            </div>
        @endif

        {{-- Navigasi Cepat ke Album Lainnya --}}
        @if ($otherAlbums->isNotEmpty())
            <div class="mt-5 pt-4 border-top border-light border-opacity-10">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="h5 fw-bold text-white mb-0">Album Lainnya</h2>
                    <a href="{{ route('galeri.index') }}" class="small text-decoration-none fw-semibold">Lihat Semua Album &rarr;</a>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($otherAlbums as $other)
                        <a href="{{ route('galeri.show', $other) }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                            {{ $other->nama }} <span class="opacity-75 ms-1">({{ $other->photos_count }})</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

{{-- Interactive Lightbox Modal (Keyboard Left/Right/ESC + Prev/Next + Counter) --}}
<div id="kenji-lightbox" class="kenji-lightbox d-none" role="dialog" aria-modal="true" aria-label="Penampil Foto Galeri">
    <div class="kenji-lightbox-backdrop" data-lb-close></div>
    <div class="kenji-lightbox-dialog">
        <div class="kenji-lightbox-topbar">
            <span id="lb-counter" class="badge bg-warning text-dark fw-bold px-3 py-2">1 dari {{ $totalPhotos }}</span>
            <button type="button" class="kenji-lb-btn-close" data-lb-close aria-label="Tutup lightbox">&times;</button>
        </div>

        <div class="kenji-lightbox-stage">
            <button type="button" id="lb-prev" class="kenji-lb-nav kenji-lb-prev" aria-label="Foto sebelumnya">&#8249;</button>
            <img id="lb-img" src="" alt="" class="kenji-lb-image">
            <button type="button" id="lb-next" class="kenji-lb-nav kenji-lb-next" aria-label="Foto berikutnya">&#8250;</button>
        </div>

        <div class="kenji-lightbox-caption">
            <div id="lb-title" class="fw-bold text-white"></div>
            <div id="lb-desc" class="small text-secondary mt-1"></div>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const items = @json($lightboxItems);
    const totalAlbumPhotos = {{ (int) $totalPhotos }};
    const lb = document.getElementById('kenji-lightbox');
    if (!lb || !items.length) return;

    const lbImg = document.getElementById('lb-img');
    const lbTitle = document.getElementById('lb-title');
    const lbDesc = document.getElementById('lb-desc');
    const lbCounter = document.getElementById('lb-counter');
    const btnPrev = document.getElementById('lb-prev');
    const btnNext = document.getElementById('lb-next');

    let currentIdx = 0;

    function render(idx) {
        if (!items.length) return;
        currentIdx = (idx + items.length) % items.length;
        const item = items[currentIdx];
        lbImg.src = item.url || '';
        lbImg.alt = item.judul || '';
        lbTitle.textContent = item.judul || '';
        const meta = [item.tanggal, item.keterangan].filter(Boolean).join(' • ');
        lbDesc.textContent = meta;
        lbCounter.textContent = item.nomor + ' dari ' + Math.max(totalAlbumPhotos, items.length);

        const multi = items.length > 1;
        btnPrev.classList.toggle('d-none', !multi);
        btnNext.classList.toggle('d-none', !multi);
    }

    function openAt(idx) {
        render(idx);
        lb.classList.remove('d-none');
        document.body.style.overflow = 'hidden';
    }

    function closeLb() {
        lb.classList.add('d-none');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-lightbox-index]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openAt(Number(btn.dataset.lightboxIndex || 0));
        });
    });

    lb.querySelectorAll('[data-lb-close]').forEach(function (el) {
        el.addEventListener('click', closeLb);
    });

    btnPrev.addEventListener('click', function () { render(currentIdx - 1); });
    btnNext.addEventListener('click', function () { render(currentIdx + 1); });

    document.addEventListener('keydown', function (e) {
        if (lb.classList.contains('d-none')) return;
        if (e.key === 'Escape') closeLb();
        else if (e.key === 'ArrowLeft') render(currentIdx - 1);
        else if (e.key === 'ArrowRight') render(currentIdx + 1);
    });
});
</script>
@endpush
