<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah enum status menjadi string(30) agar mendukung 'expired' pada bookings & 'dibatalkan' pada pembayarans (MySQL & SQLite).
        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasColumn('bookings', 'status')) {
                DB::statement("ALTER TABLE `bookings` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'menunggu'");
            }
            if (Schema::hasColumn('pembayarans', 'status')) {
                DB::statement("ALTER TABLE `pembayarans` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'menunggu'");
            }
        } else {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('status', 30)->default('menunggu')->change();
            });
            Schema::table('pembayarans', function (Blueprint $table) {
                $table->string('status', 30)->default('menunggu')->change();
            });
        }

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('bookings', 'expired_at')) {
                $table->timestamp('expired_at')->nullable()->after('expires_at');
            }
            if (! Schema::hasColumn('bookings', 'booking_status')) {
                $table->string('booking_status', 30)->default('MENUNGGU')->after('expired_at');
            }
            if (! Schema::hasColumn('bookings', 'payment_status')) {
                $table->string('payment_status', 30)->default('BELUM BAYAR')->after('booking_status');
            }

            $table->index(['status', 'expires_at'], 'bookings_status_expires_idx');
        });

        // Sinkronisasi label booking_status & payment_status untuk data lama yang sudah ada.
        DB::table('bookings')->where('status', 'dikonfirmasi')->update(['booking_status' => 'BOOKED']);
        DB::table('bookings')->where('status', 'selesai')->update(['booking_status' => 'SELESAI']);
        DB::table('bookings')->whereIn('status', ['ditolak', 'dibatalkan'])->update([
            'booking_status' => 'DIBATALKAN',
            'payment_status' => 'DIBATALKAN',
        ]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_status_expires_idx');

            foreach (['payment_status', 'booking_status', 'expired_at', 'expires_at'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
