<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranStatusLog extends Model
{
    public $timestamps = false;

    protected $table = 'pembayaran_status_logs';

    protected $fillable = [
        'pembayaran_id',
        'booking_id',
        'status_lama',
        'status_baru',
        'jenis',
        'jumlah',
        'diubah_oleh',
        'peran_pengubah',
        'catatan',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function pengubah()
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    public static function labelStatus(?string $status): string
    {
        return match ($status) {
            'diverifikasi' => 'Dikonfirmasi',
            'ditolak' => 'Ditolak / Dibatalkan',
            'menunggu' => 'Menunggu',
            null, '' => 'Baru',
            default => ucfirst($status),
        };
    }
}
