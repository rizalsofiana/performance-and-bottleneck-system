<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_director_sees_tasks_from_all_departments(): void
    {
        $itEmployee = Employee::factory()->create(['department' => 'IT']);
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);

        Task::factory()->overdue()->create(['employee_id' => $itEmployee->id]);
        Task::factory()->overdue()->create(['employee_id' => $hrEmployee->id]);

        $directorEmployee = Employee::factory()->create(['department' => 'Direksi']);
        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $response = $this->actingAs($director)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('totalTasks', 2);
    }

    public function test_staff_only_sees_own_tasks(): void
    {
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $otherEmployee = Employee::factory()->create(['department' => 'IT']);

        Task::factory()->create(['employee_id' => $staffEmployee->id]);
        Task::factory()->create(['employee_id' => $otherEmployee->id]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        $response = $this->actingAs($staff)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('totalTasks', 1);
    }

    public function test_hr_hod_only_sees_own_department_tasks(): void
    {
        $hrEmployeeA = Employee::factory()->create(['department' => 'HR']);
        $hrEmployeeB = Employee::factory()->create(['department' => 'HR']);
        $itEmployee = Employee::factory()->create(['department' => 'IT']);

        Task::factory()->create(['employee_id' => $hrEmployeeA->id]);
        Task::factory()->create(['employee_id' => $hrEmployeeB->id]);
        Task::factory()->create(['employee_id' => $itEmployee->id]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hrEmployeeA->id,
        ]);

        $response = $this->actingAs($hod)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('totalTasks', 2);
    }
}
