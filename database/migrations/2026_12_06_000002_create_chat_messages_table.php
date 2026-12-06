<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_id')->constrained('chat_threads')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 20);
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->text('isi')->nullable();
            $table->string('lampiran')->nullable();
            $table->string('lampiran_nama', 150)->nullable();
            $table->string('lampiran_mime', 100)->nullable();
            $table->timestamp('dibaca_at')->nullable()->index();
            $table->timestamps();

            $table->index(['thread_id', 'id']);
            $table->index(['thread_id', 'sender_role', 'dibaca_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
