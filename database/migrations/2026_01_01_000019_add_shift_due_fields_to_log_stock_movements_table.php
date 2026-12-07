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
        Schema::table('log_stock_movements', function (Blueprint $table): void {
            $table->string('shift_label', 60)->nullable()->after('notes');
            $table->timestamp('shift_due_at')->nullable()->after('shift_label')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('log_stock_movements', function (Blueprint $table): void {
            $table->dropIndex(['shift_due_at']);
            $table->dropColumn(['shift_label', 'shift_due_at']);
        });
    }
};
