<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_personnel', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('nama', 160);
            $table->string('pangkat', 60)->index();
            $table->string('nrp', 40)->index();
            $table->string('jabatan', 250)->nullable();
            $table->string('penugasan', 200)->nullable();
            $table->string('source_group', 120)->nullable();
            $table->date('tmt_jabatan')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'nrp']);
            $table->index(['room_id', 'pangkat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_personnel');
    }
};
