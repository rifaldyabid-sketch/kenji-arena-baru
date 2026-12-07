<?php

namespace App\Console\Commands;

use App\Services\MemberService;
use Illuminate\Console\Command;

class SyncMemberExpiryCommand extends Command
{
    protected $signature = 'member:sync-expiry';

    protected $description = 'Menonaktifkan member/langganan yang masa aktif 1 bulannya berakhir dan membuka kembali jadwalnya.';

    public function handle(): int
    {
        $count = MemberService::sinkronkanMasaAktif(true);

        $this->info("Sinkronisasi masa aktif member selesai. {$count} langganan kedaluwarsa diperbarui menjadi Tidak Aktif.");

        return self::SUCCESS;
    }
}
