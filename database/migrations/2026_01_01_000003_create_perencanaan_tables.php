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
        Schema::create('ren_planning_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('fiscal_year')->index();
            $table->enum('category', [
                'Renstra',
                'Ranrenja',
                'Renja',
                'Tapkin/Perkin',
                'RKA-K/L',
                'DIPA',
                'LKIP',
                'SAKIP',
            ])->index();
            $table->string('document_number', 100)->nullable();
            $table->string('title', 200);
            $table->unsignedBigInteger('budget_ceiling')->default(0);
            $table->enum('status', ['draft', 'final', 'revisi'])->default('final');
            $table->string('file_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'fiscal_year', 'category']);
        });

        Schema::create('ren_budget_realizations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('fiscal_year')->index();
            $table->unsignedTinyInteger('month');
            $table->string('title', 200);
            $table->unsignedBigInteger('pagu_amount')->default(0);
            $table->unsignedBigInteger('realization_amount')->default(0);
            $table->enum('emonev_status', ['belum_input', 'proses_verifikasi', 'selesai'])->default('belum_input');
            $table->boolean('pasgegana_submitted')->default(false);
            $table->string('sakti_revision_code', 100)->nullable();
            $table->text('sakti_revision_notes')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'fiscal_year', 'month']);
        });

        Schema::create('ren_anev_meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('quarter', ['TW-1', 'TW-2', 'TW-3', 'TW-4', 'Insidental'])->default('TW-1')->index();
            $table->date('meeting_date')->index();
            $table->string('organizer', 120)->default('Astamarena / Srena Polri');
            $table->string('title', 200);
            $table->enum('document_type', ['Lapgunggar', 'Sprin Rapat', 'SPD', 'Nota Dinas', 'Data Dukung'])->default('Lapgunggar');
            $table->string('reference_number', 100)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('file_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'quarter']);
        });

        Schema::create('ren_budget_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('proposal_type', [
                'Usulan Alsus',
                'Usulan SAR',
                'Logistik Lapangan',
                'Latihan & Pembinaan',
                'Belanja ATK',
                'Barang Cetak',
            ])->index();
            $table->unsignedSmallInteger('fiscal_year')->default(2026);
            $table->string('title', 200);
            $table->unsignedBigInteger('proposed_amount')->default(0);
            $table->enum('priority', ['tinggi', 'sedang', 'rutin'])->default('sedang');
            $table->enum('status', ['diajukan', 'direviu', 'disetujui'])->default('diajukan');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'proposal_type']);
        });

        Schema::create('ren_monthly_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('period_label', 60)->index();
            $table->date('report_date');
            $table->string('title', 200);
            $table->enum('status', ['draft', 'terkirim_pasgegana'])->default('terkirim_pasgegana');
            $table->text('summary')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'report_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ren_monthly_reports');
        Schema::dropIfExists('ren_budget_proposals');
        Schema::dropIfExists('ren_anev_meetings');
        Schema::dropIfExists('ren_budget_realizations');
        Schema::dropIfExists('ren_planning_documents');
    }
};
