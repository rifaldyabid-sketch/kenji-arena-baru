@extends('layouts.customer')

@section('judul', 'Galeri Foto')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="hero-badge mb-2">DOKUMENTASI KENJI ARENA</span>
                <h1 class="section-title mb-1">Galeri <span>Kenji Arena</span></h1>
                <p class="text-secondary mb-0">Kumpulan momen terbaik pemain, keseruan event &amp; turnamen, serta suasana lapangan.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('galeri.index') }}"
                   class="btn btn-sm {{ ! $kategoriAktif ? 'btn-kenji' : 'btn-outline-light' }}">
                    Semua
                </a>
                @foreach ($kategoriList as $kode => $label)
                    <a href="{{ route('galeri.index', ['kategori' => $kode]) }}"
                       class="btn btn-sm {{ $kategoriAktif === $kode ? 'btn-kenji' : 'btn-outline-light' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="row g-4">
            @forelse ($daftar as $item)
                <div class="col-sm-6 col-lg-4">
                    <div class="card-kenji h-100 overflow-hidden d-flex flex-column">
                        <a href="#"
                           class="d-block text-decoration-none"
                           data-bs-toggle="modal"
                           data-bs-target="#modalFotoGaleri{{ $item->id }}">
                            <div style="height: 220px; background: #0f172a; overflow: hidden;">
                                @if ($item->fotoUrl())
                                    <img src="{{ $item->fotoUrl() }}"
                                         alt="{{ $item->judul }}"
                                         class="w-100 h-100"
                                         style="object-fit: cover; transition: transform .25s ease;"
                                         onmouseover="this.style.transform='scale(1.04)'"
                                         onmouseout="this.style.transform='scale(1)'">
                                @endif
                            </div>
                        </a>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge {{ $item->kategori === 'event' ? 'bg-warning text-dark' : ($item->kategori === 'pemain' ? 'bg-primary' : 'bg-success') }}">
                                    {{ $item->labelKategori() }}
                                </span>
                                @if ($item->tanggal)
                                    <span class="small text-secondary">{{ $item->tanggal->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                            <h2 class="h6 fw-bold mb-1">{{ $item->judul }}</h2>
                            @if ($item->keterangan)
                                <p class="small text-secondary mb-0">{{ $item->keterangan }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Lightbox Modal --}}
                <div class="modal fade" id="modalFotoGaleri{{ $item->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content bg-dark text-white border-secondary">
                            <div class="modal-header border-secondary">
                                <div>
                                    <h3 class="modal-title h6 fw-bold mb-0">{{ $item->judul }}</h3>
                                    <div class="small text-secondary">
                                        {{ $item->labelKategori() }}
                                        @if ($item->tanggal)
                                            &bull; {{ $item->tanggal->translatedFormat('d F Y') }}
                                        @endif
                                    </div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body text-center p-2">
                                @if ($item->fotoUrl())
                                    <img src="{{ $item->fotoUrl() }}" alt="{{ $item->judul }}" class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
                                @endif
                                @if ($item->keterangan)
                                    <p class="small text-light opacity-75 mt-3 mb-1 px-2">{{ $item->keterangan }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card-kenji p-5 text-center text-secondary">
                        Belum ada foto di galeri untuk kategori ini.
                    </div>
                </div>
            @endforelse
        </div>

        @if (method_exists($daftar, 'hasPages') && $daftar->hasPages())
            <div class="mt-4 d-flex justify-content-center">
                {{ $daftar->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
