<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class HomeSlide extends Model
{
    public const KATEGORI_DEFAULTS = [
        'galeri' => [
            'judul' => 'Galeri Momen & Aksi Lapangan',
            'subjudul' => 'GALERI KENJI ARENA',
            'deskripsi' => 'Dokumentasi suasana pertandingan, keseruan tim pelanggan, dan kualitas lapangan futsal terbaik Kenji Arena.',
            'tombol_teks' => 'Lihat Galeri',
            'urutan' => 1,
        ],
        'jadwal' => [
            'judul' => 'Jadwal Lapangan Real-Time',
            'subjudul' => 'JADWAL & KETERSEDIAAN',
            'deskripsi' => 'Pantau slot jam tersedia dan jadwal yang sudah dipesan secara langsung sebelum mengunci jam main tim Anda.',
            'tombol_teks' => 'Lihat Jadwal',
            'urutan' => 2,
        ],
        'fasilitas' => [
            'judul' => 'Fasilitas Lengkap & Nyaman',
            'subjudul' => 'FASILITAS UNGGULAN',
            'deskripsi' => 'Dilengkapi lantai standar futsal, ruang tunggu nyaman, toilet bersih, kantin, penerangan maksimal, dan parkir luas.',
            'tombol_teks' => 'Lihat Fasilitas',
            'urutan' => 3,
        ],
        'event' => [
            'judul' => 'Event & Turnamen Futsal',
            'subjudul' => 'EVENT KENJI ARENA',
            'deskripsi' => 'Ikuti turnamen dan kompetisi futsal seru bersama tim terbaik di Bengkalis. Daftar cepat langsung secara online.',
            'tombol_teks' => 'Lihat Detail',
            'urutan' => 4,
        ],
    ];

    protected $fillable = [
        'kategori',
        'judul',
        'subjudul',
        'deskripsi',
        'cover_image',
        'tombol_teks',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_active' => 'boolean',
    ];

    public function coverUrl(): ?string
    {
        return Fmt::mediaUrl($this->cover_image);
    }

    /** Pastikan 4 slide default (galeri, jadwal, fasilitas, event) selalu tersedia. */
    public static function ensureDefaults(): void
    {
        if (! Schema::hasTable('home_slides')) {
            return;
        }

        foreach (self::KATEGORI_DEFAULTS as $kategori => $defaults) {
            self::firstOrCreate(
                ['kategori' => $kategori],
                array_merge($defaults, ['is_active' => true])
            );
        }
    }
}
