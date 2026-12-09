<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nik' => 'EMP-'.fake()->unique()->numerify('#####'),
            'name' => fake()->name(),
            'department' => fake()->randomElement(['IT', 'Marketing', 'Sales', 'HR', 'Finance']),
            'position' => fake()->jobTitle(),
            'email' => fake()->unique()->safeEmail(),
            'telegram_chat_id' => fake()->numerify('############'),
            'status' => 'active',
        ];
    }

    /**
     * Status karyawan non-aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'inactive',
        ]);
    }
}
