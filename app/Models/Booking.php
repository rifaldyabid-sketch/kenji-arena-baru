<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = [
        'kode', 'lapangan_id', 'member_id', 'langganan_id', 'nama_pelanggan', 'no_hp',
        'tanggal', 'jam_mulai', 'jam_selesai', 'total', 'status', 'catatan_admin',
    ];

    protected $casts = ['tanggal' => 'date'];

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
        $dibayar = $this->totalTerverifikasi();

        if ($dibayar > 0 && $dibayar >= $this->total) {
            return 'lunas';
        }

        return $dibayar > 0 ? 'DP' : 'belum bayar';
    }
}
