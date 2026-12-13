<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpirePendingBookingsCommand extends Command
{
    protected $signature = 'booking:expire-pending';

    protected $description = 'Membatalkan otomatis booking sementara yang melewati batas waktu pembayaran 10 menit dan melepaskan slot jadwal.';

    public function handle(): int
    {
        $count = BookingService::expirePendingBookings(null, true);

        $this->info("Pemeriksaan booking kedaluwarsa selesai. {$count} booking melewati batas 10 menit telah dibatalkan otomatis.");

        return self::SUCCESS;
    }
}
