<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pembayarans', 'bukti_hash')) {
            Schema::table('pembayarans', function (Blueprint $table) {
                $table->string('bukti_hash', 64)->nullable()->index()->after('bukti');
            });
        }

        if (! Schema::hasTable('pembayaran_status_logs')) {
            Schema::create('pembayaran_status_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pembayaran_id')->constrained('pembayarans')->cascadeOnDelete();
                $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
                $table->string('status_lama', 30)->nullable();
                $table->string('status_baru', 30);
                $table->string('jenis', 20)->nullable();
                $table->unsignedInteger('jumlah')->nullable();
                $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->string('peran_pengubah', 30)->default('sistem');
                $table->text('catatan')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_status_logs');

        if (Schema::hasColumn('pembayarans', 'bukti_hash')) {
            Schema::table('pembayarans', function (Blueprint $table) {
                $table->dropIndex(['bukti_hash']);
                $table->dropColumn('bukti_hash');
            });
        }
    }
};
