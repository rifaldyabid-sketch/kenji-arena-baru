<?php

namespace App\Models;

use App\Support\PaymentConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Pembayaran extends Model
{
    protected $table = 'pembayarans';

    protected $fillable = [
        'booking_id', 'metode', 'kanal', 'jenis', 'jumlah', 'bukti', 'status',
        'catatan', 'diverifikasi_oleh', 'diverifikasi_at',
    ];

    protected $casts = ['diverifikasi_at' => 'datetime'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function buktiAda(): bool
    {
        return (bool) ($this->bukti && Storage::disk('public')->exists($this->bukti));
    }

    public function buktiUrl(): ?string
    {
        return $this->buktiAda() ? route('admin.pembayaran.bukti', $this) : null;
    }

    public function labelMetode(): string
    {
        return PaymentConfig::formatLabel((string) ($this->metode ?? 'transfer_bank'), $this->kanal);
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'diverifikasi' => 'Dikonfirmasi',
            'ditolak' => 'Ditolak',
            default => 'Menunggu',
        };
    }

    public function badgeStatusStyle(): string
    {
        return match ($this->status) {
            'diverifikasi' => 'background:#16a34a;color:#fff;',
            'ditolak' => 'background:#dc2626;color:#fff;',
            default => 'background:#f59e0b;color:#111827;',
        };
    }
}
