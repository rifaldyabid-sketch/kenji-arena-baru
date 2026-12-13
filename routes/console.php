<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengecekan otomatis booking sementara yang melewati batas waktu 10 menit setiap menit.
Schedule::command('booking:expire-pending')->everyMinute()->withoutOverlapping();

// Pengecekan otomatis masa aktif member (1 bulan) setiap jam agar jadwal yang berakhir langsung kembali tersedia.
Schedule::command('member:sync-expiry')->hourly()->withoutOverlapping();

// Backup database terenkripsi otomatis terjadwal setiap hari pukul 02:00 (mengikuti pengaturan Security Center).
Schedule::command('security:backup-database')->dailyAt('02:00')->withoutOverlapping();

// Pengarsipan otomatis laporan pendapatan bulan sebelumnya secara terpisah per lapangan setiap tanggal 1 pukul 00:15.
Schedule::command('laporan:archive-monthly')->monthlyOn(1, '00:15')->withoutOverlapping();
