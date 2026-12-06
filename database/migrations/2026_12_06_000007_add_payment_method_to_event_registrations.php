<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $table->string('metode_bayar', 30)->nullable()->after('catatan');
            $table->string('kanal_bayar', 30)->nullable()->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $table->dropColumn(['metode_bayar', 'kanal_bayar']);
        });
    }
};
