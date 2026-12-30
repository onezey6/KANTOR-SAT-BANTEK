<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('rooms') && ! Schema::hasColumn('rooms', 'storage_quota_gb')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->unsignedInteger('storage_quota_gb')->default(25)->after('description');
            });
        }

        $quotas = [
            'pid' => 450,
            'logistik' => 150,
            'ops' => 100,
            'perencanaan' => 80,
            'sdm' => 70,
            'provost' => 35,
            'keuangan' => 25,
            'taud' => 25,
            'tik' => 25,
            'yanma' => 25,
        ];

        foreach ($quotas as $slug => $gb) {
            DB::table('rooms')->where('slug', $slug)->update(['storage_quota_gb' => $gb]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rooms') && Schema::hasColumn('rooms', 'storage_quota_gb')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->dropColumn('storage_quota_gb');
            });
        }
    }
};
