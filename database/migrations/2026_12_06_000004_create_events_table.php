<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('slug', 170)->unique();
            $table->string('kategori', 60)->default('Turnamen Futsal');
            $table->string('lokasi', 150)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->date('batas_daftar')->nullable();
            $table->unsignedInteger('biaya_daftar')->default(0);
            $table->string('total_hadiah', 150)->nullable();
            $table->unsignedSmallInteger('kuota_tim')->default(16);
            $table->text('deskripsi')->nullable();
            $table->string('poster')->nullable();
            $table->enum('status', ['draf', 'buka', 'tutup', 'selesai'])->default('buka');
            $table->timestamps();

            $table->index(['status', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
