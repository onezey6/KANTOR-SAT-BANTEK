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
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('logistik_role', ['admin', 'petugas_gudang', 'petugas_piket', 'pimpinan', 'peminjam'])
                ->nullable()
                ->after('role')
                ->index();
            $table->string('badge_code', 30)->nullable()->unique()->after('logistik_role');
            $table->json('face_descriptor')->nullable()->after('badge_code');
            $table->string('face_photo_path')->nullable()->after('face_descriptor');
            $table->timestamp('face_enrolled_at')->nullable()->after('face_photo_path');
            $table->string('rank_name', 50)->nullable()->after('face_enrolled_at');
            $table->string('position', 80)->nullable()->after('rank_name');
            $table->string('unit', 80)->nullable()->after('position');
            $table->string('nip', 30)->nullable()->unique()->after('unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['badge_code']);
            $table->dropUnique(['nip']);
            $table->dropIndex(['logistik_role']);
            $table->dropColumn([
                'logistik_role',
                'badge_code',
                'face_descriptor',
                'face_photo_path',
                'face_enrolled_at',
                'rank_name',
                'position',
                'unit',
                'nip',
            ]);
        });
    }
};
