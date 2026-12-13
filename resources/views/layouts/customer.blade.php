<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', $site->get('nama_brand', 'Kenji Arena')) | Futsal & Sport Center</title>
    <link rel="icon" href="{{ asset('img/logo.jpg') }}" type="image/jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/kenji.css') }}?v={{ filemtime(public_path('css/kenji.css')) }}" rel="stylesheet">
</head>
<body>
<div id="kenji-pt-bar" class="kenji-pt-bar" aria-hidden="true"></div>
<div id="kenji-page-transition" class="kenji-pt" aria-hidden="true">
    <div class="kenji-pt-layer kenji-pt-layer-dark"></div>
    <div class="kenji-pt-layer kenji-pt-layer-blue"></div>
    <div class="kenji-pt-layer kenji-pt-layer-gold"></div>
    <div class="kenji-pt-brand">
        <img src="{{ asset('img/logo.jpg') }}" alt="Logo {{ $site->get('nama_brand', 'Kenji Arena') }}" class="kenji-pt-logo">
        <span class="kenji-pt-title">{{ strtoupper($site->get('nama_brand', 'Kenji Arena')) }}</span>
    </div>
</div>
<script>
(function(){try{if(sessionStorage.getItem('kenji_pt_active')==='1'){var o=document.getElementById('kenji-page-transition');if(o)o.classList.add('is-covering');}}catch(e){}})();
</script>
<canvas id="kenji-3d-canvas" aria-hidden="true"></canvas>
@yield('bg3d')

<div class="promo-bar">
    <div class="container d-flex flex-wrap justify-content-end align-items-center gap-2">
        @php
            $waTopUrl = \App\Support\Fmt::whatsappUrl(
                $site->get('telepon'),
                'Halo Admin '.$site->get('nama_brand', 'Kenji Arena').', saya ingin bertanya mengenai booking lapangan.'
            );
        @endphp
        <span class="d-flex flex-wrap gap-3 align-items-center">
            <span>Buka Setiap Hari: {{ sprintf('%02d:00', $site->get('jam_buka', 8)) }} - {{ sprintf('%02d:00', $site->get('jam_tutup', 24)) }}</span>
            @if ($waTopUrl)
                <a href="{{ $waTopUrl }}" target="_blank" rel="noopener noreferrer" class="text-reset text-decoration-none fw-semibold">
                    WhatsApp: {{ $site->get('telepon') }}
                </a>
            @else
                <span>{{ $site->get('telepon') }}</span>
            @endif
        </span>
    </div>
</div>

<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('beranda') }}">
            <img src="{{ asset('img/logo.jpg') }}" alt="Logo {{ $site->get('nama_brand', 'Kenji Arena') }}" class="brand-logo">
            <span class="brand-text">
                <span class="brand-name">{{ strtoupper(explode(' ', $site->get('nama_brand', 'Kenji Arena'))[0]) }} <span>{{ strtoupper(explode(' ', $site->get('nama_brand', 'Kenji Arena'))[1] ?? '') }}</span></span>
                <small>FUTSAL &amp; SPORT CENTER</small>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('beranda') ? 'active' : '' }}" href="{{ route('beranda') }}">Beranda</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('jadwal.publik') ? 'active' : '' }}" href="{{ route('jadwal.publik') }}">Jadwal Lapangan</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('beranda') }}#fasilitas">Fasilitas</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('peraturan.*') ? 'active' : '' }}" href="{{ route('peraturan.index') }}">Peraturan</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('event.*') ? 'active' : '' }}" href="{{ route('event.index') }}">Event</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('galeri.*') ? 'active' : '' }}" href="{{ route('galeri.index') }}">Galeri</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('beranda') }}#lokasi">Lokasi</a></li>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @auth
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('user.dashboard') }}" class="badge-admin text-decoration-none">Halo, {{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-danger px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="14 17 19 12 14 7"/>
                                <line x1="19" y1="12" x2="7" y2="12"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-dashboard px-3 py-2">Login</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main>
    @if (session('sukses'))
        <div class="container mt-3"><div class="alert alert-success">{{ session('sukses') }}</div></div>
    @endif
    @if (session('error'))
        <div class="container mt-3"><div class="alert alert-danger">{{ session('error') }}</div></div>
    @endif

    @yield('konten')
</main>

<footer class="site-footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; {{ date('Y') }} {{ $site->get('nama_brand', 'Kenji Arena') }}. Futsal &amp; Sport Center.</span>
        <span>{{ $site->get('alamat') }}</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.min.js"></script>
<script src="{{ asset('js/kenji-3d-bg.js') }}?v={{ filemtime(public_path('js/kenji-3d-bg.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="{{ asset('js/page-transition.js') }}?v={{ filemtime(public_path('js/page-transition.js')) }}"></script>
<script src="{{ asset('js/gsap-reveal.js') }}?v={{ filemtime(public_path('js/gsap-reveal.js')) }}"></script>
<script src="{{ asset('js/live-clock.js') }}?v={{ filemtime(public_path('js/live-clock.js')) }}"></script>
<script src="{{ asset('js/ui-motion.js') }}?v={{ filemtime(public_path('js/ui-motion.js')) }}"></script>
@include('partials._session-guard')
@stack('skrip')
</body>
</html>
