<?php

namespace App\Models;

use App\Notifications\ResetPasswordAdminNotification;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const AVAILABLE_PERMISSIONS = [
        'manage_bookings' => 'Kelola Pemesanan & Pembayaran',
        'manage_fields' => 'Kelola Lapangan & Harga',
        'manage_schedules' => 'Kelola Jadwal Lapangan',
        'manage_events' => 'Kelola Event & Galeri',
        'manage_users' => 'Kelola Pengguna & Akses',
        'manage_security' => 'Kelola Security Center & Backup',
    ];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone',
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

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPelanggan(): bool
    {
        return $this->role === 'pelanggan';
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
