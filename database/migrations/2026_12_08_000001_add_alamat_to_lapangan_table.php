<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('lapangan', 'alamat')) {
            Schema::table('lapangan', function (Blueprint $table) {
                $table->string('alamat', 255)->nullable()->after('nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lapangan', 'alamat')) {
            Schema::table('lapangan', function (Blueprint $table) {
                $table->dropColumn('alamat');
            });
        }
    }
};
