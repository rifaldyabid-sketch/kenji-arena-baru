<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifLog extends Model
{
    public $timestamps = false;

    protected $table = 'tarif_logs';

    protected $fillable = [
        'user_id', 'user_name', 'lapangan_id', 'lapangan_nama',
        'tarif_pagi_lama', 'tarif_pagi_baru',
        'tarif_malam_lama', 'tarif_malam_baru',
        'jam_pergantian_lama', 'jam_pergantian_baru',
        'jam_buka_lama', 'jam_buka_baru',
        'jam_tutup_lama', 'jam_tutup_baru',
        'catatan', 'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class);
    }
}
