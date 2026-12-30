<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\KpiTarget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KpiTarget>
 */
class KpiTargetFactory extends Factory
{
    protected $model = KpiTarget::class;

    /**
     * Cycle through distinct KPI names per batch (lihat configure()) agar
     * tidak melanggar unique constraint (employee_id, period_label, kpi_name)
     * ketika beberapa KpiTarget dibuat sekaligus untuk karyawan yang sama.
     */
    public function configure(): static
    {
        return $this->sequence(
            ['kpi_name' => 'Ketepatan waktu penyelesaian tugas'],
            ['kpi_name' => 'Kualitas hasil pekerjaan'],
            ['kpi_name' => 'Kolaborasi tim'],
            ['kpi_name' => 'Inisiatif perbaikan proses'],
        );
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $target = fake()->randomFloat(2, 70, 100);
        $achieved = fake()->randomFloat(2, 50, 100);
        $weight = fake()->randomFloat(2, 10, 40);

        return [
            'employee_id' => Employee::factory(),
            'period_label' => now()->year.'-Q'.ceil(now()->month / 3),
            'period_start' => now()->startOfQuarter(),
            'period_end' => now()->endOfQuarter(),
            'kpi_name' => 'Ketepatan waktu penyelesaian tugas',
            'weight' => $weight,
            'target_value' => $target,
            'achieved_value' => $achieved,
            'score' => round(min($achieved / $target, 1) * $weight, 2),
        ];
    }
}
