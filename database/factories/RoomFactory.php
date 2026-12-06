<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999);

        return [
            'name' => 'قاعة '.$number,
            'name_en' => 'Room '.$number,
            'capacity' => fake()->numberBetween(12, 40),
            'is_active' => true,
        ];
    }
}
