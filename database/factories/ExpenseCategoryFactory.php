<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseCategory>
 */
class ExpenseCategoryFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9999);

        return [
            'name' => 'بند '.$number,
            'name_en' => 'Item '.$number,
            'is_active' => true,
        ];
    }
}
