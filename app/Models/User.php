<?php

namespace App\Models;

use App\Notifications\ResetPasswordAdminNotification;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;
    use SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_1 = 'admin_1';
    public const ROLE_ADMIN_2 = 'admin_2';
    public const ROLE_PELANGGAN = 'pelanggan';
    public const INTERNAL_NO_EMAIL_DOMAIN = '@noemail.kenjiarena.local';

    public const ADMIN_ROLES = ['admin', 'super_admin', 'admin_1', 'admin_2'];
    public const OPERATIONAL_ADMIN_ROLES = ['admin_1', 'admin_2'];

    public const AVAILABLE_PERMISSIONS = [
        'manage_bookings' => 'Kelola Pemesanan & Pembayaran',
        'manage_fields' => 'Kelola Lapangan & Harga',
        'manage_schedules' => 'Kelola Jadwal Lapangan',
        'manage_events' => 'Kelola Event & Galeri',
        'manage_users' => 'Kelola Pengguna & Akses',
        'manage_security' => 'Kelola Security Center & Backup',
    ];

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'lapangan_id', 'phone',
        'is_active', 'permissions', 'two_factor_enabled',
        'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'two_factor_enabled' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function hasRealEmail(): bool
    {
        $email = trim((string) ($this->email ?? ''));

        return $email !== '' && ! str_ends_with(strtolower($email), self::INTERNAL_NO_EMAIL_DOMAIN);
    }

    public function displayEmail(): ?string
    {
        return $this->hasRealEmail() ? (string) $this->email : null;
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->isAdmin()) {
            $perms = $this->permissions;
            if ($perms === null || $perms === []) {
                return true;
            }

            return in_array($permission, $perms, true);
        }

        return in_array($permission, $this->permissions ?? [], true);
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->role, ['admin', self::ROLE_SUPER_ADMIN], true);
    }

    public function isOperationalAdmin(): bool
    {
        return in_array($this->role, self::OPERATIONAL_ADMIN_ROLES, true);
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, self::ADMIN_ROLES, true);
    }

    public function isPelanggan(): bool
    {
        return $this->role === self::ROLE_PELANGGAN;
    }

    public function assignedLapanganId(): ?int
    {
        if (! $this->isOperationalAdmin()) {
            return null;
        }

        return $this->lapangan_id ? (int) $this->lapangan_id : null;
    }

    public function canAccessLapangan(?int $lapanganId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isOperationalAdmin()) {
            return $lapanganId !== null
                && $this->lapangan_id !== null
                && (int) $this->lapangan_id === (int) $lapanganId;
        }

        return false;
    }

    public function labelRole(): string
    {
        return match ($this->role) {
            'admin', self::ROLE_SUPER_ADMIN => 'SUPER ADMIN',
            self::ROLE_ADMIN_1 => 'ADMIN 1',
            self::ROLE_ADMIN_2 => 'ADMIN 2',
            default => 'PELANGGAN',
        };
    }

    public function badgeRoleClass(): string
    {
        return match ($this->role) {
            'admin', self::ROLE_SUPER_ADMIN => 'bg-primary',
            self::ROLE_ADMIN_1 => 'bg-info text-dark',
            self::ROLE_ADMIN_2 => 'bg-warning text-dark',
            default => 'bg-secondary',
        };
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    public function chatThread(): HasOne
    {
        return $this->hasOne(ChatThread::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordAdminNotification($token));
    }
}
