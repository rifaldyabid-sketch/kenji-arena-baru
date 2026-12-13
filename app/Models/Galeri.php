<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Galeri extends Model
{
    public const KATEGORI = GalleryAlbum::KATEGORI;

    protected $fillable = [
        'album_id',
        'judul',
        'kategori',
        'keterangan',
        'foto',
        'tanggal',
        'urutan',
        'is_cover',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'urutan' => 'integer',
        'is_cover' => 'boolean',
    ];

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'album_id');
    }

    public function fotoUrl(): ?string
    {
        return \App\Support\Fmt::mediaUrl($this->foto);
    }

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst((string) $this->kategori);
    }
}
