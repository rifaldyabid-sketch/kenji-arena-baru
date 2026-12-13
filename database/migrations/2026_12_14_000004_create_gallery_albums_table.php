<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gallery_albums')) {
            Schema::create('gallery_albums', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('slug', 170)->unique();
                $table->string('kategori', 40)->default('pemain');
                $table->text('deskripsi')->nullable();
                $table->string('cover_photo')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('urutan')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'urutan']);
                $table->index('kategori');
            });
        }

        Schema::table('galeris', function (Blueprint $table) {
            if (! Schema::hasColumn('galeris', 'album_id')) {
                $table->foreignId('album_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('gallery_albums')
                    ->cascadeOnDelete();
            }
            if (! Schema::hasColumn('galeris', 'urutan')) {
                $table->unsignedInteger('urutan')->default(0)->after('tanggal');
            }
            if (! Schema::hasColumn('galeris', 'is_cover')) {
                $table->boolean('is_cover')->default(false)->after('urutan');
            }
        });

        // Seed 5 folder album default sesuai kategori Kenji Arena
        $defaults = [
            [
                'nama' => 'Foto Pemain',
                'slug' => 'foto-pemain',
                'kategori' => 'pemain',
                'deskripsi' => 'Dokumentasi skuad, komunitas, dan para pemain futsal di Kenji Arena.',
                'urutan' => 1,
            ],
            [
                'nama' => 'Event / Turnamen',
                'slug' => 'event-turnamen',
                'kategori' => 'event',
                'deskripsi' => 'Keseruan turnamen resmi, kompetisi futsal, dan penyerahan piala juara.',
                'urutan' => 2,
            ],
            [
                'nama' => 'Suasana Lapangan',
                'slug' => 'suasana-lapangan',
                'kategori' => 'lapangan',
                'deskripsi' => 'Kondisi lapangan, pencahayaan malam, dan fasilitas arena Kenji Arena.',
                'urutan' => 3,
            ],
            [
                'nama' => 'Momen Terbaik',
                'slug' => 'momen-terbaik',
                'kategori' => 'momen',
                'deskripsi' => 'Kumpulan aksi gol, selebrasi, dan highlight pertandingan terbaik.',
                'urutan' => 4,
            ],
            [
                'nama' => 'Dokumentasi Lainnya',
                'slug' => 'dokumentasi-lainnya',
                'kategori' => 'lainnya',
                'deskripsi' => 'Berbagai dokumentasi kegiatan dan aktivitas menarik di Kenji Arena.',
                'urutan' => 5,
            ],
        ];

        $albumIdsByKategori = [];
        foreach ($defaults as $item) {
            $existing = DB::table('gallery_albums')->where('slug', $item['slug'])->first();
            if ($existing) {
                $albumIdsByKategori[$item['kategori']] = $existing->id;
            } else {
                $id = DB::table('gallery_albums')->insertGetId(array_merge($item, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
                $albumIdsByKategori[$item['kategori']] = $id;
            }
        }

        // Hubungkan foto galeri lama yang belum memiliki album_id ke album kategori yang sesuai
        $orphanPhotos = DB::table('galeris')->whereNull('album_id')->get(['id', 'kategori']);
        foreach ($orphanPhotos as $photo) {
            $targetAlbumId = $albumIdsByKategori[$photo->kategori] ?? ($albumIdsByKategori['lainnya'] ?? null);
            if ($targetAlbumId) {
                DB::table('galeris')->where('id', $photo->id)->update(['album_id' => $targetAlbumId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('galeris', function (Blueprint $table) {
            if (Schema::hasColumn('galeris', 'album_id')) {
                $table->dropConstrainedForeignId('album_id');
            }
            if (Schema::hasColumn('galeris', 'urutan')) {
                $table->dropColumn('urutan');
            }
            if (Schema::hasColumn('galeris', 'is_cover')) {
                $table->dropColumn('is_cover');
            }
        });

        Schema::dropIfExists('gallery_albums');
    }
};
