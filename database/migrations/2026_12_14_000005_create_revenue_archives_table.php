<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('revenue_archives')) {
            Schema::create('revenue_archives', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lapangan_id')->constrained('lapangan')->cascadeOnDelete();
                $table->string('lapangan_nama', 150);
                $table->unsignedSmallInteger('tahun');
                $table->unsignedTinyInteger('bulan');
                $table->string('periode_label', 60);
                $table->string('status', 20)->default('draft'); // draft, disahkan
                $table->unsignedInteger('total_booking')->default(0);
                $table->unsignedInteger('booking_berhasil')->default(0);
                $table->unsignedInteger('booking_menunggu')->default(0);
                $table->unsignedInteger('booking_dibatalkan')->default(0);
                $table->unsignedBigInteger('total_nilai_booking')->default(0);
                $table->unsignedBigInteger('total_pembayaran_diterima')->default(0);
                $table->unsignedBigInteger('total_pembayaran_dp')->default(0);
                $table->unsignedBigInteger('total_pembayaran_lunas')->default(0);
                $table->unsignedBigInteger('sisa_tagihan')->default(0);
                $table->unsignedBigInteger('nilai_dibatalkan')->default(0);
                $table->json('riwayat_transaksi')->nullable();
                $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('archived_by_name', 100)->nullable();
                $table->boolean('is_auto')->default(false);
                $table->timestamp('disahkan_at')->nullable();
                $table->foreignId('disahkan_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->unique(['lapangan_id', 'tahun', 'bulan'], 'revenue_archives_lap_tahun_bulan_unique');
                $table->index(['tahun', 'bulan'], 'revenue_archives_tahun_bulan_idx');
            });
        }

        if (! Schema::hasTable('revenue_archive_logs')) {
            Schema::create('revenue_archive_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('revenue_archive_id')->constrained('revenue_archives')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 100);
                $table->string('aksi', 40);
                $table->string('deskripsi', 500);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_archive_logs');
        Schema::dropIfExists('revenue_archives');
    }
};
