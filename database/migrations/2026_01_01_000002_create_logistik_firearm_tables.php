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
        Schema::create('log_firearms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('serial_number', 80)->unique();
            $table->string('firearm_type', 120);
            $table->string('caliber', 40);
            $table->enum('condition', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik')->index();
            $table->enum('status', ['di_gudang', 'dipakai_piket', 'perawatan'])->default('di_gudang')->index();
            $table->unsignedInteger('ammo_stock')->default(0);
            $table->string('rack_location', 80)->nullable();
            $table->timestamp('last_cleaned_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
        });

        Schema::create('log_firearm_piket_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('log_firearm_id')->constrained('log_firearms')->cascadeOnDelete();
            $table->foreignId('handled_by')->constrained('users')->restrictOnDelete();
            $table->string('borrower_name', 120);
            $table->string('borrower_nrp', 40);
            $table->string('borrower_rank', 60);
            $table->string('duty_post', 120);
            $table->unsignedInteger('ammo_out')->default(0);
            $table->unsignedInteger('ammo_returned')->nullable();
            $table->timestamp('checked_out_at')->useCurrent();
            $table->timestamp('returned_at')->nullable()->index();
            $table->string('return_condition', 80)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'returned_at']);
        });

        Schema::create('log_firearm_permits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('log_firearm_id')->nullable()->constrained('log_firearms')->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->enum('permit_type', ['SIMSA', 'Pinjam Pakai', 'Sprin Senpi'])->default('SIMSA');
            $table->string('permit_number', 100);
            $table->string('holder_name', 120);
            $table->string('holder_nrp', 40);
            $table->string('holder_rank', 60);
            $table->date('issued_date');
            $table->date('expired_date')->index();
            $table->string('scan_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'expired_date']);
        });

        Schema::create('log_firearm_stock_checks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('checked_by')->constrained('users')->restrictOnDelete();
            $table->date('check_date')->index();
            $table->unsignedInteger('total_registered');
            $table->unsignedInteger('in_vault_count');
            $table->unsignedInteger('on_duty_count');
            $table->unsignedInteger('damaged_count')->default(0);
            $table->unsignedInteger('ammo_physical_count')->default(0);
            $table->boolean('lock_seal_ok')->default(true);
            $table->boolean('cctv_alarm_ok')->default(true);
            $table->boolean('humidity_ok')->default(true);
            $table->text('findings')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'check_date']);
        });

        Schema::create('log_firearm_cleanings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('log_firearm_id')->constrained('log_firearms')->cascadeOnDelete();
            $table->foreignId('cleaned_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('cleaned_at')->useCurrent()->index();
            $table->string('technician_name', 120);
            $table->string('maintenance_type', 100);
            $table->enum('condition_after', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'cleaned_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_firearm_cleanings');
        Schema::dropIfExists('log_firearm_stock_checks');
        Schema::dropIfExists('log_firearm_permits');
        Schema::dropIfExists('log_firearm_piket_logs');
        Schema::dropIfExists('log_firearms');
    }
};
