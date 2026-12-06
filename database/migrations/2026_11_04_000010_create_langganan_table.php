<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Langganan member: satu hari & jam dikunci setiap minggu selama 1 bulan. */
    public function up(): void
    {
        Schema::create('langganan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('lapangan_id')->constrained('lapangan');
            $table->unsignedTinyInteger('hari'); // 0 = Minggu ... 6 = Sabtu
            $table->unsignedTinyInteger('jam_mulai');
            $table->unsignedTinyInteger('jam_selesai');
            $table->date('mulai');
            $table->date('berakhir');
            $table->unsignedInteger('total');
            $table->enum('status', ['aktif', 'dibatalkan'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('langganan');
    }
};
