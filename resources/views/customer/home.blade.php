@extends('layouts.customer')

@section('konten')

{{-- ============ HERO + LIVE STATUS ============ --}}
@php
    $heroBg = $backgroundUrl ?: asset('img/hero-futsal.jpg');
@endphp
<section class="hero hero-photo" style="background-image: url('{{ $heroBg }}')">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-badge">{{ strtoupper($site->get('tagline')) }}</span>
                <h1>
                    WUJUDKAN AKSI TERBAIKMU DI<br>
                    <span class="gradasi">KENJI ARENA SPORT</span>
                </h1>
                <p class="lead">{{ $site->get('deskripsi_hero') }}</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ auth()->check() ? route('jadwal') : route('daftar') }}" class="btn btn-kenji">Pesan Lapangan</a>
                </div>
            </div>

            <div class="col-lg-5">
                @if ($utama && $ringkasan)
                    <div class="card-kenji live-card">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="live-label"><span class="live-dot"></span>LIVE STATUS LAPANGAN HARI INI</div>
                                <div class="fw-bold mt-2">{{ $utama->nama }}</div>
                                <div class="small text-secondary">{{ $utama->fasilitas }}</div>
                            </div>
                            <div class="text-end small text-secondary">{{ \Carbon\Carbon::parse($hariIni)->translatedFormat('l, d F Y') }}</div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-secondary">Ketersediaan hari ini</span>
                            <span class="fw-bold" style="color: var(--hijau)">{{ $ringkasan['kosong'] }} / {{ $ringkasan['total'] }} slot kosong</span>
                        </div>
                        <div class="progress-kenji mb-4"><div style="width: {{ $ringkasan['persen'] }}%"></div></div>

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
                    <div class="card-kenji live-card">
                        <p class="mb-0 text-secondary">Belum ada lapangan aktif. Tambahkan lapangan di dashboard admin.</p>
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

{{-- ============ GALERI ============ --}}
@if (isset($galeri) && $galeri->isNotEmpty())
<section class="section" id="galeri">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
            <h2 class="section-title mb-0">Galeri <span>Kenji Arena</span></h2>
            <a href="{{ route('galeri.index') }}" class="btn btn-sm btn-outline-light">Lihat Semua Galeri</a>
        </div>
        <div class="row g-3">
            @foreach ($galeri as $item)
                <div class="col-sm-6 col-lg-4">
                    <a href="{{ route('galeri.index', ['kategori' => $item->kategori]) }}" class="card-kenji h-100 overflow-hidden d-flex flex-column text-decoration-none text-reset">
                        <div style="height: 200px; background: #0f172a; overflow: hidden;">
                            @if ($item->fotoUrl())
                                <img src="{{ $item->fotoUrl() }}" alt="{{ $item->judul }}" class="w-100 h-100" style="object-fit: cover;">
                            @endif
                        </div>
                        <div class="p-3">
                            <span class="badge mb-2 {{ $item->kategori === 'event' ? 'bg-warning text-dark' : ($item->kategori === 'pemain' ? 'bg-primary' : 'bg-success') }}">
                                {{ $item->labelKategori() }}
                            </span>
                            <div class="fw-bold">{{ $item->judul }}</div>
                            @if ($item->keterangan)
                                <div class="small text-secondary mt-1">{{ \Illuminate\Support\Str::limit($item->keterangan, 75) }}</div>
                            @endif
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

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
