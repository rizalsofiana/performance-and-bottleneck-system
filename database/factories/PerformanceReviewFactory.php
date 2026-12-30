<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\PerformanceReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceReview>
 */
class PerformanceReviewFactory extends Factory
{
    protected $model = PerformanceReview::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'reviewer_id' => null,
            'period_label' => now()->year.'-Q'.ceil(now()->month / 3),
            'period_start' => now()->startOfQuarter(),
            'period_end' => now()->endOfQuarter(),
            'overall_score' => fake()->randomFloat(2, 60, 100),
            'review_notes' => fake()->sentence(10),
            'status' => 'submitted',
            'reviewed_at' => now(),
        ];
    }
}
