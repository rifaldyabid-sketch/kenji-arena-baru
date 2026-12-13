<?php

namespace App\Console\Commands;

use App\Services\RevenueArchiveService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ArchiveMonthlyRevenueCommand extends Command
{
    protected $signature = 'laporan:archive-monthly {--tahun= : Tahun arsip (default bulan lalu)} {--bulan= : Bulan arsip 1-12 (default bulan lalu)}';

    protected $description = 'Mengarsipkan laporan pendapatan bulanan secara otomatis dan terpisah untuk setiap lapangan Kenji Arena.';

    public function handle(): int
    {
        $prev = now()->subMonth();
        $tahun = $this->option('tahun') ? (int) $this->option('tahun') : (int) $prev->year;
        $bulan = $this->option('bulan') ? (int) $this->option('bulan') : (int) $prev->month;

        if ($bulan < 1 || $bulan > 12 || $tahun < 2020 || $tahun > 2100) {
            $this->error('Parameter tahun atau bulan tidak valid.');

            return self::FAILURE;
        }

        $result = RevenueArchiveService::archiveAllLapanganForPeriod($tahun, $bulan, null, true);

        Log::info('Auto-archived monthly revenue reports per lapangan.', $result);
        $this->info("Arsip periode {$result['periode']}: {$result['created']} dibuat, {$result['skipped']} sudah ada (dari {$result['total_lapangan']} lapangan).");

        return self::SUCCESS;
    }
}
