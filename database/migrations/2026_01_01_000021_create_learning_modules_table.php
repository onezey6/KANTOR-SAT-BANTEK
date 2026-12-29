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
        Schema::create('learning_modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 80)->default('Teknis Bantek');
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('file_type', 20)->default('pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('visibility', 30)->default('all_personnel');
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_published', 'category']);
            $table->index(['room_id', 'visibility']);
        });

        Schema::create('learning_module_downloads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_module_id')->constrained('learning_modules')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('downloaded_at');

            $table->index(['learning_module_id', 'downloaded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_module_downloads');
        Schema::dropIfExists('learning_modules');
    }
};
