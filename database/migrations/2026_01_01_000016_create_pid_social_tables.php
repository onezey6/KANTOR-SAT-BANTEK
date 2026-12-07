<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pid_social_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('platform', 30)->index(); // tiktok | instagram | whatsapp | youtube | facebook | x
            $table->string('account_name', 120);
            $table->string('handle', 120);
            $table->string('status', 30)->default('siap'); // siap | perlu_api | nonaktif
            $table->text('api_token')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'platform']);
        });

        Schema::create('pid_social_posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pid_content_id')->nullable()->constrained('pid_contents')->nullOnDelete();
            $table->foreignId('social_account_id')->nullable()->constrained('pid_social_accounts')->nullOnDelete();
            $table->string('platform', 30)->index();
            $table->text('caption');
            $table->text('hashtags')->nullable();
            $table->string('status', 30)->default('siap_upload'); // draft | siap_upload | terpublikasi
            $table->string('post_url', 255)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pid_social_posts');
        Schema::dropIfExists('pid_social_accounts');
    }
};
