<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_slides')) {
            Schema::create('home_slides', function (Blueprint $table) {
                $table->id();
                $table->string('kategori', 30)->unique(); // galeri, jadwal, fasilitas, event
                $table->string('judul', 150);
                $table->string('subjudul', 120)->nullable();
                $table->text('deskripsi')->nullable();
                $table->string('cover_image')->nullable();
                $table->string('tombol_teks', 60)->default('Lihat Detail');
                $table->unsignedTinyInteger('urutan')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('home_slides');
    }
};
