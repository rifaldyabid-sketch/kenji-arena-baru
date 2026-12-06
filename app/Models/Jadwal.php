<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = ['lapangan_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'status', 'keterangan'];

    protected $casts = ['tanggal' => 'date'];

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class);
    }
}
