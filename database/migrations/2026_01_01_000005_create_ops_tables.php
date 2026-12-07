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
        Schema::create('ops_operational_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('report_type', [
                'Laporan Harian',
                'Laporan Mingguan',
                'Laporan Bulanan',
                'Hasil Pelaksanaan Tugas',
                'Situasi & Kondisi',
                'Kejadian Tertentu',
                'Dokumentasi Kegiatan',
                'Data Staf / Personel',
            ])->index();
            $table->date('report_date')->index();
            $table->string('title', 200);
            $table->string('submitted_by_staff', 120)->nullable();
            $table->enum('completeness_status', ['belum_diperiksa', 'lengkap', 'perlu_revisi'])->default('belum_diperiksa')->index();
            $table->text('content_summary');
            $table->string('file_path', 255)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'report_type', 'report_date']);
        });

        Schema::create('ops_file_uploads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->enum('file_category', [
                'Laporan Kegiatan',
                'Dokumen Administrasi',
                'Surat Perintah / Tugas',
                'Dokumentasi Kegiatan',
                'Foto Kegiatan',
                'Data Personel',
                'Laporan Harian/Mingguan/Bulanan',
                'Hasil Pelaksanaan Tugas',
            ])->index();
            $table->date('document_date')->index();
            $table->string('title', 200);
            $table->string('personnel_source', 120)->nullable();
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->string('file_type', 20);
            $table->unsignedBigInteger('file_size');
            $table->boolean('is_verified_stored')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'file_category', 'document_date']);
        });

        Schema::create('ops_admin_letters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('letter_type', [
                'Surat Perintah',
                'Surat Masuk',
                'Surat Keluar',
                'Dokumen Resmi',
            ])->index();
            $table->string('letter_number', 120);
            $table->date('letter_date')->index();
            $table->string('activity_type', 100)->index();
            $table->string('counterparty', 150)->nullable();
            $table->string('subject', 200);
            $table->enum('completeness_status', ['draft', 'diperiksa', 'lengkap_terarsip'])->default('diperiksa');
            $table->text('summary')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'letter_type', 'letter_date']);
        });

        Schema::create('ops_media_documentations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->date('activity_date')->index();
            $table->enum('media_type', [
                'Foto Kegiatan',
                'Video Kegiatan',
                'Paket Dokumentasi PDF',
                'Presentasi PowerPoint',
            ])->index();
            $table->string('title', 200);
            $table->string('location', 150)->nullable();
            $table->string('file_path', 255);
            $table->string('original_name', 255);
            $table->string('file_type', 20);
            $table->unsignedBigInteger('file_size');
            $table->enum('dispatch_status', ['belum_dikirim', 'terkirim_pimpinan'])->default('belum_dikirim')->index();
            $table->string('leader_recipient', 120)->nullable();
            $table->timestamp('sent_to_leader_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'activity_date', 'media_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ops_media_documentations');
        Schema::dropIfExists('ops_admin_letters');
        Schema::dropIfExists('ops_file_uploads');
        Schema::dropIfExists('ops_operational_reports');
    }
};
