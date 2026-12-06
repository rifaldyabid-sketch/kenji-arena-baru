<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Booking Lapangan') | {{ $site->get('nama_brand', 'Kenji Arena') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="{{ asset('img/logo.jpg') }}" type="image/jpeg">
    <link href="{{ asset('css/kenji.css') }}?v={{ filemtime(public_path('css/kenji.css')) }}" rel="stylesheet">
</head>
<body class="admin-body">
<div class="container-fluid">
    <div class="row">
        {{-- Sidebar --}}
        <aside class="col-lg-2 admin-sidebar p-3">
            <a href="{{ auth()->check() ? route('user.dashboard') : route('jadwal') }}" class="d-flex align-items-center gap-2 text-decoration-none mb-4 px-2">
                <img src="{{ asset('img/logo.jpg') }}" alt="Logo" class="brand-logo" style="width:44px;height:44px">
                <span>
                    <span class="d-block fw-bold text-white fs-6">{{ $site->get('nama_brand', 'Kenji Arena') }}</span>
                    <span class="d-block small text-secondary">Panel booking</span>
                </span>
            </a>

            <nav class="nav flex-column gap-1">
                @auth
                    <a class="nav-link {{ request()->routeIs('user.dashboard') ? 'active' : '' }}" href="{{ route('user.dashboard') }}">Dashboard</a>
                @endauth
                <a class="nav-link {{ request()->routeIs('jadwal') ? 'active' : '' }}" href="{{ route('jadwal') }}">Lapangan</a>
                @auth
                    <a class="nav-link {{ request()->routeIs('user.event.*', 'event.show') ? 'active' : '' }}" href="{{ route('user.event.index') }}">Event</a>
                @else
                    <a class="nav-link {{ request()->routeIs('event.*') ? 'active' : '' }}" href="{{ route('event.index') }}">Event</a>
                @endauth
                @auth
                    <a class="nav-link {{ request()->routeIs('user.bookingan') ? 'active' : '' }}" href="{{ route('user.bookingan') }}">Bookingan</a>
                    @if (! auth()->user()->isAdmin())
                        <a class="nav-link d-flex align-items-center justify-content-between {{ request()->routeIs('user.chat*') ? 'active' : '' }}" href="{{ route('user.chat') }}">
                            <span>Chat Admin</span>
                            <span id="nav-chat-badge" class="badge rounded-pill bg-primary {{ ($unreadChatCount ?? 0) > 0 ? '' : 'd-none' }}">{{ $unreadChatCount ?? 0 }}</span>
                        </a>
                    @endif
                    <a class="nav-link {{ request()->routeIs('user.profil') ? 'active' : '' }}" href="{{ route('user.profil') }}">Profil</a>
                @endauth
                <a class="nav-link {{ request()->routeIs('status') ? 'active' : '' }}" href="{{ route('status') }}">Status &amp; Bayar</a>
            </nav>

            <div class="mt-4">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link w-100 text-start d-flex align-items-center gap-2 border-0 px-3 py-2">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="14 17 19 12 14 7"/>
                                <line x1="19" y1="12" x2="7" y2="12"/>
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                @else
                    <div class="px-2">
                        <div class="small text-secondary mb-2">Masuk untuk booking lebih cepat</div>
                        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light w-100">Login / Daftar</a>
                    </div>
                @endauth
            </div>
        </aside>

        {{-- Konten --}}
        <main class="col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h1 class="h3 fw-bold mb-0">@yield('judul')</h1>
                    <div class="text-secondary small">@yield('subjudul')</div>
                </div>
                @auth
                    <span class="badge bg-success">Halo, {{ auth()->user()->name }}</span>
                @else
                    <span class="badge bg-secondary">Pengunjung</span>
                @endauth
            </div>

            @if (session('sukses'))
                <div class="alert alert-success">{{ session('sukses') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $pesan) <div>{{ $pesan }}</div> @endforeach
                </div>
            @endif

            @yield('konten')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/ui-motion.js') }}?v={{ filemtime(public_path('js/ui-motion.js')) }}"></script>
@auth
    @if (! auth()->user()->isAdmin() && ! request()->routeIs('user.chat*'))
        <script>
        (function () {
            const badge = document.getElementById('nav-chat-badge');
            if (!badge) return;
            let loggingOut = false;
            async function syncUnread() {
                if (document.hidden || loggingOut) return;
                try {
                    const res = await fetch(@json(route('user.chat.unread')), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const count = Number(data.unread_count || 0);
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.classList.toggle('d-none', count <= 0);
                } catch (_) {}
            }
            const timer = setInterval(syncUnread, 12000);
            document.querySelectorAll('form[action="{{ route('logout') }}"]').forEach(function (f) {
                f.addEventListener('submit', function () {
                    loggingOut = true;
                    clearInterval(timer);
                });
            });
        })();
        </script>
    @endif
@endauth
@include('partials._session-guard')
@stack('skrip')
</body>
</html>
