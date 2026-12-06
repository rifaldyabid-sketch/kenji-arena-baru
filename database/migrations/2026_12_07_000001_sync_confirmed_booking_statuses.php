<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('bookings')
            ->where('status', 'menunggu')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('pembayarans')
                    ->whereColumn('pembayarans.booking_id', 'bookings.id')
                    ->where('pembayarans.status', 'diverifikasi');
            })
            ->update(['status' => 'dikonfirmasi']);
    }

    public function down(): void
    {
        // Tidak membalikkan status booking yang sudah dikonfirmasi.
    }
};
