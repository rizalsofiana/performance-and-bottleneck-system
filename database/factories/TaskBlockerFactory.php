<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Task;
use App\Models\TaskBlocker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskBlocker>
 */
class TaskBlockerFactory extends Factory
{
    protected $model = TaskBlocker::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'reported_by' => Employee::factory(),
            'blocker_category' => fake()->randomElement(['resource', 'dependency', 'technical', 'approval', 'external', 'other']),
            'reason' => fake()->sentence(12),
            'action_plan' => fake()->sentence(10),
            'status' => 'open',
            'resolved_at' => null,
        ];
    }

    /**
     * Hambatan yang sudah resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);
    }
}
