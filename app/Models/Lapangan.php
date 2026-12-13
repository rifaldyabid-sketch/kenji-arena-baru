<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lapangan extends Model
{
    protected $table = 'lapangan';

    protected $fillable = [
        'nama', 'alamat', 'foto', 'fasilitas',
        'tarif_per_jam', 'tarif_malam', 'jam_pergantian_tarif',
        'status', 'segera_hadir',
    ];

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
        return \App\Support\Fmt::mediaUrl($this->foto);
    }

    /** Tarif per jam Pagi–Sore (default Rp100.000). */
    public function tarifPagiSore(): int
    {
        $val = (int) $this->tarif_per_jam;

        return $val > 0 ? $val : (int) Setting::get('tarif_pagi_sore', 100000);
    }

    /** Tarif per jam Malam (default Rp150.000). */
    public function tarifMalam(): int
    {
        $val = (int) ($this->tarif_malam ?? 0);

        return $val > 0 ? $val : (int) Setting::get('tarif_malam', 150000);
    }

    /** Jam pergantian dari tarif Pagi–Sore ke tarif Malam (default 17 -> 17:00). */
    public function jamPergantianTarif(): int
    {
        $val = (int) ($this->jam_pergantian_tarif ?? 0);

        return $val > 0 ? $val : (int) Setting::get('jam_pergantian_tarif', 17);
    }

    /** "Rompi, Bola, Parkir" -> ['Rompi', 'Bola', 'Parkir'] */
    public function daftarFasilitas(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->fasilitas))));
    }
}
