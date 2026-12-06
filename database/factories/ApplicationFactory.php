<?php

namespace Database\Factories;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake('ar_SA')->name(),
            'phone' => '01'.fake()->unique()->numerify('#########'),
            'email' => null,
            'course_id' => null,
            'source' => fake()->randomElement(ApplicationSource::cases()),
            'status' => ApplicationStatus::New,
        ];
    }
}
