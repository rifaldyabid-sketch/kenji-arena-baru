<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use App\Services\SecurityAuditService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'security:backup-database {--force : Jalankan backup tanpa mengecek jadwal pengaturan}';

    protected $description = 'Buat backup database Kenji Arena terenkripsi (AES-256) secara otomatis terjadwal.';

    public function handle(): int
    {
        $schedule = SecurityAuditService::setting('sec_backup_schedule');

        if (! $this->option('force')) {
            if ($schedule === 'off') {
                $this->info('Jadwal backup otomatis dinonaktifkan.');

                return self::SUCCESS;
            }
            if ($schedule === 'weekly' && ! now()->isSunday()) {
                $this->info('Jadwal backup mingguan hanya berjalan pada hari Minggu.');

                return self::SUCCESS;
            }
        }

        $backup = DatabaseBackupService::createBackup(null, 'terjadwal');
        $this->info("Backup terenkripsi berhasil dibuat: {$backup->filename} ({$backup->humanSize()})");

        return self::SUCCESS;
    }
}
