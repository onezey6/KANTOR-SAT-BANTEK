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
        if (Schema::hasTable('learning_modules')) {
            Schema::table('learning_modules', function (Blueprint $table): void {
                if (! Schema::hasColumn('learning_modules', 'bidang')) {
                    $table->string('bidang', 40)->default('Den Bang')->after('category');
                    $table->index('bidang');
                }
                if (! Schema::hasColumn('learning_modules', 'folder_name')) {
                    $table->string('folder_name', 120)->nullable()->after('bidang');
                    $table->index(['bidang', 'folder_name']);
                }
            });

            DB::table('learning_modules')
                ->whereIn('category', ['Operasional'])
                ->update(['bidang' => 'Den Bantis']);

            DB::table('learning_modules')
                ->whereIn('category', ['SOP & Prosedur', 'Pembinaan & Disiplin'])
                ->update(['bidang' => 'Peraturan']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('learning_modules')) {
            Schema::table('learning_modules', function (Blueprint $table): void {
                if (Schema::hasColumn('learning_modules', 'folder_name')) {
                    $table->dropIndex(['bidang', 'folder_name']);
                    $table->dropColumn('folder_name');
                }
                if (Schema::hasColumn('learning_modules', 'bidang')) {
                    $table->dropIndex(['bidang']);
                    $table->dropColumn('bidang');
                }
            });
        }
    }
};
