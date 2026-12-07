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
        Schema::create('log_item_custody_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('log_items')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_holder', 150)->nullable();
            $table->string('new_holder', 150)->nullable();
            $table->string('previous_deployment', 120)->nullable();
            $table->string('new_deployment', 120)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('changed_at')->useCurrent()->index();
            $table->timestamps();

            $table->index(['room_id', 'item_id', 'changed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_item_custody_logs');
    }
};
