<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const HOLD_MINUTES = 10;

    protected $table = 'bookings';

    protected $fillable = [
        'kode', 'lapangan_id', 'member_id', 'langganan_id', 'nama_pelanggan', 'no_hp',
        'tanggal', 'jam_mulai', 'jam_selesai', 'total',
        'tarif_pagi_snapshot', 'tarif_malam_snapshot', 'jam_pergantian_snapshot', 'rincian_harga',
        'status', 'expires_at', 'expired_at', 'booking_status', 'payment_status', 'catatan_admin',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'expires_at' => 'datetime',
        'expired_at' => 'datetime',
        'rincian_harga' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            $status = (string) ($booking->status ?: 'menunggu');

            if (empty($booking->booking_status)) {
                $booking->booking_status = self::mapBookingStatusLabel($status);
            }

            if (empty($booking->payment_status)) {
                $booking->payment_status = in_array($status, ['ditolak', 'dibatalkan', 'expired'], true)
                    ? 'DIBATALKAN'
                    : 'BELUM BAYAR';
            }

            if ($status === 'menunggu' && $booking->langganan_id === null && $booking->expires_at === null) {
                $booking->expires_at = now()->addMinutes(self::HOLD_MINUTES);
            }
        });
    }

    public static function mapBookingStatusLabel(string $status): string
    {
        return match ($status) {
            'dikonfirmasi' => 'BOOKED',
            'selesai' => 'SELESAI',
            'expired' => 'EXPIRED',
            'ditolak', 'dibatalkan' => 'DIBATALKAN',
            default => 'MENUNGGU',
        };
    }

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class);
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function langganan()
    {
        return $this->belongsTo(Langganan::class);
    }

    public function totalTerverifikasi(): int
    {
        return (int) $this->pembayaran()->where('status', 'diverifikasi')->sum('jumlah');
    }

    /** Status pembayaran: belum bayar, DP, atau lunas (dihitung dari pembayaran yang sudah diverifikasi). */
    public function statusBayar(): string
    {
        if (in_array($this->status, ['expired', 'ditolak', 'dibatalkan'], true) && $this->totalTerverifikasi() === 0) {
            return 'dibatalkan';
        }

        $dibayar = $this->totalTerverifikasi();

        if ($dibayar > 0 && $dibayar >= $this->total) {
            return 'lunas';
        }

        return $dibayar > 0 ? 'DP' : 'belum bayar';
    }

    /** Label status booking standar untuk tampilan pelanggan & admin. */
    public function labelStatusBooking(): string
    {
        return match ($this->status) {
            'menunggu' => 'MENUNGGU KONFIRMASI',
            'dikonfirmasi' => 'DIKONFIRMASI',
            'selesai' => 'SELESAI',
            'expired' => 'KEDALUWARSA',
            'ditolak', 'dibatalkan' => 'DIBATALKAN',
            default => strtoupper((string) $this->status),
        };
    }

    /** Label status pembayaran standar untuk tampilan pelanggan & admin. */
    public function labelStatusPembayaran(): string
    {
        $dibayar = $this->totalTerverifikasi();

        if ($dibayar > 0 && $dibayar >= (int) $this->total) {
            return 'LUNAS';
        }

        if ($this->pembayaran()->where('status', 'menunggu')->exists()) {
            return 'MENUNGGU VERIFIKASI';
        }

        if ($dibayar > 0) {
            return 'DP DIBAYAR';
        }

        if ($this->pembayaran()->where('status', 'ditolak')->exists() || in_array($this->status, ['ditolak', 'dibatalkan'], true)) {
            return 'DITOLAK';
        }

        if ($this->status === 'expired') {
            return 'DIBATALKAN';
        }

        return 'BELUM BAYAR';
    }

    public function durasiJam(): int
    {
        return max(1, (int) $this->jam_selesai - (int) $this->jam_mulai);
    }

    public function isExpired(): bool
    {
        if ($this->status === 'expired') {
            return true;
        }

        return $this->status === 'menunggu'
            && $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function remainingSeconds(): int
    {
        if ($this->status !== 'menunggu' || ! $this->expires_at) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    public function hasActivePaymentProcessing(): bool
    {
        return $this->pembayaran()->whereIn('status', ['menunggu', 'diverifikasi'])->exists();
    }
}
