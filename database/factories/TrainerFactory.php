<?php

namespace Database\Factories;

use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Trainer>
 */
class TrainerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake('ar_SA')->name(),
            'name_en' => null,
            'phone' => '010'.fake()->numerify('########'),
            'specialty' => fake()->randomElement(['برمجة', 'محاسبة', 'لغة إنجليزية', 'تصميم جرافيك']),
            'user_id' => null,
            'is_active' => true,
        ];
    }
}
