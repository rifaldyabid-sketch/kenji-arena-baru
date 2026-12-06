<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->foreignId('lapangan_id')->constrained('lapangan');
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('nama_pelanggan', 100);
            $table->string('no_hp', 20);
            $table->date('tanggal');
            $table->unsignedTinyInteger('jam_mulai');
            $table->unsignedTinyInteger('jam_selesai');
            $table->unsignedInteger('total');
            $table->enum('status', ['menunggu', 'dikonfirmasi', 'ditolak', 'selesai'])->default('menunggu');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();

            $table->index(['lapangan_id', 'tanggal']);
            $table->index('no_hp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
