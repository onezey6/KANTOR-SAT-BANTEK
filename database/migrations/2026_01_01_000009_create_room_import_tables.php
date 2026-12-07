<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 180);
            $table->string('original_filename', 255);
            $table->string('file_type', 20);
            $table->string('target_module', 50)->default('general');
            $table->json('headers');
            $table->unsignedInteger('row_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'created_at']);
        });

        Schema::create('room_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('room_import_batches')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->unsignedInteger('row_index');
            $table->json('data');
            $table->timestamps();

            $table->index(['batch_id', 'row_index']);
            $table->index(['room_id', 'batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_import_rows');
        Schema::dropIfExists('room_import_batches');
    }
};
