<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengecekan otomatis masa aktif member (1 bulan) setiap jam agar jadwal yang berakhir langsung kembali tersedia.
Schedule::command('member:sync-expiry')->hourly()->withoutOverlapping();
