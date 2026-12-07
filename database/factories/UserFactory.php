<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => null,
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->lexify('user_??????')),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password123'),
            'role' => User::ROLE_STAF,
            'is_active' => true,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn (): array => [
            'room_id' => null,
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
    }

    public function forRoom(Room $room, string $role = User::ROLE_ADMIN_RUANG): static
    {
        return $this->state(fn (): array => [
            'room_id' => $room->id,
            'role' => $role,
        ]);
    }
}
