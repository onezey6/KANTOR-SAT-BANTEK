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
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('category', 80)->index();
            $table->string('file_path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('file_type', 20);
            $table->unsignedBigInteger('file_size');
            $table->enum('visibility', ['room_only', 'public_internal'])->default('room_only')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'category']);
            $table->index(['room_id', 'created_at']);
        });

        Schema::create('room_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->date('activity_date')->index();
            $table->string('location', 180)->nullable();
            $table->enum('status', ['planned', 'ongoing', 'done'])->default('planned')->index();
            $table->text('notes')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status', 'activity_date']);
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('action', 50)->index();
            $table->string('table_name', 100)->index();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->text('description');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['room_id', 'created_at']);
            $table->index(['table_name', 'record_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('room_activities');
        Schema::dropIfExists('documents');
    }
};
