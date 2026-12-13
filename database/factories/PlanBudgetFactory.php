<?php

namespace Database\Factories;

use App\Models\PlanBudget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanBudget>
 */
class PlanBudgetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'month' => today()->startOfMonth()->subMonth()->toDateString(),
            'capital' => 50000,
            'categories' => [],
            'projects' => [],
        ];
    }
}
