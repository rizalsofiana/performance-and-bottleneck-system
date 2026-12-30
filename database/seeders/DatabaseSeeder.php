<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\KpiTarget;
use App\Models\PerformanceReview;
use App\Models\Task;
use App\Models\TaskBlocker;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Membuat 3 akun demo RBAC (director, hr_hod, staff) beserta data tugas
     * dummy lintas department agar dashboard dan grafik langsung terisi,
     * serta data pendukung menu Evaluasi Kinerja (kpi_targets,
     * performance_reviews) dan hambatan tugas (task_blockers).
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

        // Karyawan & tugas tambahan lintas department agar grafik bervariasi.
        // Dibuat lebih dulu agar backfill department_id di bawah mencakup
        // seluruh data sekaligus (WithoutModelEvents menonaktifkan event
        // Employee::booted() selama seeding, jadi department_id perlu
        // disinkronkan secara eksplisit lewat syncDepartments()).
        $otherEmployees = Employee::factory()->count(12)->create();

        $this->syncDepartments();

        // Tetapkan Siti Aminah sebagai manager divisi HR agar menu
        // "departments" punya contoh manager divisi yang konsisten.
        Department::where('name', 'HR')->update(['manager_employee_id' => $hodEmployee->id]);

        User::factory()->create([
            'name' => $directorEmployee->name,
            'email' => 'director@kabayan.test',
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $hodUser = User::factory()->create([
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
        $staffOverdueTasks = Task::factory()->count(2)->overdue()->create(['employee_id' => $staffEmployee->id]);

        // Evaluasi Kinerja demo untuk staff: target KPI per periode berjalan
        // beserta hasil review dari atasan (HR HOD).
        KpiTarget::factory()->count(3)->create(['employee_id' => $staffEmployee->id]);

        PerformanceReview::factory()->create([
            'employee_id' => $staffEmployee->id,
            'reviewer_id' => $hodUser->id,
        ]);

        // Hambatan (blocker) demo pada salah satu tugas overdue staff.
        TaskBlocker::factory()->create([
            'task_id' => $staffOverdueTasks->first()->id,
            'reported_by' => $staffEmployee->id,
        ]);

        $otherEmployees->each(function (Employee $employee) {
            Task::factory()->count(2)->completed()->create(['employee_id' => $employee->id]);
            Task::factory()->count(2)->create(['employee_id' => $employee->id]);
            Task::factory()->count(1)->pending()->create(['employee_id' => $employee->id]);

            if (fake()->boolean(40)) {
                Task::factory()->overdue(fake()->numberBetween(1, 6))->create(['employee_id' => $employee->id]);
            }

            KpiTarget::factory()->count(2)->create(['employee_id' => $employee->id]);
        });
    }

    /**
     * Backfill department_id pada employees dari kolom string department,
     * sekaligus membuat baris departments yang belum ada. Dibuat eksplisit
     * (bukan mengandalkan Employee::booted()) karena trait
     * WithoutModelEvents menonaktifkan model event selama seeding.
     */
    private function syncDepartments(): void
    {
        $departmentNames = DB::table('employees')
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->pluck('department')
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique();

        foreach ($departmentNames as $name) {
            $departmentId = DB::table('departments')->where('name', $name)->value('id');

            if (! $departmentId) {
                $departmentId = DB::table('departments')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('employees')->where('department', $name)->update(['department_id' => $departmentId]);
        }
    }
}
