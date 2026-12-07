<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('log_items', function (Blueprint $table): void {
            $table->string('weapon_group', 80)->nullable()->after('model')->index();
            $table->string('holder_name', 120)->nullable()->after('registration_number')->index();
            $table->string('holder_rank', 60)->nullable()->after('holder_name');
            $table->string('holder_nrp', 40)->nullable()->after('holder_rank')->index();
            $table->string('holder_unit', 60)->nullable()->after('holder_nrp');
            $table->string('deployment_status', 120)->nullable()->after('holder_unit')->index();
            $table->string('inspection_note', 160)->nullable()->after('deployment_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('log_items', function (Blueprint $table): void {
            $table->dropIndex(['weapon_group']);
            $table->dropIndex(['holder_name']);
            $table->dropIndex(['holder_nrp']);
            $table->dropIndex(['deployment_status']);
            $table->dropColumn([
                'weapon_group',
                'holder_name',
                'holder_rank',
                'holder_nrp',
                'holder_unit',
                'deployment_status',
                'inspection_note',
            ]);
        });
    }
};
