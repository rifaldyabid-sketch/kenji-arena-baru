@extends('layouts.admin')

@section('judul', 'Security Center')
@section('subjudul', 'Pusat pengawasan keamanan, hak akses, audit log, transaksi, sesi aktif, dan backup database terenkripsi.')

@section('konten')
<style>
    .sec-hero {
        background: linear-gradient(135deg, #0b1f3a 0%, #163a70 60%, #1d4ed8 100%);
        color: #fff;
        border-radius: 16px;
        padding: 1.4rem 1.6rem;
        box-shadow: 0 12px 28px rgba(11, 31, 58, .18);
    }
    .sec-nav {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem;
    }
    @media (max-width: 767.98px) {
        .sec-hero {
            padding: 1.1rem 1.15rem;
        }
        .sec-nav {
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: .35rem;
        }
        .sec-nav-link {
            white-space: nowrap;
            flex-shrink: 0;
            font-size: .8rem;
            padding: .42rem .78rem;
        }
    }
    .sec-nav-link {
        border-radius: 10px;
        padding: .48rem .9rem;
        font-size: .85rem;
        font-weight: 600;
        text-decoration: none;
        color: #1e3a8a;
        background: #ffffff;
        border: 1px solid #dbeafe;
        transition: all .15s ease;
    }
    .sec-nav-link:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #0b1f3a;
    }
    .sec-nav-link.active {
        background: #0b1f3a;
        color: #ffffff;
        border-color: #0b1f3a;
        box-shadow: 0 4px 12px rgba(11, 31, 58, .22);
    }
    .sec-stat-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-top: 3px solid #2563eb;
        border-radius: 14px;
        padding: 1rem 1.15rem;
        box-shadow: 0 4px 14px rgba(15, 23, 42, .05);
        height: 100%;
    }
    .sec-stat-card.danger { border-top-color: #dc2626; }
    .sec-stat-card.success { border-top-color: #16a34a; }
    .sec-stat-card.warning { border-top-color: #d97706; }
</style>

{{-- Banner Navy Security Center --}}
<div class="sec-hero mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="small text-uppercase fw-semibold opacity-75" style="letter-spacing:.08em;">Kenji Arena Security Operations</div>
            <h2 class="h4 fw-bold mb-1">Security Center &amp; Audit Control</h2>
            <div class="small opacity-75">
                Seluruh angka, log login, audit trail, dan status proteksi ditampilkan secara nyata dari database sistem.
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.security.index', ['tab' => 'settings']) }}" class="btn btn-sm btn-light fw-semibold text-primary">
                Pengaturan &amp; Backup
            </a>
            <form method="POST" action="{{ route('admin.security.backups.store') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning fw-semibold text-dark">Backup Sekarang</button>
            </form>
        </div>
    </div>
</div>

{{-- Navigasi 8 Menu Security Center (A - H) --}}
@php
    $tabs = [
        'overview' => 'A. Security Overview',
        'access' => 'B. User & Access Control',
        'login' => 'C. Login Security',
        'activity' => 'D. Activity Monitoring',
        'transaction' => 'E. Transaction Security',
        'sessions' => 'F. Device & Session',
        'notifications' => 'G. Security Notifications',
        'settings' => 'H. Settings & Backup',
    ];
@endphp
<div class="sec-nav mb-4">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.security.index', ['tab' => $key]) }}"
           class="sec-nav-link {{ $tab === $key ? 'active' : '' }}">
            {{ $label }}
            @if ($key === 'notifications' && $securityAlerts->count() > 0)
                <span class="badge rounded-pill bg-danger ms-1">{{ $securityAlerts->count() }}</span>
            @endif
        </a>
    @endforeach
</div>

{{-- ==================== A. SECURITY OVERVIEW ==================== --}}
@if ($tab === 'overview')
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="sec-stat-card">
                <div class="small text-secondary">Total Pengguna</div>
                <div class="fs-3 fw-bold text-primary">{{ $totalUsers }}</div>
                <div class="small text-secondary">Diblokir: <strong>{{ $blockedUsers }}</strong></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sec-stat-card success">
                <div class="small text-secondary">Login Berhasil (7 Hari)</div>
                <div class="fs-3 fw-bold text-success">{{ $loginSuccess7d }}</div>
                <div class="small text-secondary">Tercatat di <code>login_logs</code></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sec-stat-card warning">
                <div class="small text-secondary">Login Gagal (7 Hari)</div>
                <div class="fs-3 fw-bold text-warning">{{ $loginFailed7d }}</div>
                <div class="small text-secondary">Rate limit: {{ $securitySettings['sec_max_login_attempts'] }}x</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="sec-stat-card danger">
                <div class="small text-secondary">Aktivitas Mencurigakan (7 Hari)</div>
                <div class="fs-3 fw-bold text-danger">{{ $suspicious7d }}</div>
                <div class="small text-secondary">Otomatis dicatat ke Audit Log</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card h-100">
                <h3 class="h6 fw-bold mb-1">Grafik Aktivitas Keamanan (7 Hari Terakhir)</h3>
                <div class="small text-secondary mb-3">Perbandingan login berhasil, login gagal, dan total catatan audit log.</div>
                <div style="height: 260px;">
                    <canvas id="securityActivityChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="admin-card h-100">
                <h3 class="h6 fw-bold mb-3">Status Perlindungan Sistem</h3>
                <div class="d-flex flex-column gap-2">
                    @foreach ($protectionChecks as $chk)
                        <div class="d-flex justify-content-between align-items-start gap-2 p-2 rounded border bg-light">
                            <div>
                                <div class="fw-semibold small text-dark">{{ $chk['nama'] }}</div>
                                <div class="text-secondary" style="font-size:.76rem;">{{ $chk['info'] }}</div>
                            </div>
                            <span class="badge {{ $chk['aktif'] ? 'bg-success' : 'bg-warning text-dark' }} flex-shrink-0">
                                {{ $chk['aktif'] ? 'Aktif' : 'Perlu Cek' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif

{{-- ==================== B. USER & ACCESS CONTROL ==================== --}}
@if ($tab === 'access')
    <div class="admin-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h3 class="h5 fw-bold mb-0">User &amp; Access Control</h3>
                <div class="small text-secondary">Kelola role, hak akses (permission), 2FA/OTP, dan pemblokiran akun secara backend.</div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th>Status Akun</th>
                        <th>2FA / OTP</th>
                        <th>Login Terakhir</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $u->name }}</div>
                                <div class="small text-secondary">{{ $u->email }} {{ $u->phone ? '• '.$u->phone : '' }}</div>
                            </td>
                            <td>
                                <span class="badge {{ $u->isAdmin() ? 'bg-primary' : 'bg-secondary' }} text-uppercase">{{ $u->role }}</span>
                            </td>
                            <td>
                                <span class="badge {{ $u->isActive() ? 'bg-success' : 'bg-danger' }}">
                                    {{ $u->isActive() ? 'Aktif' : 'Diblokir' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $u->two_factor_enabled ? 'bg-info text-dark' : 'bg-light text-secondary border' }}">
                                    {{ $u->two_factor_enabled ? '2FA Aktif' : 'Opsional' }}
                                </span>
                            </td>
                            <td class="small text-secondary">
                                @if ($u->last_login_at)
                                    {{ $u->last_login_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB<br>
                                    <span>IP: {{ $u->last_login_ip ?: '-' }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAccess{{ $u->id }}">
                                    Hak Akses
                                </button>
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.security.users.toggle', $u) }}" class="d-inline" onsubmit="return confirm('Ubah status aktif/blokir akun {{ $u->name }}?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $u->isActive() ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                            {{ $u->isActive() ? 'Blokir' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>

                        {{-- Modal Atur Hak Akses & 2FA --}}
                        <div class="modal fade" id="modalAccess{{ $u->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('admin.security.users.access', $u) }}">
                                        @csrf @method('PUT')
                                        <div class="modal-header">
                                            <h4 class="modal-title h6 fw-bold">Atur Hak Akses — {{ $u->name }}</h4>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body d-flex flex-column gap-3">
                                            <div>
                                                <label class="form-label fw-semibold">Role</label>
                                                <select name="role" class="form-select">
                                                    <option value="pelanggan" @selected($u->role === 'pelanggan')>Pelanggan</option>
                                                    <option value="admin" @selected($u->role === 'admin')>Admin</option>
                                                </select>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" id="tfa_{{ $u->id }}" name="two_factor_enabled" value="1" @checked($u->two_factor_enabled)>
                                                <label class="form-check-label" for="tfa_{{ $u->id }}">Wajibkan 2FA / OTP Email saat Login</label>
                                            </div>
                                            <div>
                                                <label class="form-label fw-semibold">Permission Spesifik</label>
                                                @foreach (\App\Models\User::AVAILABLE_PERMISSIONS as $permKey => $permLabel)
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" id="perm_{{ $u->id }}_{{ $permKey }}" name="permissions[]" value="{{ $permKey }}" @checked(in_array($permKey, $u->permissions ?? [], true))>
                                                        <label class="form-check-label small" for="perm_{{ $u->id }}_{{ $permKey }}">{{ $permLabel }}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-sm btn-primary">Simpan Hak Akses</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ==================== C. LOGIN SECURITY ==================== --}}
@if ($tab === 'login')
    <div class="admin-card">
        <h3 class="h5 fw-bold mb-1">Riwayat Login &amp; Deteksi Aktivitas Tidak Biasa</h3>
        <div class="small text-secondary mb-3">Mencatat 50 aktivitas login terakhir beserta IP, perangkat, browser, dan penanda mencurigakan.</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Waktu (WIB)</th>
                        <th>Identitas / Akun</th>
                        <th>Status</th>
                        <th>Alamat IP</th>
                        <th>Perangkat &amp; Browser</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loginLogs as $log)
                        <tr class="{{ $log->is_suspicious ? 'table-warning' : '' }}">
                            <td class="text-nowrap">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $log->user?->name ?? $log->identitas }}</div>
                                <div class="text-secondary">{{ $log->identitas }}</div>
                            </td>
                            <td>
                                @php
                                    $cls = match ($log->status) {
                                        'berhasil' => 'bg-success',
                                        'otp_pending' => 'bg-info text-dark',
                                        default => 'bg-danger',
                                    };
                                @endphp
                                <span class="badge {{ $cls }} text-uppercase">{{ $log->status }}</span>
                                @if ($log->is_suspicious)
                                    <span class="badge bg-warning text-dark ms-1">Mencurigakan</span>
                                @endif
                            </td>
                            <td class="text-nowrap"><code>{{ $log->ip_address ?: '-' }}</code></td>
                            <td>{{ $log->browser }} &bull; {{ $log->device }}</td>
                            <td class="text-secondary">{{ $log->suspicious_reason ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada catatan login.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ==================== D. ACTIVITY MONITORING (AUDIT LOG) ==================== --}}
@if ($tab === 'activity')
    <div class="admin-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h3 class="h5 fw-bold mb-0">Activity Monitoring (Audit Log)</h3>
                <div class="small text-secondary">Rekam jejak permanen aktivitas Admin &amp; Pelanggan (perubahan lapangan, harga, jadwal, transaksi, keamanan).</div>
            </div>
            <div class="d-flex gap-1">
                <a href="{{ route('admin.security.index', ['tab' => 'activity']) }}" class="btn btn-sm {{ ! $auditFilterRole ? 'btn-primary' : 'btn-outline-secondary' }}">Semua</a>
                <a href="{{ route('admin.security.index', ['tab' => 'activity', 'audit_role' => 'admin']) }}" class="btn btn-sm {{ $auditFilterRole === 'admin' ? 'btn-primary' : 'btn-outline-secondary' }}">Admin</a>
                <a href="{{ route('admin.security.index', ['tab' => 'activity', 'audit_role' => 'pelanggan']) }}" class="btn btn-sm {{ $auditFilterRole === 'pelanggan' ? 'btn-primary' : 'btn-outline-secondary' }}">Pelanggan</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Waktu (WIB)</th>
                        <th>Pelaku</th>
                        <th>Jenis Aktivitas</th>
                        <th>Deskripsi</th>
                        <th>IP &amp; Perangkat</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auditLogs as $a)
                        <tr>
                            <td class="text-nowrap">{{ $a->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $a->user_name }}</div>
                                <span class="badge bg-light text-dark border text-uppercase">{{ $a->user_role }}</span>
                            </td>
                            <td><code>{{ $a->activity_type }}</code></td>
                            <td>{{ $a->description }}</td>
                            <td class="text-secondary">
                                <code>{{ $a->ip_address ?: '-' }}</code><br>
                                {{ $a->device_info ?: '-' }}
                            </td>
                            <td>
                                <span class="badge {{ $a->is_alert ? 'bg-danger' : 'bg-success' }} text-uppercase">{{ $a->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada catatan audit log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ==================== E. TRANSACTION SECURITY ==================== --}}
@if ($tab === 'transaction')
    <div class="admin-card mb-4">
        <h3 class="h5 fw-bold mb-1">Riwayat Perubahan Status Pembayaran</h3>
        <div class="small text-secondary mb-3">Audit trail seluruh perubahan status DP, Lunas, Verifikasi, dan Pembatalan transaksi.</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Waktu (WIB)</th>
                        <th>Booking</th>
                        <th>Perubahan Status</th>
                        <th>Jenis &amp; Nominal</th>
                        <th>Pengubah</th>
                        <th>Catatan &amp; IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($txLogs as $tl)
                        <tr>
                            <td class="text-nowrap">{{ $tl->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }}</td>
                            <td class="fw-semibold text-primary">
                                {{ $tl->booking?->kode ?? '-' }}
                                <div class="text-secondary fw-normal">{{ $tl->booking?->nama_pelanggan ?? '' }}</div>
                            </td>
                            <td class="text-nowrap">
                                <span class="badge bg-light text-dark border">{{ \App\Models\PembayaranStatusLog::labelStatus($tl->status_lama) }}</span>
                                &rarr;
                                <span class="badge {{ $tl->status_baru === 'diverifikasi' ? 'bg-success' : ($tl->status_baru === 'ditolak' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                    {{ \App\Models\PembayaranStatusLog::labelStatus($tl->status_baru) }}
                                </span>
                            </td>
                            <td class="text-nowrap">
                                <span class="text-uppercase fw-semibold">{{ $tl->jenis ?: '-' }}</span>
                                <div>{{ $tl->jumlah ? \App\Support\Fmt::rupiah($tl->jumlah) : '-' }}</div>
                            </td>
                            <td>{{ $tl->pengubah?->name ?? ucfirst($tl->peran_pengubah) }}</td>
                            <td class="text-secondary">
                                {{ $tl->catatan ?: '-' }}
                                @if ($tl->ip_address)
                                    <div><code>{{ $tl->ip_address }}</code></div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada riwayat perubahan status pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card">
        <h3 class="h6 fw-bold mb-2">Transaksi Ditolak / Dibatalkan Terbaru</h3>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead><tr><th>Kode</th><th>Pelanggan</th><th>Lapangan</th><th>Total</th><th>Alasan</th></tr></thead>
                <tbody>
                    @forelse ($cancelledBookings as $cb)
                        <tr>
                            <td class="fw-semibold text-danger">{{ $cb->kode }}</td>
                            <td>{{ $cb->nama_pelanggan }}</td>
                            <td>{{ $cb->lapangan?->nama ?? '-' }}</td>
                            <td>{{ \App\Support\Fmt::rupiah($cb->total) }}</td>
                            <td class="text-secondary">{{ $cb->catatan_admin ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">Tidak ada booking ditolak/dibatalkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ==================== F. DEVICE & SESSION ==================== --}}
@if ($tab === 'sessions')
    <div class="admin-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h3 class="h5 fw-bold mb-0">Device &amp; Active Sessions</h3>
                <div class="small text-secondary">Kelola sesi login aktif lintas perangkat dan akhiri sesi mencurigakan seketika.</div>
            </div>
            <form method="POST" action="{{ route('admin.security.sessions.logout-all') }}" onsubmit="return confirm('Keluarkan seluruh perangkat lain sekarang?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-danger">Logout Seluruh Perangkat Lain</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Perangkat &amp; Browser</th>
                        <th>Alamat IP</th>
                        <th>Aktivitas Terakhir (WIB)</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activeSessions as $s)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $s['user_name'] }}</div>
                                <span class="badge bg-light text-dark border text-uppercase">{{ $s['user_role'] }}</span>
                                @if ($s['is_current'])
                                    <span class="badge bg-success ms-1">Perangkat Ini</span>
                                @endif
                            </td>
                            <td>{{ $s['browser'] }} &bull; {{ $s['device'] }}</td>
                            <td><code>{{ $s['ip_address'] }}</code></td>
                            <td>{{ $s['last_activity']->format('d M Y H:i:s') }}</td>
                            <td class="text-end">
                                @if (! $s['is_current'])
                                    <form method="POST" action="{{ route('admin.security.sessions.destroy', $s['id']) }}" onsubmit="return confirm('Akhiri sesi perangkat ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Akhiri Sesi</button>
                                    </form>
                                @else
                                    <span class="text-secondary">Aktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Tidak ada sesi database aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- ==================== G. SECURITY NOTIFICATIONS ==================== --}}
@if ($tab === 'notifications')
    <div class="admin-card">
        <h3 class="h5 fw-bold mb-1">Security Notifications &amp; Alerts</h3>
        <div class="small text-secondary mb-3">Peringatan login mencurigakan, perubahan harga/lapangan, pemblokiran akun, pembatalan transaksi, dan pemulihan database.</div>
        @forelse ($securityAlerts as $al)
            <div class="d-flex justify-content-between align-items-start gap-3 p-3 mb-2 rounded-3 border border-danger-subtle bg-light">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-danger text-uppercase">{{ $al->activity_type }}</span>
                        <span class="fw-semibold small">{{ $al->user_name }}</span>
                        <span class="small text-secondary">&bull; {{ $al->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</span>
                    </div>
                    <div class="small text-dark">{{ $al->description }}</div>
                    <div class="text-secondary mt-1" style="font-size:.75rem;">IP: <code>{{ $al->ip_address ?: '-' }}</code> &bull; {{ $al->device_info ?: '-' }}</div>
                </div>
            </div>
        @empty
            <div class="text-center text-secondary py-5">
                Belum ada peringatan keamanan yang tercatat.
            </div>
        @endforelse
    </div>
@endif

{{-- ==================== H. SECURITY SETTINGS & DATABASE BACKUP ==================== --}}
@if ($tab === 'settings')
    <div class="row g-4">
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.security.settings.update') }}" class="admin-card">
                @csrf @method('PUT')
                <h3 class="h5 fw-bold mb-3">Pengaturan Keamanan</h3>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="sec_2fa_mode">Mode Two-Factor Authentication (2FA / OTP)</label>
                    <select id="sec_2fa_mode" name="sec_2fa_mode" class="form-select">
                        <option value="off" @selected($securitySettings['sec_2fa_mode'] === 'off')>Nonaktif</option>
                        <option value="optional" @selected($securitySettings['sec_2fa_mode'] === 'optional')>Opsional (per akun di User &amp; Access Control)</option>
                        <option value="admin_only" @selected($securitySettings['sec_2fa_mode'] === 'admin_only')>Wajib untuk semua Admin</option>
                        <option value="all" @selected($securitySettings['sec_2fa_mode'] === 'all')>Wajib untuk semua Pengguna</option>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="sec_max_login_attempts">Maks Login Gagal</label>
                        <input type="number" id="sec_max_login_attempts" name="sec_max_login_attempts" class="form-control" min="3" max="20" value="{{ $securitySettings['sec_max_login_attempts'] }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="sec_lockout_minutes">Kunci Login (Menit)</label>
                        <input type="number" id="sec_lockout_minutes" name="sec_lockout_minutes" class="form-control" min="1" max="120" value="{{ $securitySettings['sec_lockout_minutes'] }}" required>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="sec_session_timeout_minutes">Timeout Sesi (Menit)</label>
                        <input type="number" id="sec_session_timeout_minutes" name="sec_session_timeout_minutes" class="form-control" min="5" max="240" value="{{ $securitySettings['sec_session_timeout_minutes'] }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="sec_password_min_length">Min. Panjang Password</label>
                        <input type="number" id="sec_password_min_length" name="sec_password_min_length" class="form-control" min="8" max="32" value="{{ $securitySettings['sec_password_min_length'] }}" required>
                    </div>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="sec_password_require_mixed" name="sec_password_require_mixed" value="1" @checked($securitySettings['sec_password_require_mixed'] === '1')>
                    <label class="form-check-label small" for="sec_password_require_mixed">Wajib kombinasi huruf besar, kecil, &amp; angka</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="sec_notify_suspicious_login" name="sec_notify_suspicious_login" value="1" @checked($securitySettings['sec_notify_suspicious_login'] === '1')>
                    <label class="form-check-label small" for="sec_notify_suspicious_login">Catat alert saat login mencurigakan</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="sec_notify_admin_activity" name="sec_notify_admin_activity" value="1" @checked($securitySettings['sec_notify_admin_activity'] === '1')>
                    <label class="form-check-label small" for="sec_notify_admin_activity">Catat alert saat perubahan data penting Admin</label>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="sec_backup_schedule">Jadwal Backup Database Otomatis</label>
                    <select id="sec_backup_schedule" name="sec_backup_schedule" class="form-select">
                        <option value="daily" @selected($securitySettings['sec_backup_schedule'] === 'daily')>Harian (02:00 WIB)</option>
                        <option value="weekly" @selected($securitySettings['sec_backup_schedule'] === 'weekly')>Mingguan (Setiap Minggu 02:00 WIB)</option>
                        <option value="off" @selected($securitySettings['sec_backup_schedule'] === 'off')>Nonaktif (Manual saja)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100">Simpan Pengaturan Keamanan</button>
            </form>
        </div>

        <div class="col-lg-7">
            <div class="admin-card">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h3 class="h5 fw-bold mb-0">Backup &amp; Restore Database Terenkripsi</h3>
                        <div class="small text-secondary">Disimpan privat di <code>storage/app/private/backups</code> dengan enkripsi AES-256 + SHA-256 (tidak bisa diakses publik).</div>
                    </div>
                    <form method="POST" action="{{ route('admin.security.backups.store') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-success">+ Buat Backup Sekarang</button>
                    </form>
                </div>

                @if ($lastBackup)
                    <div class="alert alert-info py-2 small mb-3">
                        <strong>Backup terakhir:</strong> {{ $lastBackup->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                        ({{ $lastBackup->humanSize() }} &bull; {{ strtoupper($lastBackup->trigger_type) }})
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>File Backup</th>
                                <th>Ukuran &amp; Enkripsi</th>
                                <th>Waktu (WIB)</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($backups as $bk)
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-truncate" style="max-width:210px;" title="{{ $bk->filename }}">{{ $bk->filename }}</div>
                                        <div class="text-secondary">{{ $bk->notes }}</div>
                                    </td>
                                    <td>
                                        <div>{{ $bk->humanSize() }}</div>
                                        <span class="badge bg-primary">AES-256</span>
                                        <span class="badge bg-light text-dark border text-uppercase">{{ $bk->trigger_type }}</span>
                                    </td>
                                    <td class="text-nowrap">{{ $bk->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                                    <td class="text-end text-nowrap">
                                        <form method="POST" action="{{ route('admin.security.backups.verify', $bk) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Uji</button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-warning text-dark" data-bs-toggle="modal" data-bs-target="#modalRestore{{ $bk->id }}">
                                            Restore
                                        </button>
                                        <form method="POST" action="{{ route('admin.security.backups.destroy', $bk) }}" class="d-inline" onsubmit="return confirm('Hapus file backup ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>

                                {{-- Modal Konfirmasi Restore Database --}}
                                <div class="modal fade" id="modalRestore{{ $bk->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <form method="POST" action="{{ route('admin.security.backups.restore', $bk) }}">
                                                @csrf
                                                <div class="modal-header">
                                                    <h4 class="modal-title h6 fw-bold text-danger">Konfirmasi Pemulihan Database</h4>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="small">Data saat ini akan dipulihkan dari <strong>{{ $bk->filename }}</strong>. Masukkan password admin Anda untuk melanjutkan:</p>
                                                    <input type="password" name="password_admin" class="form-control" placeholder="Password Admin" required>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-danger">Pulihkan Sekarang</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada backup. Klik <strong>Buat Backup Sekarang</strong>.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection

@if ($tab === 'overview')
@push('skrip')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('securityActivityChart');
    if (!canvas || typeof Chart === 'undefined') return;
    new Chart(canvas, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [
                {
                    label: 'Login Berhasil',
                    data: @json($chartSuccess),
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22,163,74,.12)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Login Gagal / Diblokir',
                    data: @json($chartFailed),
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220,38,38,.10)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Aktivitas Audit Log',
                    data: @json($chartAudit),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37,99,235,.08)',
                    tension: 0.3,
                    fill: false
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>
@endpush
@endif
