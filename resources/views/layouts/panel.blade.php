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
            <div class="d-flex align-items-center justify-content-between mb-lg-4 px-2">
                <a href="{{ auth()->check() ? route('user.dashboard') : route('jadwal') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <img src="{{ asset('img/logo.jpg') }}" alt="Logo" class="brand-logo" style="width:44px;height:44px">
                    <span>
                        <span class="d-block fw-bold text-white fs-6">{{ $site->get('nama_brand', 'Kenji Arena') }}</span>
                        <span class="d-block small text-secondary">Panel booking</span>
                    </span>
                </a>
                <button class="btn btn-sm btn-outline-warning d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#panelSidebarNav" aria-controls="panelSidebarNav" aria-expanded="false" aria-label="Buka menu">
                    Menu &#9776;
                </button>
            </div>

            <div class="collapse d-lg-block mt-3 mt-lg-0" id="panelSidebarNav">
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
                @php
                    $custNotif = $customerNotifications ?? [
                        'unread_count' => 0,
                        'unread_booking' => 0,
                        'chat_unread' => 0,
                        'items' => [],
                    ];
                    $custItems = $custNotif['items'] ?? [];
                @endphp
                @php
                    $waAdminUrl = \App\Support\Fmt::whatsappUrl(
                        $site->get('telepon'),
                        'Halo Admin '.$site->get('nama_brand', 'Kenji Arena').', saya ingin bertanya mengenai booking lapangan.'
                    );
                @endphp
                @auth
                    <a class="nav-link d-flex align-items-center justify-content-between {{ request()->routeIs('user.bookingan') ? 'active' : '' }}" href="{{ route('user.bookingan') }}">
                        <span>Bookingan</span>
                        <span id="nav-user-booking-badge" class="badge rounded-pill bg-success {{ ($custNotif['unread_booking'] ?? 0) > 0 ? '' : 'd-none' }}">{{ ($custNotif['unread_booking'] ?? 0) > 99 ? '99+' : ($custNotif['unread_booking'] ?? 0) }}</span>
                    </a>
                    @if (! auth()->user()->isAdmin())
                        @if ($waAdminUrl)
                            <a class="nav-link d-flex align-items-center justify-content-between" href="{{ $waAdminUrl }}" target="_blank" rel="noopener noreferrer">
                                <span>Hubungi Admin</span>
                                <span class="badge rounded-pill bg-success">WA</span>
                            </a>
                        @else
                            <a class="nav-link d-flex align-items-center justify-content-between {{ request()->routeIs('user.chat*') ? 'active' : '' }}" href="{{ route('user.chat') }}">
                                <span>Hubungi Admin</span>
                                <span id="nav-chat-badge" class="badge rounded-pill bg-primary {{ ($unreadChatCount ?? 0) > 0 ? '' : 'd-none' }}">{{ $unreadChatCount ?? 0 }}</span>
                            </a>
                        @endif
                    @endif
                    <a class="nav-link {{ request()->routeIs('user.profil') ? 'active' : '' }}" href="{{ route('user.profil') }}">Profil</a>
                @else
                    @if ($waAdminUrl)
                        <a class="nav-link d-flex align-items-center justify-content-between" href="{{ $waAdminUrl }}" target="_blank" rel="noopener noreferrer">
                            <span>Hubungi Admin</span>
                            <span class="badge rounded-pill bg-success">WA</span>
                        </a>
                    @endif
                @endauth
                <a class="nav-link {{ request()->routeIs('status') ? 'active' : '' }}" href="{{ route('status') }}">Status &amp; Bayar</a>
            </nav>

            <div class="mt-4">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-danger w-100 d-flex align-items-center justify-content-center gap-2 fw-semibold px-3 py-2">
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
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-dark border d-none d-sm-inline-block" data-live-clock="short">{{ now()->format('d M Y') }} • {{ now()->format('H:i:s') }} WIB</span>
                        @if (auth()->user()->isPelanggan())
                            <div id="user-notif-root"
                                 class="dropdown"
                                 data-endpoint="{{ route('user.notifikasi.index') }}"
                                 data-read-endpoint="{{ route('user.notifikasi.read') }}"
                                 data-initial-keys="{{ implode(',', array_column($custItems, 'key')) }}">
                                <button id="user-notif-btn"
                                        type="button"
                                        class="admin-notif-btn"
                                        data-bs-toggle="dropdown"
                                        data-bs-auto-close="outside"
                                        aria-expanded="false"
                                        aria-label="Notifikasi booking">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                                    </svg>
                                    <span id="user-notif-badge" class="admin-notif-badge {{ ($custNotif['unread_count'] ?? 0) > 0 ? '' : 'd-none' }}">
                                        {{ ($custNotif['unread_count'] ?? 0) > 99 ? '99+' : ($custNotif['unread_count'] ?? 0) }}
                                    </span>
                                </button>

                                <div class="dropdown-menu dropdown-menu-end admin-notif-dropdown">
                                    <div class="admin-notif-head d-flex align-items-center justify-content-between gap-2">
                                        <span class="fw-bold small">Notifikasi Booking</span>
                                        <div class="d-flex align-items-center gap-2">
                                            <span id="user-notif-total-label" class="badge bg-warning text-dark">
                                                {{ ($custNotif['unread_count'] ?? 0) > 0 ? ($custNotif['unread_count'].' baru') : 'Terbaru' }}
                                            </span>
                                            <button type="button" id="user-notif-mark-read" class="btn btn-link btn-sm text-warning text-decoration-none p-0" style="font-size:.72rem;">Tandai dibaca</button>
                                        </div>
                                    </div>
                                    <div id="user-notif-list" class="admin-notif-list">
                                        @forelse ($custItems as $item)
                                            @php
                                                $iconMap = [
                                                    'confirmed' => '&#10004;',
                                                    'selesai' => '&#127942;',
                                                    'ditolak' => '&#10006;',
                                                ];
                                            @endphp
                                            <a href="{{ $item['url'] }}" class="admin-notif-item text-decoration-none" @if ($item['is_unread']) style="background:#f0fdf4;" @endif>
                                                <span class="admin-notif-icon {{ $item['type'] }}">{!! $iconMap[$item['type']] ?? '&#128276;' !!}</span>
                                                <span class="min-w-0 flex-grow-1">
                                                    <span class="d-flex align-items-center justify-content-between gap-2">
                                                        <span class="fw-semibold text-dark small text-truncate">{{ $item['title'] }}</span>
                                                        <span class="badge rounded-pill admin-notif-pill {{ $item['type'] }}">{{ $item['label'] }}</span>
                                                    </span>
                                                    <span class="d-block text-secondary small">{{ $item['subtitle'] }}</span>
                                                    <span class="d-block text-muted mt-1" style="font-size:.72rem">{{ $item['time_ago'] }}</span>
                                                </span>
                                            </a>
                                        @empty
                                            <div class="text-center text-secondary small py-4 px-3">
                                                <div class="fw-semibold text-dark mb-1">Belum ada notifikasi</div>
                                                <div>Notifikasi akan muncul saat admin mengonfirmasi booking Anda.</div>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endif
                        <span class="badge bg-success">Halo, {{ auth()->user()->name }}</span>
                    </div>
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
<div id="user-notif-toast-stack" class="admin-notif-toast-stack" aria-live="polite" aria-atomic="true"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/live-clock.js') }}?v={{ filemtime(public_path('js/live-clock.js')) }}"></script>
<script src="{{ asset('js/ui-motion.js') }}?v={{ filemtime(public_path('js/ui-motion.js')) }}"></script>
@auth
    @if (auth()->user()->isPelanggan())
        <script src="{{ asset('js/customer-notifications.js') }}?v={{ filemtime(public_path('js/customer-notifications.js')) }}"></script>
    @endif
@endauth
@include('partials._session-guard')
@stack('skrip')
</body>
</html>
