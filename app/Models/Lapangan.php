<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Lapangan extends Model
{
    protected $table = 'lapangan';

    protected $fillable = ['nama', 'foto', 'fasilitas', 'tarif_per_jam', 'status', 'segera_hadir'];

    protected $casts = ['segera_hadir' => 'boolean'];

    /** Lapangan yang aktif dan sudah bisa dipesan. */
    public function scopeBisaDipesan($query)
    {
        return $query->where('status', 'aktif')->where('segera_hadir', false);
    }

    /** Lapangan yang ditandai segera hadir (tampil, tapi belum bisa dipesan). */
    public function scopeSegeraHadir($query)
    {
        return $query->where('status', 'aktif')->where('segera_hadir', true);
    }

    public function jadwal()
    {
        return $this->hasMany(Jadwal::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }

    /** "Rompi, Bola, Parkir" -> ['Rompi', 'Bola', 'Parkir'] */
    public function daftarFasilitas(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->fasilitas))));
    }
}
