<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomActivity>
 */
class RoomActivityFactory extends Factory
{
    protected $model = RoomActivity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'created_by' => User::factory(),
            'title' => 'Giat '.fake()->sentence(3),
            'activity_date' => now()->toDateString(),
            'location' => 'Mako Satuan Bantek',
            'status' => fake()->randomElement(['planned', 'ongoing', 'done']),
            'notes' => fake()->sentence(),
            'photo_path' => null,
        ];
    }
}
