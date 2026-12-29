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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 160)->change();
            $table->string('role', 30)->default('staf')->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('sdm_personnel_id')
                ->nullable()
                ->unique()
                ->after('room_id')
                ->constrained('sdm_personnel')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sdm_personnel_id');
        });
    }
};
