<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\LoginLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SecurityAuditService
{
    public const DEFAULTS = [
        'sec_2fa_mode' => 'optional', // off, optional, admin_only, all
        'sec_max_login_attempts' => '5',
        'sec_lockout_minutes' => '15',
        'sec_session_timeout_minutes' => '10',
        'sec_password_min_length' => '8',
        'sec_password_require_mixed' => '0',
        'sec_notify_suspicious_login' => '1',
        'sec_notify_admin_activity' => '1',
        'sec_backup_schedule' => 'daily', // off, daily, weekly
    ];

    /** @return array<string, string> */
    public static function settings(): array
    {
        $result = self::DEFAULTS;
        if (! Schema::hasTable('settings')) {
            return $result;
        }

        $stored = Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key');
        foreach ($result as $key => $default) {
            if ($stored->has($key) && $stored->get($key) !== null && $stored->get($key) !== '') {
                $result[$key] = (string) $stored->get($key);
            }
        }

        return $result;
    }

    public static function setting(string $key): string
    {
        return self::settings()[$key] ?? (self::DEFAULTS[$key] ?? '');
    }

    /** @param array<string, mixed> $values */
    public static function saveSettings(array $values): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            if (array_key_exists($key, $values)) {
                Setting::set($key, (string) $values[$key]);
            }
        }
    }

    /** Deteksi perangkat & browser dari User-Agent. @return array{device: string, browser: string, summary: string} */
    public static function parseUserAgent(?string $ua): array
    {
        $uaStr = (string) $ua;

        $device = 'Desktop';
        if (preg_match('/iPad|Tablet/i', $uaStr)) {
            $device = 'Tablet';
        } elseif (preg_match('/Mobile|Android|iPhone/i', $uaStr)) {
            $device = 'Mobile';
        }

        $os = 'Unknown OS';
        if (str_contains($uaStr, 'Windows')) {
            $os = 'Windows';
        } elseif (str_contains($uaStr, 'Android')) {
            $os = 'Android';
        } elseif (preg_match('/iPhone|iPad/i', $uaStr)) {
            $os = 'iOS';
        } elseif (str_contains($uaStr, 'Mac OS')) {
            $os = 'macOS';
        } elseif (str_contains($uaStr, 'Linux')) {
            $os = 'Linux';
        }

        $browser = 'Browser Lain';
        if (str_contains($uaStr, 'Edg/')) {
            $browser = 'Edge';
        } elseif (str_contains($uaStr, 'Chrome/')) {
            $browser = 'Chrome';
        } elseif (str_contains($uaStr, 'Firefox/')) {
            $browser = 'Firefox';
        } elseif (str_contains($uaStr, 'Safari/')) {
            $browser = 'Safari';
        } elseif (str_contains($uaStr, 'Symfony')) {
            $browser = 'Test Client';
        }

        return [
            'device' => "{$device} ({$os})",
            'browser' => $browser,
            'summary' => "{$browser} • {$device} ({$os})",
        ];
    }

    /** Catat aktivitas penting ke Audit Log (tidak pernah mencatat password, OTP, atau token). */
    public static function logAudit(
        string $activityType,
        string $description,
        ?User $user = null,
        ?Request $request = null,
        string $status = 'sukses',
        bool $isAlert = false
    ): ?AuditLog {
        if (! Schema::hasTable('audit_logs')) {
            return null;
        }

        $req = $request ?? (app()->bound('request') ? request() : null);
        $actor = $user ?? ($req?->user());
        $ua = self::parseUserAgent($req?->userAgent());

        return AuditLog::create([
            'user_id' => $actor?->id,
            'user_name' => $actor?->name ?? 'Sistem / Tamu',
            'user_role' => $actor?->role ?? 'sistem',
            'activity_type' => $activityType,
            'description' => $description,
            'status' => $status,
            'is_alert' => $isAlert,
            'ip_address' => $req?->ip(),
            'device_info' => $ua['summary'],
            'created_at' => now(),
        ]);
    }

    /** Catat setiap percobaan login (berhasil/gagal/otp/diblokir) + deteksi aktivitas mencurigakan nyata. */
    public static function logLogin(
        string $identitas,
        string $status,
        ?User $user,
        Request $request,
        ?string $overrideReason = null
    ): ?LoginLog {
        if (! Schema::hasTable('login_logs')) {
            return null;
        }

        $ip = $request->ip();
        $ua = self::parseUserAgent($request->userAgent());
        $isSuspicious = false;
        $reason = $overrideReason;

        if ($status === 'gagal' || $status === 'otp_gagal') {
            $recentFails = LoginLog::whereIn('status', ['gagal', 'otp_gagal'])
                ->where('ip_address', $ip)
                ->where('created_at', '>=', now()->subMinutes(15))
                ->count();

            if ($recentFails >= 2) {
                $isSuspicious = true;
                $reason = $reason ?: 'Percobaan login gagal berulang ('.($recentFails + 1).'x dalam 15 menit) dari IP '.$ip;
            }
        } elseif ($status === 'berhasil' && $user) {
            if ($user->last_login_ip && $user->last_login_ip !== $ip) {
                $isSuspicious = true;
                $reason = $reason ?: 'Login berhasil dari alamat IP baru ('.$ip.', sebelumnya '.$user->last_login_ip.')';
            }
        } elseif ($status === 'diblokir') {
            $isSuspicious = true;
            $reason = $reason ?: 'Percobaan login pada akun yang diblokir/nonaktif';
        }

        $log = LoginLog::create([
            'user_id' => $user?->id,
            'identitas' => mb_substr(trim($identitas), 0, 150),
            'status' => $status,
            'is_suspicious' => $isSuspicious,
            'suspicious_reason' => $reason,
            'ip_address' => $ip,
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            'device' => $ua['device'],
            'browser' => $ua['browser'],
            'created_at' => now(),
        ]);

        if ($isSuspicious) {
            self::logAudit(
                'login_mencurigakan',
                $reason ?? 'Aktivitas login mencurigakan terdeteksi.',
                $user,
                $request,
                $status,
                true
            );
        }

        return $log;
    }

    /** Apakah user harus melewati verifikasi 2FA / OTP saat login. */
    public static function requiresTwoFactor(User $user): bool
    {
        if (! $user->hasRealEmail()) {
            return false;
        }

        $mode = self::setting('sec_2fa_mode');

        return match ($mode) {
            'all' => true,
            'admin_only' => $user->isAdmin() || (bool) $user->two_factor_enabled,
            'optional' => (bool) $user->two_factor_enabled,
            default => false,
        };
    }
}
