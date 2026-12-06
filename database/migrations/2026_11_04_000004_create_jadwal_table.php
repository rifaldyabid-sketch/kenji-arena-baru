<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->unsignedTinyInteger('jam_mulai');
            $table->unsignedTinyInteger('jam_selesai');
            $table->enum('status', ['tersedia', 'ditutup'])->default('ditutup');
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();

            $table->index(['lapangan_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal');
    }
};
