<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Membuat 3 akun demo RBAC (director, hr_hod, staff) beserta data tugas
     * dummy lintas department agar dashboard dan grafik langsung terisi.
     */
    public function run(): void
    {
        $directorEmployee = Employee::factory()->create([
            'nik' => 'EMP-00001',
            'name' => 'Budi Santoso',
            'department' => 'Direksi',
            'position' => 'Direktur Utama',
            'email' => 'director@kabayan.test',
        ]);

        $hodEmployee = Employee::factory()->create([
            'nik' => 'EMP-00002',
            'name' => 'Siti Aminah',
            'department' => 'HR',
            'position' => 'HR Head of Department',
            'email' => 'hrhod@kabayan.test',
        ]);

        $staffEmployee = Employee::factory()->create([
            'nik' => 'EMP-00003',
            'name' => 'Agus Wijaya',
            'department' => 'IT',
            'position' => 'Staff IT',
            'email' => 'staff@kabayan.test',
        ]);

        User::factory()->create([
            'name' => $directorEmployee->name,
            'email' => 'director@kabayan.test',
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        User::factory()->create([
            'name' => $hodEmployee->name,
            'email' => 'hrhod@kabayan.test',
            'role' => 'hr_hod',
            'employee_id' => $hodEmployee->id,
        ]);

        User::factory()->create([
            'name' => $staffEmployee->name,
            'email' => 'staff@kabayan.test',
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        // Tugas milik staff demo: campuran status agar dashboard staff terisi
        Task::factory()->count(3)->completed()->create(['employee_id' => $staffEmployee->id]);
        Task::factory()->count(2)->create(['employee_id' => $staffEmployee->id]);
        Task::factory()->count(2)->overdue()->create(['employee_id' => $staffEmployee->id]);

        // Karyawan & tugas tambahan lintas department agar grafik bervariasi
        Employee::factory()
            ->count(12)
            ->create()
            ->each(function (Employee $employee) {
                Task::factory()->count(2)->completed()->create(['employee_id' => $employee->id]);
                Task::factory()->count(2)->create(['employee_id' => $employee->id]);
                Task::factory()->count(1)->pending()->create(['employee_id' => $employee->id]);

                if (fake()->boolean(40)) {
                    Task::factory()->overdue(fake()->numberBetween(1, 6))->create(['employee_id' => $employee->id]);
                }
            });
    }
}
