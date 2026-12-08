<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Galeri extends Model
{
    public const KATEGORI = [
        'pemain' => 'Foto Pemain',
        'event' => 'Event / Turnamen',
        'lapangan' => 'Suasana Lapangan',
    ];

    protected $fillable = [
        'judul',
        'kategori',
        'keterangan',
        'foto',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function fotoUrl(): ?string
    {
        return \App\Support\Fmt::mediaUrl($this->foto);
    }

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst($this->kategori);
    }
}
