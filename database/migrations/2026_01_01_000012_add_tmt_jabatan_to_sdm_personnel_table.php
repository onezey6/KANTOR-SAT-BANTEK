<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sdm_personnel', function (Blueprint $table): void {
            $table->date('tmt_jabatan')->nullable()->after('position');
            $table->text('base_position')->nullable()->after('tmt_jabatan');
        });
    }

    public function down(): void
    {
        Schema::table('sdm_personnel', function (Blueprint $table): void {
            $table->dropColumn(['tmt_jabatan', 'base_position']);
        });
    }
};
