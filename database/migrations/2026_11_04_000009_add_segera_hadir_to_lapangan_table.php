<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lapangan bertanda "segera hadir" tampil di website tetapi belum bisa dipesan. */
    public function up(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->boolean('segera_hadir')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('lapangan', function (Blueprint $table) {
            $table->dropColumn('segera_hadir');
        });
    }
};
