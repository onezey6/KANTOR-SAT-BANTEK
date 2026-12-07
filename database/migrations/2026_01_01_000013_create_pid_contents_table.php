<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pid_contents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 50)->index(); // dokumentasi | rilis_media | informasi_publik | permohonan_info | umum
            $table->string('title', 200);
            $table->date('event_date')->nullable()->index();
            $table->string('location', 160)->nullable();
            $table->string('pic_name', 120)->nullable();
            $table->string('media_type', 40)->default('foto'); // foto | video | dokumen | lainnya
            $table->string('status', 40)->default('terverifikasi'); // draft | terverifikasi | publik | arsip
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pid_contents');
    }
};
