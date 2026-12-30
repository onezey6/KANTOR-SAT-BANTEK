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
        if (Schema::hasTable('users') && Schema::hasIndex('users', 'users_nip_unique')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique('users_nip_unique');
                $table->index('nip');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasIndex('users', 'users_nip_index')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex('users_nip_index');
            });
        }
    }
};
