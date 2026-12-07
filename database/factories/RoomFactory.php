<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Ruang '.fake()->unique()->words(2, true);

        return [
            'code' => strtoupper(fake()->unique()->lexify('R???')),
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'icon' => 'shield',
            'description' => fake()->sentence(8),
            'is_active' => true,
        ];
    }
}
