<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdm_personnel', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('name', 160);
            $table->string('rank', 60)->index();
            $table->string('nrp', 40)->index();
            $table->text('position');
            $table->timestamps();

            $table->unique(['room_id', 'nrp']);
            $table->index(['room_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdm_personnel');
    }
};
