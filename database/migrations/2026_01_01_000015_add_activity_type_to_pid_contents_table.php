<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pid_contents', function (Blueprint $table): void {
            $table->string('activity_type', 100)->nullable()->index()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('pid_contents', function (Blueprint $table): void {
            $table->dropColumn('activity_type');
        });
    }
};
