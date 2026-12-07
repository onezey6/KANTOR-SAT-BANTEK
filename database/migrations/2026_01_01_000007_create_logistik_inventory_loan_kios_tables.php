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
        Schema::create('log_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->boolean('is_serialized')->default(true);
            $table->boolean('needs_maintenance')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'code']);
        });

        Schema::create('log_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);
            $table->enum('type', ['gudang', 'garasi', 'ruang', 'luar'])->default('gudang');
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_restricted')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'code']);
        });

        Schema::create('log_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('log_categories')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('log_locations')->nullOnDelete();
            $table->string('code', 40);
            $table->string('barcode', 60);
            $table->string('name', 180);
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('registration_number', 100)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('acquisition_date')->nullable();
            $table->unsignedBigInteger('acquisition_price')->default(0);
            $table->enum('condition', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])->default('baik')->index();
            $table->enum('status', ['tersedia', 'dipinjam', 'diservis', 'dihapuskan'])->default('tersedia')->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('min_quantity')->default(1);
            $table->string('image_path', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['room_id', 'code']);
            $table->unique(['room_id', 'barcode']);
            $table->index(['room_id', 'status', 'condition']);
        });

        Schema::create('log_item_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('log_items')->cascadeOnDelete();
            $table->string('path', 255);
            $table->string('caption', 200)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('log_loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('code', 40);
            $table->enum('loan_type', ['pinjam_pakai', 'piket_shift', 'operasional'])->default('pinjam_pakai')->index();
            $table->foreignId('borrower_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('destination', 160)->nullable();
            $table->text('purpose');
            $table->date('start_date');
            $table->date('due_date')->index();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'dipinjam', 'selesai', 'terlambat', 'dibatalkan'])
                ->default('diajukan')
                ->index();
            $table->text('rejected_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['room_id', 'code']);
            $table->index(['room_id', 'status', 'due_date']);
        });

        Schema::create('log_loan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('log_loans')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('log_items')->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->unsignedInteger('qty_returned')->default(0);
            $table->enum('condition_out', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])->nullable();
            $table->enum('condition_in', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])->nullable();
            $table->text('damage_note')->nullable();
            $table->timestamps();
        });

        Schema::create('log_loan_item_accessories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_item_id')->constrained('log_loan_items')->cascadeOnDelete();
            $table->string('name', 120);
            $table->unsignedInteger('qty_out')->default(1);
            $table->unsignedInteger('qty_in')->default(0);
            $table->timestamps();
        });

        Schema::create('log_ba_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->enum('type', ['pinjam_pakai', 'serah_terima', 'pengembalian'])->index();
            $table->string('number', 80);
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedInteger('sequence');
            $table->foreignId('loan_id')->constrained('log_loans')->cascadeOnDelete();
            $table->foreignId('subject_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->date('valid_until')->nullable();
            $table->enum('status', ['draft', 'terbit', 'ditandatangani', 'dibatalkan'])->default('terbit');
            $table->json('content_snapshot')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->string('signed_copy_path', 255)->nullable();
            $table->uuid('verification_code')->unique();
            $table->timestamps();

            $table->unique(['room_id', 'number']);
        });

        Schema::create('log_document_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('type', 40);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['room_id', 'type', 'year']);
        });

        Schema::create('log_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('key', 80);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'key']);
        });

        Schema::create('log_kios_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('name', 120);
            $table->enum('direction', ['keluar', 'masuk'])->index();
            $table->string('token', 64)->unique();
            $table->foreignId('location_id')->nullable()->constrained('log_locations')->nullOnDelete();
            $table->string('camera_device_id', 180)->nullable();
            $table->string('camera_label', 180)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('log_piket_shifts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->enum('status', ['buka', 'tutup'])->default('buka')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('log_gate_scans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('piket_shift_id')->constrained('log_piket_shifts')->cascadeOnDelete();
            $table->foreignId('kios_device_id')->constrained('log_kios_devices')->cascadeOnDelete();
            $table->foreignId('operator_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('loan_id')->nullable()->constrained('log_loans')->nullOnDelete();
            $table->foreignId('loan_item_id')->nullable()->constrained('log_loan_items')->nullOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('log_items')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('log_ba_documents')->nullOnDelete();
            $table->enum('direction', ['keluar', 'masuk']);
            $table->enum('kind', ['kartu', 'dokumen', 'barang', 'wajah', 'tolak']);
            $table->enum('result', ['ok', 'peringatan', 'gagal']);
            $table->string('raw_code', 100);
            $table->string('message', 255)->nullable();
            $table->enum('face_result', ['match', 'mismatch', 'unknown', 'unenrolled', 'override'])->nullable();
            $table->decimal('face_distance', 7, 4)->nullable();
            $table->decimal('face_score', 5, 2)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('photo_sha256', 64)->nullable();
            $table->string('photo_mime', 40)->nullable();
            $table->unsignedInteger('photo_bytes')->nullable();
            $table->timestamp('scanned_at')->index();
            $table->timestamps();

            $table->index(['room_id', 'scanned_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('log_gate_scans');
        Schema::dropIfExists('log_piket_shifts');
        Schema::dropIfExists('log_kios_devices');
        Schema::dropIfExists('log_settings');
        Schema::dropIfExists('log_document_sequences');
        Schema::dropIfExists('log_ba_documents');
        Schema::dropIfExists('log_loan_item_accessories');
        Schema::dropIfExists('log_loan_items');
        Schema::dropIfExists('log_loans');
        Schema::dropIfExists('log_item_photos');
        Schema::dropIfExists('log_items');
        Schema::dropIfExists('log_locations');
        Schema::dropIfExists('log_categories');
    }
};
