<?php

namespace App\Models;

use App\Support\PaymentConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Pembayaran extends Model
{
    protected $table = 'pembayarans';

    protected $fillable = [
        'booking_id', 'metode', 'kanal', 'jenis', 'jumlah', 'bukti', 'bukti_hash', 'status',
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

    public function riwayatStatus()
    {
        return $this->hasMany(PembayaranStatusLog::class, 'pembayaran_id')->latest('id');
    }

    public function catatRiwayat(
        ?string $statusLama,
        string $statusBaru,
        ?int $diubahOleh = null,
        string $peranPengubah = 'sistem',
        ?string $catatan = null,
        ?string $ipAddress = null
    ): PembayaranStatusLog {
        return $this->riwayatStatus()->create([
            'booking_id' => $this->booking_id,
            'status_lama' => $statusLama,
            'status_baru' => $statusBaru,
            'jenis' => $this->jenis,
            'jumlah' => $this->jumlah,
            'diubah_oleh' => $diubahOleh,
            'peran_pengubah' => $peranPengubah,
            'catatan' => $catatan,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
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
            'dibatalkan' => 'Dibatalkan',
            default => 'Menunggu',
        };
    }

    public function badgeStatusStyle(): string
    {
        return match ($this->status) {
            'diverifikasi' => 'background:#16a34a;color:#fff;',
            'ditolak', 'dibatalkan' => 'background:#dc2626;color:#fff;',
            default => 'background:#f59e0b;color:#111827;',
        };
    }
}
