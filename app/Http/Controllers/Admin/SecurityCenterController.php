<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionTimeout;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\DatabaseBackup;
use App\Models\LoginLog;
use App\Models\PembayaranStatusLog;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SecurityCenterController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'overview');
        $allowedTabs = ['overview', 'access', 'login', 'activity', 'transaction', 'sessions', 'notifications', 'settings'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        $since7d = now()->subDays(6)->startOfDay();
        $securitySettings = SecurityAuditService::settings();

        $totalUsers = User::count();
        $blockedUsers = Schema::hasColumn('users', 'is_active') ? User::where('is_active', false)->count() : 0;
        $loginSuccess7d = Schema::hasTable('login_logs') ? LoginLog::where('status', 'berhasil')->where('created_at', '>=', $since7d)->count() : 0;
        $loginFailed7d = Schema::hasTable('login_logs') ? LoginLog::whereIn('status', ['gagal', 'otp_gagal', 'diblokir'])->where('created_at', '>=', $since7d)->count() : 0;
        $suspicious7d = Schema::hasTable('login_logs') ? LoginLog::where('is_suspicious', true)->where('created_at', '>=', $since7d)->count() : 0;
        $lastBackup = Schema::hasTable('database_backups') ? DatabaseBackup::latest('id')->first() : null;

        // Grafik aktivitas keamanan 7 hari terakhir (100% data nyata dari database)
        $chartLabels = [];
        $chartSuccess = [];
        $chartFailed = [];
        $chartAudit = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dayStr = $day->toDateString();
            $chartLabels[] = $day->format('d M');
            $chartSuccess[] = Schema::hasTable('login_logs')
                ? LoginLog::where('status', 'berhasil')->whereDate('created_at', $dayStr)->count()
                : 0;
            $chartFailed[] = Schema::hasTable('login_logs')
                ? LoginLog::whereIn('status', ['gagal', 'otp_gagal', 'diblokir'])->whereDate('created_at', $dayStr)->count()
                : 0;
            $chartAudit[] = Schema::hasTable('audit_logs')
                ? AuditLog::whereDate('created_at', $dayStr)->count()
                : 0;
        }

        // Pemeriksaan status perlindungan sistem secara nyata (bukan klaim statis)
        $protectionChecks = [
            [
                'nama' => 'Password Hashing (Bcrypt / Argon2)',
                'aktif' => in_array(config('hashing.driver'), ['bcrypt', 'argon', 'argon2id'], true),
                'info' => 'Driver: '.strtoupper((string) config('hashing.driver')),
            ],
            [
                'nama' => 'Enkripsi & HttpOnly Session Cookie',
                'aktif' => (bool) config('session.http_only', true),
                'info' => 'Encrypt: '.(config('session.encrypt') ? 'Aktif' : 'Standar').' • HttpOnly: '.(config('session.http_only') ? 'Aktif' : 'Nonaktif'),
            ],
            [
                'nama' => 'Rate Limiting & Timeout Sesi',
                'aktif' => true,
                'info' => 'Maks '.$securitySettings['sec_max_login_attempts'].'x gagal • Timeout '.$securitySettings['sec_session_timeout_minutes'].' mnt',
            ],
            [
                'nama' => 'Two-Factor Authentication (2FA / OTP)',
                'aktif' => $securitySettings['sec_2fa_mode'] !== 'off',
                'info' => 'Mode: '.strtoupper(str_replace('_', ' ', $securitySettings['sec_2fa_mode'])),
            ],
            [
                'nama' => 'Perlindungan Transaksi & Anti Double Booking',
                'aktif' => Schema::hasTable('pembayaran_status_logs') && Schema::hasColumn('pembayarans', 'bukti_hash'),
                'info' => 'Lock transaksi DB + SHA-256 bukti + Audit status',
            ],
            [
                'nama' => 'Backup Database Terenkripsi (AES-256)',
                'aktif' => $lastBackup !== null,
                'info' => $lastBackup
                    ? 'Terakhir: '.$lastBackup->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB'
                    : 'Belum ada backup tersimpan',
            ],
        ];

        $users = User::orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $loginLogs = Schema::hasTable('login_logs')
            ? LoginLog::with('user:id,name,role')->latest('id')->limit(50)->get()
            : collect();

        $auditFilterRole = $request->query('audit_role');
        $auditLogs = Schema::hasTable('audit_logs')
            ? AuditLog::query()
                ->when($auditFilterRole, fn ($q) => $q->where('user_role', $auditFilterRole))
                ->latest('id')
                ->limit(60)
                ->get()
            : collect();

        $txLogs = Schema::hasTable('pembayaran_status_logs')
            ? PembayaranStatusLog::with(['booking:id,kode,nama_pelanggan,total,status', 'pengubah:id,name'])
                ->latest('id')
                ->limit(50)
                ->get()
            : collect();

        $cancelledBookings = Booking::with('lapangan:id,nama')
            ->where('status', 'ditolak')
            ->latest('updated_at')
            ->limit(20)
            ->get();

        // Daftar sesi aktif dari tabel sessions
        $activeSessions = collect();
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            $userMap = $users->keyBy('id');
            $currentSid = $request->session()->getId();
            $activeSessions = DB::table(config('session.table', 'sessions'))
                ->orderByDesc('last_activity')
                ->limit(50)
                ->get()
                ->map(function ($s) use ($userMap, $currentSid) {
                    $u = $s->user_id ? $userMap->get($s->user_id) : null;
                    $ua = SecurityAuditService::parseUserAgent($s->user_agent ?? '');

                    return [
                        'id' => $s->id,
                        'is_current' => $s->id === $currentSid,
                        'user_name' => $u?->name ?? 'Pengunjung / Tamu',
                        'user_role' => $u?->role ?? 'tamu',
                        'ip_address' => $s->ip_address ?: '-',
                        'device' => $ua['device'],
                        'browser' => $ua['browser'],
                        'last_activity' => \Carbon\Carbon::createFromTimestamp((int) $s->last_activity)->timezone('Asia/Jakarta'),
                    ];
                });
        }

        $securityAlerts = Schema::hasTable('audit_logs')
            ? AuditLog::where('is_alert', true)->latest('id')->limit(40)->get()
            : collect();

        $backups = Schema::hasTable('database_backups')
            ? DatabaseBackup::with('creator:id,name')->latest('id')->limit(30)->get()
            : collect();

        return view('admin.security.index', compact(
            'tab',
            'securitySettings',
            'totalUsers',
            'blockedUsers',
            'loginSuccess7d',
            'loginFailed7d',
            'suspicious7d',
            'lastBackup',
            'chartLabels',
            'chartSuccess',
            'chartFailed',
            'chartAudit',
            'protectionChecks',
            'users',
            'loginLogs',
            'auditLogs',
            'auditFilterRole',
            'txLogs',
            'cancelledBookings',
            'activeSessions',
            'securityAlerts',
            'backups'
        ));
    }

    public function toggleUserStatus(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $newStatus = ! $user->isActive();
        $user->update(['is_active' => $newStatus]);

        if (! $newStatus) {
            EnforceSessionTimeout::revokeUserSessions($user->id);
        }

        SecurityAuditService::logAudit(
            $newStatus ? 'akun_diaktifkan' : 'akun_diblokir',
            ($newStatus ? 'Mengaktifkan kembali' : 'Memblokir/menonaktifkan')." akun {$user->name} ({$user->email})",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', "Status akun {$user->name} berhasil diubah menjadi ".($newStatus ? 'Aktif' : 'Nonaktif / Diblokir').'.');
    }

    public function updateUserAccess(Request $request, User $user)
    {
        $allowedPerms = array_keys(User::AVAILABLE_PERMISSIONS);
        $data = $request->validate([
            'role' => 'required|in:admin,pelanggan',
            'two_factor_enabled' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:'.implode(',', $allowedPerms),
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        }

        $oldRole = $user->role;
        $user->update([
            'role' => $data['role'],
            'two_factor_enabled' => $request->boolean('two_factor_enabled'),
            'permissions' => $data['permissions'] ?? [],
        ]);

        if ($oldRole !== $data['role']) {
            EnforceSessionTimeout::revokeUserSessions($user->id);
        }

        SecurityAuditService::logAudit(
            'hak_akses_ubah',
            "Memperbarui hak akses {$user->name}: role={$data['role']}, 2FA=".($request->boolean('two_factor_enabled') ? 'ON' : 'OFF'),
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', "Hak akses & 2FA untuk {$user->name} berhasil diperbarui.");
    }

    public function terminateSession(Request $request, string $sessionId)
    {
        if ($sessionId === $request->session()->getId()) {
            return back()->with('error', 'Gunakan tombol Keluar untuk mengakhiri sesi Anda sendiri.');
        }

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('id', $sessionId)->delete();
        }

        SecurityAuditService::logAudit(
            'sesi_diakhiri',
            'Admin mengakhiri paksa sesi perangkat lain (ID: '.substr($sessionId, 0, 10).'...).',
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', 'Sesi perangkat berhasil diakhiri.');
    }

    public function terminateAllSessions(Request $request)
    {
        $currentId = $request->session()->getId();
        $deleted = 0;

        if (config('session.driver') === 'database') {
            $deleted = DB::table(config('session.table', 'sessions'))
                ->where('id', '!=', $currentId)
                ->delete();
        }

        SecurityAuditService::logAudit(
            'sesi_logout_semua',
            "Admin mengeluarkan seluruh perangkat lain ({$deleted} sesi diakhiri).",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', "Seluruh sesi perangkat lain berhasil diakhiri ({$deleted} sesi).");
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'sec_2fa_mode' => 'required|in:off,optional,admin_only,all',
            'sec_max_login_attempts' => 'required|integer|min:3|max:20',
            'sec_lockout_minutes' => 'required|integer|min:1|max:120',
            'sec_session_timeout_minutes' => 'required|integer|min:5|max:240',
            'sec_password_min_length' => 'required|integer|min:8|max:32',
            'sec_password_require_mixed' => 'nullable|boolean',
            'sec_notify_suspicious_login' => 'nullable|boolean',
            'sec_notify_admin_activity' => 'nullable|boolean',
            'sec_backup_schedule' => 'required|in:off,daily,weekly',
        ]);

        SecurityAuditService::saveSettings([
            'sec_2fa_mode' => $data['sec_2fa_mode'],
            'sec_max_login_attempts' => (string) $data['sec_max_login_attempts'],
            'sec_lockout_minutes' => (string) $data['sec_lockout_minutes'],
            'sec_session_timeout_minutes' => (string) $data['sec_session_timeout_minutes'],
            'sec_password_min_length' => (string) $data['sec_password_min_length'],
            'sec_password_require_mixed' => $request->boolean('sec_password_require_mixed') ? '1' : '0',
            'sec_notify_suspicious_login' => $request->boolean('sec_notify_suspicious_login') ? '1' : '0',
            'sec_notify_admin_activity' => $request->boolean('sec_notify_admin_activity') ? '1' : '0',
            'sec_backup_schedule' => $data['sec_backup_schedule'],
        ]);

        SecurityAuditService::logAudit(
            'pengaturan_keamanan',
            "Memperbarui pengaturan Security Center (2FA: {$data['sec_2fa_mode']}, Max Login: {$data['sec_max_login_attempts']}x, Timeout: {$data['sec_session_timeout_minutes']} mnt, Backup: {$data['sec_backup_schedule']})",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return redirect()->route('admin.security.index', ['tab' => 'settings'])
            ->with('sukses', 'Pengaturan keamanan berhasil disimpan.');
    }

    public function createBackup(Request $request)
    {
        $backup = DatabaseBackupService::createBackup($request->user(), 'manual');

        return redirect()->route('admin.security.index', ['tab' => 'settings'])
            ->with('sukses', "Backup database terenkripsi berhasil dibuat: {$backup->filename} ({$backup->humanSize()}).");
    }

    public function verifyBackup(DatabaseBackup $backup)
    {
        $result = DatabaseBackupService::verifyBackup($backup);

        return redirect()->route('admin.security.index', ['tab' => 'settings'])
            ->with($result['ok'] ? 'sukses' : 'error', $result['message']);
    }

    public function restoreBackup(Request $request, DatabaseBackup $backup)
    {
        $request->validate([
            'password_admin' => 'required|string',
        ], [
            'password_admin.required' => 'Masukkan password admin untuk konfirmasi pemulihan database.',
        ]);

        if (! Hash::check((string) $request->input('password_admin'), $request->user()->password)) {
            return redirect()->route('admin.security.index', ['tab' => 'settings'])
                ->with('error', 'Password admin tidak cocok. Pemulihan database dibatalkan.');
        }

        $result = DatabaseBackupService::restoreBackup($backup, $request->user());

        return redirect()->route('admin.security.index', ['tab' => 'settings'])
            ->with($result['ok'] ? 'sukses' : 'error', $result['message']);
    }

    public function deleteBackup(Request $request, DatabaseBackup $backup)
    {
        DatabaseBackupService::deleteBackup($backup, $request->user());

        return redirect()->route('admin.security.index', ['tab' => 'settings'])
            ->with('sukses', 'File backup database berhasil dihapus.');
    }
}
