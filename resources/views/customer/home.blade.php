@extends('layouts.customer')

@section('konten')

{{-- ============ HERO + LIVE STATUS & AUTOMATIC SLIDER ============ --}}
@php
    $heroBg = $backgroundUrl ?: asset('img/hero-futsal.jpg');
    $fallbackSlideImg = ($utama && $utama->fotoUrl()) ? $utama->fotoUrl() : $heroBg;
    $fasilitasSlideList = array_values(array_filter(array_map('trim', explode("\n", (string) $site->get('fasilitas')))));
    $slotBookedCount = count(array_filter($slotHariIni ?? [], fn ($st) => $st !== 'tersedia'));
    $slotKosongCount = count(array_filter($slotHariIni ?? [], fn ($st) => $st === 'tersedia'));
@endphp
<section class="hero hero-photo" style="background-image: url('{{ $heroBg }}')">
    <div class="container">
        <div class="row align-items-center mb-4 pb-lg-2">
            <div class="col-lg-9">
                <span class="hero-badge">{{ strtoupper($site->get('tagline')) }}</span>
                <h1>
                    WUJUDKAN AKSI TERBAIKMU DI<br>
                    <span class="gradasi">KENJI ARENA SPORT</span>
                </h1>
                <p class="lead mb-3">{{ $site->get('deskripsi_hero') }}</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ auth()->check() ? route('jadwal') : route('daftar') }}" class="btn btn-kenji">Pesan Lapangan</a>
                    <a href="{{ route('jadwal.publik') }}" class="btn btn-outline-light px-4 py-2 fw-semibold">Cek Jadwal Lapangan</a>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-stretch">
            {{-- Kolom Kiri: LIVE STATUS LAPANGAN HARI INI (dipertahankan penuh) --}}
            <div class="col-lg-5 d-flex">
                @if ($utama && $ringkasan)
                    <div class="card-kenji live-card w-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
                                <div>
                                    <div class="live-label"><span class="live-dot"></span>LIVE STATUS LAPANGAN HARI INI</div>
                                    <div class="fw-bold mt-2">{{ $utama->nama }}</div>
                                    <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($utama->fasilitas, 95) }}</div>
                                </div>
                                <div class="text-end small text-secondary flex-shrink-0">{{ \Carbon\Carbon::parse($hariIni)->translatedFormat('l, d F Y') }}</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-secondary">Ketersediaan hari ini</span>
                                <span class="fw-bold" style="color: var(--hijau)">{{ $ringkasan['kosong'] }} / {{ $ringkasan['total'] }} slot kosong</span>
                            </div>
                            <div class="progress-kenji mb-4"><div style="width: {{ $ringkasan['persen'] }}%"></div></div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <div class="mini-stat">
                                    <div class="small text-secondary">Siang ({{ sprintf('%02d:00', \App\Services\BookingService::jamBuka()) }}–17:00)</div>
                                    <div class="fw-bold">{{ $ringkasan['siang']['kosong'] }} jam tersisa</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="mini-stat">
                                    <div class="small text-secondary">Malam (17:00–{{ sprintf('%02d:00', \App\Services\BookingService::jamTutup()) }})</div>
                                    <div class="fw-bold">{{ $ringkasan['malam']['kosong'] }} jam tersisa</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card-kenji live-card w-100">
                        <p class="mb-0 text-secondary">Belum ada lapangan aktif. Tambahkan lapangan di dashboard admin.</p>
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: AUTOMATIC CONTENT SLIDER (4 Kategori: Galeri, Jadwal, Fasilitas, Event) --}}
            <div class="col-lg-7 d-flex">
                @if (isset($homeSlides) && $homeSlides->isNotEmpty())
                    <div id="kenji-home-slider" class="kenji-slider w-100" data-interval="5000" aria-roledescription="carousel" aria-label="Sorotan Kenji Arena">
                        <div class="kenji-slider-progress"><div class="kenji-slider-progress-fill"></div></div>

                        <div class="kenji-slider-track">
                            @foreach ($homeSlides as $idx => $slide)
                                @php
                                    $slideBg = $slide->coverUrl();
                                    $slideUrl = route('jadwal.publik');
                                    $slideTitle = $slide->judul;
                                    $slideDesc = $slide->deskripsi;

                                    if ($slide->kategori === 'galeri') {
                                        $slideUrl = route('galeri.index');
                                        if (! $slideBg && $galeri->isNotEmpty()) {
                                            $slideBg = $galeri->first()->fotoUrl();
                                        }
                                    } elseif ($slide->kategori === 'jadwal') {
                                        $slideUrl = route('jadwal.publik');
                                    } elseif ($slide->kategori === 'fasilitas') {
                                        $slideUrl = '#fasilitas';
                                    } elseif ($slide->kategori === 'event') {
                                        if ($latestEvent) {
                                            $slideUrl = route('event.show', $latestEvent);
                                            $slideTitle = $latestEvent->judul;
                                            if ($latestEvent->deskripsi) {
                                                $slideDesc = \Illuminate\Support\Str::limit(strip_tags($latestEvent->deskripsi), 150);
                                            }
                                            if (! $slideBg && $latestEvent->posterUrl()) {
                                                $slideBg = $latestEvent->posterUrl();
                                            }
                                        } else {
                                            $slideUrl = route('event.index');
                                        }
                                    }

                                    $slideBg = $slideBg ?: $fallbackSlideImg;
                                @endphp

                                <article class="kenji-slide {{ $idx === 0 ? 'is-active' : '' }}"
                                         data-slide-kategori="{{ $slide->kategori }}"
                                         aria-hidden="{{ $idx === 0 ? 'false' : 'true' }}">
                                    <div class="kenji-slide-bg" style="background-image: url('{{ $slideBg }}')"></div>
                                    <div class="kenji-slide-overlay"></div>

                                    <div class="kenji-slide-body">
                                        <span class="kenji-slide-kicker">{{ $slide->subjudul ?: strtoupper($slide->kategori) }}</span>
                                        <h2 class="kenji-slide-title">{{ $slideTitle }}</h2>
                                        @if ($slideDesc)
                                            <p class="kenji-slide-desc">{{ $slideDesc }}</p>
                                        @endif

                                        {{-- Konten dinamis nyata per kategori --}}
                                        @if ($slide->kategori === 'galeri' && $galeri->isNotEmpty())
                                            <div class="kenji-slide-thumbs">
                                                @foreach ($galeri->take(4) as $g)
                                                    @if ($g->fotoUrl())
                                                        <img src="{{ $g->fotoUrl() }}" alt="{{ $g->judul }}" class="kenji-slide-thumb">
                                                    @endif
                                                @endforeach
                                            </div>
                                        @elseif ($slide->kategori === 'jadwal')
                                            <div class="kenji-slide-meta">
                                                <span class="kenji-slide-chip">Buka {{ sprintf('%02d:00', \App\Services\BookingService::jamBuka()) }}–{{ sprintf('%02d:00', \App\Services\BookingService::jamTutup()) }}</span>
                                                <span class="kenji-slide-chip ok">{{ $slotKosongCount }} Slot Tersedia</span>
                                                <span class="kenji-slide-chip booked">{{ $slotBookedCount }} Slot Booked</span>
                                            </div>
                                        @elseif ($slide->kategori === 'fasilitas' && count($fasilitasSlideList) > 0)
                                            <div class="kenji-slide-meta">
                                                @foreach (array_slice($fasilitasSlideList, 0, 4) as $fas)
                                                    <span class="kenji-slide-chip">{{ \Illuminate\Support\Str::limit($fas, 28) }}</span>
                                                @endforeach
                                            </div>
                                        @elseif ($slide->kategori === 'event')
                                            <div class="kenji-slide-meta">
                                                @if ($latestEvent)
                                                    <span class="kenji-slide-chip">{{ $latestEvent->tanggalPelaksanaanLabel() }}</span>
                                                    <span class="kenji-slide-chip ok">{{ $latestEvent->labelStatus() }}</span>
                                                    <span class="kenji-slide-chip">Sisa {{ $latestEvent->sisaKuota() }} tim</span>
                                                @else
                                                    <span class="kenji-slide-chip">Pantau jadwal turnamen terbaru Kenji Arena</span>
                                                @endif
                                            </div>
                                        @endif

                                        <a href="{{ $slideUrl }}" class="btn btn-sm btn-kenji px-3 py-2">
                                            {{ $slide->tombol_teks }}
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="kenji-slider-controls">
                            <div class="kenji-slider-dots" role="tablist" aria-label="Navigasi slide">
                                @foreach ($homeSlides as $idx => $slide)
                                    <button type="button"
                                            class="kenji-slider-dot {{ $idx === 0 ? 'is-active' : '' }}"
                                            aria-label="Slide {{ $idx + 1 }}: {{ ucfirst($slide->kategori) }}"
                                            aria-current="{{ $idx === 0 ? 'true' : 'false' }}"></button>
                                @endforeach
                            </div>
                            <div class="kenji-slider-arrows">
                                <button type="button" class="kenji-slider-btn kenji-slider-prev" aria-label="Slide sebelumnya">&#8249;</button>
                                <button type="button" class="kenji-slider-btn kenji-slider-next" aria-label="Slide berikutnya">&#8250;</button>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- ============ LAPANGAN ============ --}}
<section class="section" id="lapangan">
    <div class="container">
        <h2 class="section-title mb-4">Pilihan <span>Lapangan</span></h2>
        <div class="row g-4">
            @forelse ($lapangan as $l)
                <div class="col-md-6 col-lg-4">
                    <div class="card-kenji h-100 overflow-hidden">
                        <div class="lapangan-foto" style="{{ $l->fotoUrl() ? "background-image:url('".$l->fotoUrl()."')" : '' }}"></div>
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h3 class="h5 fw-bold mb-0">{{ $l->nama }}</h3>
                                <span class="badge bg-success-subtle text-success">{{ $l->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</span>
                            </div>
                            @if ($l->alamat)
                                <div class="small text-secondary mb-2">{{ $l->alamat }}</div>
                            @endif
                            <div class="mb-3">
                                @foreach ($l->daftarFasilitas() as $f)
                                    <span class="tag">{{ $f }}</span>
                                @endforeach
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold" style="color: var(--hijau)">{{ \App\Support\Fmt::rupiah($l->tarif_per_jam) }} <span class="small text-secondary">/ jam</span></span>
                                <a href="{{ auth()->check() ? route('jadwal', ['lapangan_id' => $l->id]).'#form-booking' : route('daftar') }}" class="btn btn-sm btn-kenji">Booking</a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-secondary">Belum ada lapangan.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- ============ SEGERA HADIR ============ --}}
@if ($segeraHadir->count())
<section class="section" id="segera-hadir">
    <div class="container">
        <h2 class="section-title mb-4">Segera <span>Hadir</span></h2>
        <div class="row g-4">
            @foreach ($segeraHadir as $l)
                <div class="col-md-6 col-lg-4">
                    <div class="card-kenji h-100 overflow-hidden" style="opacity:.9">
                        <div class="lapangan-foto" style="{{ $l->fotoUrl() ? "background-image:url('".$l->fotoUrl()."')" : '' }}"></div>
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h3 class="h5 fw-bold mb-0">{{ $l->nama }}</h3>
                                <span class="badge bg-warning text-dark">Segera Hadir</span>
                            </div>
                            @if ($l->alamat)
                                <div class="small text-secondary mb-2">{{ $l->alamat }}</div>
                            @endif
                            <div class="mb-3">
                                @foreach ($l->daftarFasilitas() as $f)
                                    <span class="tag">{{ $f }}</span>
                                @endforeach
                            </div>
                            <div class="fw-bold" style="color: var(--hijau)">{{ \App\Support\Fmt::rupiah($l->tarif_per_jam) }} <span class="small text-secondary">/ jam</span></div>
                            <div class="small text-secondary mt-2">Belum bisa dipesan. Pantau terus website ini.</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ PERATURAN LAPANGAN ============ --}}
@php
    $daftarPeraturan = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $site->get('peraturan', '')))));
@endphp
@if (count($daftarPeraturan) > 0)
<section class="section" id="peraturan">
    <div class="container">
        <h2 class="section-title mb-4">Peraturan <span>Lapangan</span></h2>
        <div class="row g-3">
            @foreach ($daftarPeraturan as $idx => $aturan)
                <div class="col-md-6">
                    <div class="card-kenji p-3 h-100 d-flex align-items-start gap-3">
                        <span class="badge rounded-pill text-dark fw-bold flex-shrink-0" style="background: var(--hijau); min-width: 28px;">{{ $idx + 1 }}</span>
                        <span>{{ $aturan }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ FASILITAS ============ --}}
<section class="section" id="fasilitas">
    <div class="container">
        <h2 class="section-title mb-4">Fasilitas <span>Kenji Arena</span></h2>
        <div class="row g-3">
            @foreach (array_filter(array_map('trim', explode("\n", (string) $site->get('fasilitas')))) as $item)
                <div class="col-sm-6 col-lg-4">
                    <div class="card-kenji p-3 d-flex align-items-center gap-3">
                        <span class="live-dot mb-0"></span>
                        <span class="fw-semibold">{{ $item }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ LOKASI ============ --}}
@php
    $waLokasiUrl = \App\Support\Fmt::whatsappUrl(
        $site->get('telepon'),
        'Halo Admin '.$site->get('nama_brand', 'Kenji Arena').', saya ingin bertanya mengenai booking lapangan.'
    );
@endphp
<section class="section" id="lokasi">
    <div class="container">
        <h2 class="section-title mb-4">Lokasi <span>&amp; Kontak</span></h2>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card-kenji p-4 h-100">
                    <div class="small text-secondary mb-1">Alamat</div>
                    <div class="fw-semibold mb-4">{{ $site->get('alamat') }}</div>
                    <div class="small text-secondary mb-1">Telepon / WhatsApp</div>
                    <div class="fw-semibold mb-4">
                        @if ($waLokasiUrl)
                            <a href="{{ $waLokasiUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-success">
                                {{ $site->get('telepon') }}
                            </a>
                        @else
                            {{ $site->get('telepon') }}
                        @endif
                    </div>
                    <div class="small text-secondary mb-1">Jam operasional</div>
                    <div class="fw-semibold">Setiap hari {{ sprintf('%02d:00', $site->get('jam_buka', 8)) }} – {{ sprintf('%02d:00', $site->get('jam_tutup', 24)) }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-kenji p-4 h-100 d-flex flex-column justify-content-center text-center">
                    <p class="text-secondary mb-3">Butuh bantuan atau informasi seputar jadwal lapangan? Hubungi admin langsung via WhatsApp.</p>
                    @if ($waLokasiUrl)
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="{{ $waLokasiUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success px-4 py-2 fw-semibold">
                                Hubungi Admin (WhatsApp)
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('skrip')
<script src="{{ asset('js/home-slider.js') }}?v={{ filemtime(public_path('js/home-slider.js')) }}"></script>
@endpush
