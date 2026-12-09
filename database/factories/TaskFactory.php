<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $assignedDate = fake()->dateTimeBetween('-30 days', '-5 days');
        $dueDate = (clone $assignedDate)->modify('+'.fake()->numberBetween(3, 14).' days');

        return [
            'task_code' => 'PRJ-'.now()->year.'-'.fake()->unique()->numberBetween(100, 9999),
            'title' => fake()->sentence(4),
            'project_name' => fake()->randomElement([
                'Portal Core Redesign',
                'HRIS Migration',
                'Mobile App Revamp',
                'Data Warehouse Setup',
            ]),
            'description' => fake()->paragraph(),
            'employee_id' => Employee::factory(),
            'assigned_date' => $assignedDate,
            'due_date' => $dueDate,
            'completion_date' => null,
            'status' => 'in_progress',
        ];
    }

    /**
     * Tugas yang sudah diselesaikan.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'completion_date' => fake()->dateTimeBetween($attributes['assigned_date'] ?? '-5 days', 'now'),
        ]);
    }

    /**
     * Tugas yang melewati deadline (overdue) sejumlah hari tertentu.
     */
    public function overdue(int $daysLate = 1): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'overdue',
            'due_date' => now()->subDays($daysLate),
            'completion_date' => null,
        ]);
    }

    /**
     * Tugas yang belum mulai dikerjakan.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'completion_date' => null,
        ]);
    }
}
