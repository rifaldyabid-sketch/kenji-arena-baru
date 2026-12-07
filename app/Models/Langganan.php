<?php

namespace App\Models;

use App\Services\MemberService;
use Illuminate\Database\Eloquent\Model;

class Langganan extends Model
{
    protected $table = 'langganan';

    protected $fillable = [
        'kode', 'member_id', 'lapangan_id', 'hari', 'jam_mulai', 'jam_selesai',
        'mulai', 'berakhir', 'total', 'status',
    ];

    protected $casts = ['mulai' => 'date', 'berakhir' => 'date'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function labelHari(): string
    {
        return MemberService::HARI[$this->hari] ?? '-';
    }

    public function isExpired(): bool
    {
        return $this->berakhir !== null && $this->berakhir->lt(now()->startOfDay());
    }

    public function isAktifSaatIni(): bool
    {
        return $this->status === 'aktif' && ! $this->isExpired();
    }

    public function labelStatus(): string
    {
        if ($this->isAktifSaatIni()) {
            return 'Aktif';
        }

        if ($this->isExpired()) {
            return 'Tidak Aktif (Berakhir)';
        }

        return 'Tidak Aktif (Dibatalkan)';
    }
}
