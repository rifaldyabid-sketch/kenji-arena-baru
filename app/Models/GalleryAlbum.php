<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GalleryAlbum extends Model
{
    public const KATEGORI = [
        'pemain' => 'Foto Pemain',
        'event' => 'Event / Turnamen',
        'lapangan' => 'Suasana Lapangan',
        'momen' => 'Momen Terbaik',
        'lainnya' => 'Dokumentasi Lainnya',
    ];

    protected $table = 'gallery_albums';

    protected $fillable = [
        'nama',
        'slug',
        'kategori',
        'deskripsi',
        'cover_photo',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Galeri::class, 'album_id')
            ->orderBy('urutan')
            ->orderByDesc('id');
    }

    public function latestPhoto()
    {
        return $this->hasOne(Galeri::class, 'album_id')->latestOfMany('id');
    }

    public function coverUrl(): ?string
    {
        if ($this->cover_photo) {
            return Fmt::mediaUrl($this->cover_photo);
        }

        $primary = $this->relationLoaded('photos')
            ? ($this->photos->firstWhere('is_cover', true) ?? $this->photos->first())
            : ($this->photos()->where('is_cover', true)->first() ?? $this->photos()->first());

        return $primary?->fotoUrl();
    }

    public function labelKategori(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public static function uniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama) ?: 'album';
        $slug = $base;
        $i = 2;

        while (self::where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    public static function ensureDefaults(): void
    {
        if (! Schema::hasTable('gallery_albums') || self::count() > 0) {
            return;
        }

        $defaults = [
            ['nama' => 'Foto Pemain', 'slug' => 'foto-pemain', 'kategori' => 'pemain', 'deskripsi' => 'Dokumentasi skuad, komunitas, dan para pemain futsal di Kenji Arena.', 'urutan' => 1],
            ['nama' => 'Event / Turnamen', 'slug' => 'event-turnamen', 'kategori' => 'event', 'deskripsi' => 'Keseruan turnamen resmi, kompetisi futsal, dan penyerahan piala juara.', 'urutan' => 2],
            ['nama' => 'Suasana Lapangan', 'slug' => 'suasana-lapangan', 'kategori' => 'lapangan', 'deskripsi' => 'Kondisi lapangan, pencahayaan malam, dan fasilitas arena Kenji Arena.', 'urutan' => 3],
            ['nama' => 'Momen Terbaik', 'slug' => 'momen-terbaik', 'kategori' => 'momen', 'deskripsi' => 'Kumpulan aksi gol, selebrasi, dan highlight pertandingan terbaik.', 'urutan' => 4],
            ['nama' => 'Dokumentasi Lainnya', 'slug' => 'dokumentasi-lainnya', 'kategori' => 'lainnya', 'deskripsi' => 'Berbagai dokumentasi kegiatan dan aktivitas menarik di Kenji Arena.', 'urutan' => 5],
        ];

        foreach ($defaults as $d) {
            self::firstOrCreate(['slug' => $d['slug']], array_merge($d, ['is_active' => true]));
        }
    }
}
