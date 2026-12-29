<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\SdmModuleAccountSyncService;
use Illuminate\Console\Command;

class SyncSdmModuleAccounts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sdm:sync-module-accounts {--reset-passwords : Reset password seluruh akun modul kembali ke NRP SDM}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi data personel SDM menjadi akun login khusus Menu Modul (Username = Nama Lengkap, Password = NRP)';

    /**
     * Execute the console command.
     */
    public function handle(SdmModuleAccountSyncService $syncService): int
    {
        $reset = (bool) $this->option('reset-passwords');
        $summary = $syncService->syncAll($reset);

        $this->info(sprintf(
            'Sinkronisasi akun modul SDM selesai: %d dibuat, %d diperbarui, %d dilewati (total %d personel SDM).',
            $summary['created'],
            $summary['updated'],
            $summary['skipped'],
            $summary['total'],
        ));

        return self::SUCCESS;
    }
}
