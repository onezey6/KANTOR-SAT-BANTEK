<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Document;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'uploaded_by' => User::factory(),
            'title' => 'Dokumen '.fake()->sentence(3),
            'category' => fake()->randomElement(['Surat Perintah', 'Nota Dinas', 'Laporan Bulanan', 'SOP']),
            'file_path' => 'rooms/test/'.fake()->uuid().'.pdf',
            'original_name' => 'berkas-komando.pdf',
            'file_type' => 'pdf',
            'file_size' => 102400,
            'visibility' => 'room_only',
            'notes' => fake()->sentence(),
        ];
    }
}
