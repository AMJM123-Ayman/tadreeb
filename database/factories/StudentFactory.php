<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake('ar_SA')->name(),
            'name_en' => null,
            'phone' => '01'.fake()->unique()->numerify('#########'),
            'email' => fake()->boolean(60) ? fake()->unique()->safeEmail() : null,
            'is_active' => true,
        ];
    }
}
