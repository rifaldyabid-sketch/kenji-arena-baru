<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            if (! Schema::hasColumn('lapangan', 'tarif_malam')) {
                $table->unsignedInteger('tarif_malam')->default(150000)->after('tarif_per_jam');
            }
            if (! Schema::hasColumn('lapangan', 'jam_pergantian_tarif')) {
                $table->unsignedTinyInteger('jam_pergantian_tarif')->default(17)->after('tarif_malam');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'tarif_pagi_snapshot')) {
                $table->unsignedInteger('tarif_pagi_snapshot')->nullable()->after('total');
            }
            if (! Schema::hasColumn('bookings', 'tarif_malam_snapshot')) {
                $table->unsignedInteger('tarif_malam_snapshot')->nullable()->after('tarif_pagi_snapshot');
            }
            if (! Schema::hasColumn('bookings', 'jam_pergantian_snapshot')) {
                $table->unsignedTinyInteger('jam_pergantian_snapshot')->nullable()->after('tarif_malam_snapshot');
            }
            if (! Schema::hasColumn('bookings', 'rincian_harga')) {
                $table->json('rincian_harga')->nullable()->after('jam_pergantian_snapshot');
            }
        });

        if (! Schema::hasTable('tarif_logs')) {
            Schema::create('tarif_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 100);
                $table->foreignId('lapangan_id')->nullable()->constrained('lapangan')->nullOnDelete();
                $table->string('lapangan_nama', 120);
                $table->unsignedInteger('tarif_pagi_lama');
                $table->unsignedInteger('tarif_pagi_baru');
                $table->unsignedInteger('tarif_malam_lama');
                $table->unsignedInteger('tarif_malam_baru');
                $table->unsignedTinyInteger('jam_pergantian_lama');
                $table->unsignedTinyInteger('jam_pergantian_baru');
                $table->unsignedTinyInteger('jam_buka_lama');
                $table->unsignedTinyInteger('jam_buka_baru');
                $table->unsignedTinyInteger('jam_tutup_lama');
                $table->unsignedTinyInteger('jam_tutup_baru');
                $table->string('catatan', 500)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // Pastikan pengaturan default tarif berbasis waktu tersedia di tabel settings
        if (Schema::hasTable('settings')) {
            $defaults = [
                'tarif_pagi_sore' => '100000',
                'tarif_malam' => '150000',
                'jam_pergantian_tarif' => '17',
            ];

            foreach ($defaults as $key => $val) {
                if (! DB::table('settings')->where('key', $key)->exists()) {
                    DB::table('settings')->insert([
                        'key' => $key,
                        'value' => $val,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_logs');

        Schema::table('bookings', function (Blueprint $table) {
            foreach (['rincian_harga', 'jam_pergantian_snapshot', 'tarif_malam_snapshot', 'tarif_pagi_snapshot'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('lapangan', function (Blueprint $table) {
            foreach (['jam_pergantian_tarif', 'tarif_malam'] as $col) {
                if (Schema::hasColumn('lapangan', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
