<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\Room;
use App\Models\Trainer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => 'دورة '.fake()->unique()->numberBetween(1, 9999),
            'title_en' => null,
            'type' => CourseType::Course,
            'trainer_id' => Trainer::factory(),
            'room_id' => Room::factory(),
            'fee' => '1500.00',
            'max_seats' => 20,
            'starts_on' => now()->addWeek()->toDateString(),
            'ends_on' => now()->addWeeks(9)->toDateString(),
            'status' => CourseStatus::Planned,
        ];
    }
}
