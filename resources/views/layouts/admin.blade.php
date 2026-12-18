<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') | Admin {{ $site->get('nama_brand', 'Kenji Arena') }}</title>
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
                <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <img src="{{ asset('img/logo.jpg') }}" alt="Logo" class="brand-logo" style="width:44px;height:44px">
                    <span>
                        <span class="d-block fw-bold text-white fs-6">{{ $site->get('nama_brand', 'Kenji Arena') }}</span>
                        <span class="d-block small text-secondary">Panel pengelolaan</span>
                    </span>
                </a>
                <button class="btn btn-sm btn-outline-warning d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminSidebarNav" aria-controls="adminSidebarNav" aria-expanded="false" aria-label="Buka menu">
                    Menu &#9776;
                </button>
            </div>

            <div class="collapse d-lg-block mt-3 mt-lg-0" id="adminSidebarNav">
            <nav class="nav flex-column gap-1">
                @php
                    $isSuperAdminNav = auth()->user()?->isSuperAdmin();
                    $menu = $isSuperAdminNav
                        ? [
                            ['admin.dashboard', 'Dashboard', 'Dashboard'],
                            ['admin.pemesanan.index', 'Kelola pemesanan & pembayaran', 'Pemesanan & Pembayaran'],
                            ['admin.rekapan.index', 'Laporan pendapatan', 'Laporan Pendapatan'],
                            ['admin.lapangan.index', 'Kelola lapangan', 'Lapangan'],
                            ['admin.jadwal.index', 'Jadwal & tutup lapangan', 'Jadwal'],
                            ['admin.peraturan.index', 'Kelola peraturan lapangan', 'Peraturan'],
                            ['admin.event.index', 'Kelola event & turnamen', 'Event'],
                            ['admin.galeri.index', 'Kelola galeri foto', 'Galeri'],
                            ['admin.slider.index', 'Kelola slider beranda', 'Slider Beranda'],
                            ['admin.users.index', 'Kelola akun pengguna', 'Kelola Pengguna'],
                            ['admin.security.index', 'Pusat keamanan & audit', 'Security Center'],
                            ['admin.pengaturan.index', 'Pengaturan website', 'Pengaturan'],
                        ]
                        : [
                            ['admin.dashboard', 'Dashboard', 'Dashboard'],
                            ['admin.pemesanan.index', 'Kelola pemesanan & pembayaran', 'Pemesanan & Pembayaran'],
                            ['admin.rekapan.index', 'Laporan pendapatan', 'Laporan Pendapatan'],
                        ];
                @endphp
                @php
                    $notifSummary = $adminNotifications ?? [
                        'counts' => ['total' => 0, 'booking' => 0, 'pembayaran' => 0, 'event' => 0, 'chat' => 0],
                        'items' => [],
                        'latest_key' => '',
                    ];
                    $notifCounts = $notifSummary['counts'];
                    $notifItems = $notifSummary['items'];
                    $lapanganAktifTotal = array_sum($notifSummary['lapangan_counts'] ?? []);
                    $pemesananBadgeCount = max(($notifCounts['booking'] ?? 0) + ($notifCounts['pembayaran'] ?? 0), $lapanganAktifTotal);
                    $badgeByRoute = [
                        'admin.pemesanan.index' => ['id' => 'nav-booking-badge', 'count' => $pemesananBadgeCount, 'class' => 'bg-danger text-white shadow-sm'],
                        'admin.event.index' => ['id' => 'nav-event-badge', 'count' => $notifCounts['event'] ?? 0, 'class' => 'bg-success'],
                    ];
                @endphp
                @foreach ($menu as [$rute, $label, $judulPendek])
                    @php
                        $isActive = $rute === 'admin.pemesanan.index'
                            ? request()->routeIs('admin.pemesanan.*', 'admin.pembayaran.*')
                            : (request()->routeIs($rute) || (request()->routeIs(str_replace('.index', '.*', $rute)) && $rute !== 'admin.dashboard'));
                    @endphp
                    <a class="nav-link d-flex align-items-center justify-content-between {{ $isActive ? 'active' : '' }}"
                       href="{{ route($rute) }}">
                        <span>{{ $judulPendek }}</span>
                        @if (isset($badgeByRoute[$rute]))
                            @php
                                $b = $badgeByRoute[$rute];
                            @endphp
                            <span id="{{ $b['id'] }}" class="badge rounded-pill {{ $b['class'] }} {{ $b['count'] > 0 ? '' : 'd-none' }}">{{ $b['count'] > 99 ? '99+' : $b['count'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="mt-4">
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
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-dark border d-none d-sm-inline-block" data-live-clock="short">{{ now()->format('d M Y') }} • {{ now()->format('H:i:s') }} WIB</span>
                    <div id="admin-notif-root"
                         class="dropdown"
                         data-endpoint="{{ route('admin.notifikasi.index') }}"
                         data-read-endpoint="{{ route('admin.notifikasi.read') }}"
                         data-initial-keys="{{ implode(',', array_column($notifItems, 'key')) }}">
                        <button id="admin-notif-btn"
                                type="button"
                                class="admin-notif-btn"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="outside"
                                aria-expanded="false"
                                aria-label="Notifikasi masuk">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                            </svg>
                            <span id="admin-notif-badge" class="admin-notif-badge {{ ($notifCounts['total'] ?? 0) > 0 ? '' : 'd-none' }}">
                                {{ ($notifCounts['total'] ?? 0) > 99 ? '99+' : ($notifCounts['total'] ?? 0) }}
                            </span>
                        </button>

                        <div class="dropdown-menu dropdown-menu-end admin-notif-dropdown">
                            <div class="admin-notif-head d-flex align-items-center justify-content-between gap-2">
                                <span class="fw-bold small">Notifikasi Masuk</span>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button"
                                            id="admin-notif-mark-read"
                                            class="btn btn-xs btn-outline-light py-0 px-2 {{ ($notifCounts['unread_confirmed'] ?? 0) > 0 ? '' : 'd-none' }}"
                                            style="font-size:.68rem;"
                                            title="Tandai booking terbayar sudah dibaca">
                                        Tandai dibaca
                                    </button>
                                    <span id="admin-notif-total-label" class="badge bg-warning text-dark">
                                        {{ ($notifCounts['total'] ?? 0) > 0 ? ($notifCounts['total'].' masuk') : 'Semua beres' }}
                                    </span>
                                </div>
                            </div>
                            <div class="admin-notif-chips">
                                <a href="{{ route('admin.pemesanan.index', ['status' => 'menunggu']) }}" id="notif-chip-booking" class="admin-notif-chip text-decoration-none">Booking: {{ $notifCounts['booking'] ?? 0 }}</a>
                                <a href="{{ route('admin.pemesanan.index', ['tab' => 'pembayaran', 'status_bayar' => 'menunggu']) }}" id="notif-chip-pembayaran" class="admin-notif-chip text-decoration-none">Bayar: {{ $notifCounts['pembayaran'] ?? 0 }}</a>
                                @if ($isSuperAdminNav)
                                    <a href="{{ route('admin.event.index') }}" id="notif-chip-event" class="admin-notif-chip text-decoration-none">Event: {{ $notifCounts['event'] ?? 0 }}</a>
                                    <a href="{{ route('admin.chat.index') }}" id="notif-chip-chat" class="admin-notif-chip text-decoration-none {{ ($notifCounts['chat'] ?? 0) > 0 ? '' : 'd-none' }}">Chat: {{ $notifCounts['chat'] ?? 0 }}</a>
                                @endif
                            </div>
                            <div id="admin-notif-list" class="admin-notif-list">
                                @forelse ($notifItems as $item)
                                    @php
                                        $iconMap = [
                                            'booking' => '&#128197;',
                                            'confirmed' => '&#9989;',
                                            'pembayaran' => '&#128179;',
                                            'event' => '&#127942;',
                                            'chat' => '&#128172;',
                                        ];
                                    @endphp
                                    <a href="{{ $item['url'] }}" class="admin-notif-item text-decoration-none">
                                        <span class="admin-notif-icon {{ $item['type'] }}">{!! $iconMap[$item['type']] ?? '&#128276;' !!}</span>
                                        <span class="min-w-0 flex-grow-1">
                                            <span class="d-flex align-items-center justify-content-between gap-2">
                                                <span class="fw-semibold text-dark small text-truncate">{{ $item['title'] }}</span>
                                                <span class="badge rounded-pill admin-notif-pill {{ $item['type'] }}">{{ $item['label'] }}</span>
                                            </span>
                                            <span class="d-block text-secondary small text-truncate">{{ $item['subtitle'] }}</span>
                                            <span class="d-block text-muted" style="font-size:.72rem">{{ $item['time_ago'] }}</span>
                                        </span>
                                    </a>
                                @empty
                                    <div class="text-center text-secondary small py-4 px-3">
                                        <div class="fw-semibold text-dark mb-1">Tidak ada notifikasi masuk</div>
                                        <div>Booking, pembayaran, dan event sudah ditangani.</div>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <span class="badge {{ auth()->user()?->badgeRoleClass() ?? 'bg-success' }}">
                        {{ auth()->user()?->labelRole() ?? 'ADMIN' }}
                        @if (auth()->user()?->isOperationalAdmin() && auth()->user()?->lapangan)
                            &bull; {{ auth()->user()->lapangan->nama }}
                        @endif
                    </span>
                </div>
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
<div id="admin-notif-toast-stack" class="admin-notif-toast-stack" aria-live="polite" aria-atomic="true"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/live-clock.js') }}?v={{ filemtime(public_path('js/live-clock.js')) }}"></script>
<script src="{{ asset('js/ui-motion.js') }}?v={{ filemtime(public_path('js/ui-motion.js')) }}"></script>
<script src="{{ asset('js/admin-notifications.js') }}?v={{ filemtime(public_path('js/admin-notifications.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.file-batal-input').forEach(function (input) {
        const btn = document.getElementById(input.dataset.clearBtn);
        if (!btn) return;
        input.addEventListener('change', function () {
            btn.classList.toggle('d-none', !input.files || input.files.length === 0);
        });
        btn.addEventListener('click', function () {
            input.value = '';
            btn.classList.add('d-none');
        });
    });
});
</script>
@include('partials._session-guard')
@stack('skrip')
</body>
</html>
