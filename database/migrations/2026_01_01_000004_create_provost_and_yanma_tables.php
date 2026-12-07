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
        Schema::create('provost_abk_archives', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('month')->index();
            $table->string('title', 200);
            $table->unsignedInteger('member_count')->default(0);
            $table->string('file_path', 255);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'year', 'month']);
        });

        Schema::create('provost_attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('month')->index();
            $table->string('member_name', 120);
            $table->string('member_nrp', 40);
            $table->string('rank', 60);
            $table->unsignedTinyInteger('present_days')->default(22);
            $table->unsignedTinyInteger('leave_days')->default(0);
            $table->unsignedTinyInteger('sick_days')->default(0);
            $table->unsignedTinyInteger('absent_days')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'year', 'month']);
        });

        Schema::create('provost_discipline_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('note_date')->index();
            $table->string('member_name', 120);
            $table->string('member_nrp', 40);
            $table->string('rank', 60);
            $table->enum('category', [
                'Pengawasan Apel',
                'Kerapihan Sikap Tampang',
                'Pengingat Disiplin',
                'Konseling Preventif',
            ])->default('Pengingat Disiplin');
            $table->text('summary');
            $table->enum('follow_up_status', ['terpantau_baik', 'pembinaan_lanjut'])->default('terpantau_baik');
            $table->timestamps();

            $table->index(['room_id', 'note_date']);
        });

        Schema::create('yanma_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('vehicle_plate', 40)->index();
            $table->string('vehicle_name', 120);
            $table->enum('vehicle_type', ['Roda 2', 'Roda 4', 'Bus/Truk Angkutan'])->default('Roda 4');
            $table->enum('service_purpose', ['Angkutan Personel', 'Angkutan Pejabat', 'Operasional Yanma'])->default('Angkutan Personel');
            $table->string('driver_name', 120)->nullable();
            $table->enum('condition_status', ['siap', 'servis_berkala', 'perbaikan'])->default('siap')->index();
            $table->date('last_maintenance_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'condition_status']);
        });

        Schema::create('yanma_facilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('category', [
                'Pemeliharaan Gedung',
                'Halaman & Lingkungan',
                'Sarpras Markas',
                'Pemondokan / Mess Dinas',
            ])->index();
            $table->string('facility_name', 160);
            $table->string('location_block', 120)->nullable();
            $table->string('occupant_or_pic', 120)->nullable();
            $table->enum('status', ['baik', 'dalam_pemeliharaan', 'butuh_renovasi'])->default('baik');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'category']);
        });

        Schema::create('yanma_protocol_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('service_type', [
                'Upacara & Protokoler',
                'Penyiapan Ruang Rapat',
                'Pengawalan Protokoler',
                'Pembinaan Korsik',
            ])->index();
            $table->date('event_date')->index();
            $table->string('title', 200);
            $table->string('location', 150)->nullable();
            $table->unsignedSmallInteger('personnel_assigned')->default(4);
            $table->enum('status', ['terjadwal', 'berlangsung', 'selesai'])->default('terjadwal');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'event_date']);
        });

        Schema::create('yanma_guard_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('guard_date')->index();
            $table->enum('shift', ['Pagi 08.00-20.00', 'Malam 20.00-08.00', 'Siaga 24 Jam'])->default('Pagi 08.00-20.00');
            $table->string('commander_name', 120);
            $table->string('post_area', 150);
            $table->unsignedSmallInteger('personnel_strength')->default(6);
            $table->enum('security_situation', ['aman_terkendali', 'waspada'])->default('aman_terkendali');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'guard_date']);
        });

        Schema::create('yanma_general_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('request_date')->index();
            $table->enum('category', [
                'Kebutuhan Umum Markas',
                'Dukungan Logistik Internal',
                'Administrasi Internal Yanma',
            ])->default('Kebutuhan Umum Markas');
            $table->string('title', 200);
            $table->string('requester_unit', 120);
            $table->enum('status', ['diproses', 'selesai'])->default('diproses');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('yanma_general_services');
        Schema::dropIfExists('yanma_guard_logs');
        Schema::dropIfExists('yanma_protocol_events');
        Schema::dropIfExists('yanma_facilities');
        Schema::dropIfExists('yanma_vehicles');
        Schema::dropIfExists('provost_discipline_notes');
        Schema::dropIfExists('provost_attendance_records');
        Schema::dropIfExists('provost_abk_archives');
    }
};
