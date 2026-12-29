<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\SdmModuleAccountSyncService;
use Illuminate\Database\Seeder;

class SdmModuleAccountSeeder extends Seeder
{
    /**
     * Generate dedicated module-only accounts from SDM personnel records.
     * Username = Nama Lengkap (SDM), Password = NRP (SDM).
     */
    public function run(): void
    {
        app(SdmModuleAccountSyncService::class)->syncAll();
    }
}
