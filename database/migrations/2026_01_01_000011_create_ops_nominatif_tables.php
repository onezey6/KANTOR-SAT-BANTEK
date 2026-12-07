<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ops_nominatif_personnel', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->unsignedInteger('no_global')->default(1);
            $table->unsignedInteger('no_sub')->default(1);
            $table->string('kelompok_penugasan', 140)->index();
            $table->string('nama', 160);
            $table->string('pangkat', 60)->index();
            $table->string('nrp', 40)->index();
            $table->string('jabatan_struktural', 220)->nullable();
            $table->string('penugasan', 220)->nullable();
            $table->string('keterangan', 180)->nullable();
            $table->date('tanggal_nominatif')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'no_global']);
        });

        Schema::create('ops_gunkuat_recaps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('kode', 10)->nullable();
            $table->string('rincian', 200);
            $table->unsignedInteger('jumlah')->default(0);
            $table->unsignedInteger('anggota')->default(0);
            $table->unsignedInteger('pns')->default(0);
            $table->boolean('is_header')->default(false);
            $table->date('tanggal_rekap')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ops_gunkuat_recaps');
        Schema::dropIfExists('ops_nominatif_personnel');
    }
};
