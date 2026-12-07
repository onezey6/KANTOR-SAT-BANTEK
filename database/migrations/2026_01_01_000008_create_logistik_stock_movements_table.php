<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('log_item_id')->constrained('log_items')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference_no', 50)->unique();
            $table->string('movement_type', 10); // in | out
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->string('source_destination', 200)->nullable();
            $table->string('partner_name', 150)->nullable();
            $table->string('scan_method', 30)->default('scanner_device');
            $table->text('notes')->nullable();
            $table->timestamp('scanned_at');
            $table->timestamps();

            $table->index(['room_id', 'scanned_at']);
            $table->index(['room_id', 'movement_type']);
            $table->index(['log_item_id', 'scanned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_stock_movements');
    }
};
