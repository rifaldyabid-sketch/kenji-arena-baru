<?php

namespace App\Models;

use App\Support\PaymentConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    protected $table = 'event_registrations';

    protected $fillable = [
        'event_id',
        'user_id',
        'kode',
        'nama_tim',
        'nama_kapten',
        'no_hp',
        'email',
        'catatan',
        'metode_bayar',
        'kanal_bayar',
        'bukti_bayar',
        'status',
        'catatan_admin',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu Verifikasi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function labelMetodeBayar(): ?string
    {
        if (! $this->metode_bayar) {
            return null;
        }

        return PaymentConfig::formatLabel($this->metode_bayar, $this->kanal_bayar);
    }
}
