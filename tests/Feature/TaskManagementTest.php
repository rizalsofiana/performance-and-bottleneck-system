<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_tasks_page(): void
    {
        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_director_can_view_and_filter_all_tasks(): void
    {
        $itEmployee = Employee::factory()->create(['department' => 'IT']);
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);

        Task::factory()->create([
            'title' => 'Integrasi API Payment',
            'employee_id' => $itEmployee->id,
            'status' => 'in_progress',
        ]);
        Task::factory()->create([
            'title' => 'Rekap Absensi Bulanan',
            'employee_id' => $hrEmployee->id,
            'status' => 'overdue',
        ]);

        $directorEmployee = Employee::factory()->create(['department' => 'Direksi']);
        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $this->actingAs($director)
            ->get('/tasks?department=IT&status=in_progress')
            ->assertOk()
            ->assertSee('Integrasi API Payment')
            ->assertDontSee('Rekap Absensi Bulanan');
    }

    public function test_director_can_create_edit_and_delete_task(): void
    {
        $employee = Employee::factory()->create(['department' => 'IT', 'status' => 'active']);
        $directorEmployee = Employee::factory()->create(['department' => 'Direksi']);
        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        // Create (task_code kosong -> auto-generate)
        $this->actingAs($director)
            ->post('/tasks', [
                'title' => 'Audit Server Produksi',
                'project_name' => 'Infra 2026',
                'employee_id' => $employee->id,
                'assigned_date' => now()->toDateString(),
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => 'pending',
                'description' => 'Cek log dan kapasitas disk.',
            ])
            ->assertRedirect('/tasks');

        $task = Task::query()->where('title', 'Audit Server Produksi')->firstOrFail();
        $this->assertNotNull($task->task_code);
        $this->assertNull($task->completion_date);

        // Update ke completed -> otomatis isi completion_date
        $this->actingAs($director)
            ->put("/tasks/{$task->id}", [
                'task_code' => $task->task_code,
                'title' => 'Audit Server Produksi Selesai',
                'project_name' => 'Infra 2026',
                'employee_id' => $employee->id,
                'assigned_date' => now()->toDateString(),
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => 'completed',
            ])
            ->assertRedirect('/tasks');

        $task->refresh();
        $this->assertSame('Audit Server Produksi Selesai', $task->title);
        $this->assertSame('completed', $task->status);
        $this->assertNotNull($task->completion_date);

        // Delete
        $this->actingAs($director)
            ->delete("/tasks/{$task->id}")
            ->assertRedirect('/tasks');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_hr_hod_cannot_manage_tasks_from_other_department(): void
    {
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);
        $itEmployee = Employee::factory()->create(['department' => 'IT']);
        $itTask = Task::factory()->create(['employee_id' => $itEmployee->id]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hrEmployee->id,
        ]);

        // Tidak boleh membuat tugas untuk karyawan departemen lain
        $this->actingAs($hod)
            ->post('/tasks', [
                'title' => 'Tugas Lintas Divisi',
                'employee_id' => $itEmployee->id,
                'assigned_date' => now()->toDateString(),
                'due_date' => now()->addDays(3)->toDateString(),
            ])
            ->assertSessionHasErrors('employee_id');

        // Tidak boleh edit atau hapus tugas departemen lain
        $this->actingAs($hod)->get("/tasks/{$itTask->id}/edit")->assertForbidden();
        $this->actingAs($hod)->delete("/tasks/{$itTask->id}")->assertForbidden();
    }

    public function test_staff_can_update_own_task_status_but_cannot_manage_others(): void
    {
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $otherEmployee = Employee::factory()->create(['department' => 'IT']);

        $ownTask = Task::factory()->create([
            'employee_id' => $staffEmployee->id,
            'status' => 'in_progress',
            'completion_date' => null,
        ]);
        $otherTask = Task::factory()->create([
            'employee_id' => $otherEmployee->id,
            'status' => 'pending',
        ]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        // Staff tidak boleh akses halaman create
        $this->actingAs($staff)->get('/tasks/create')->assertForbidden();

        // Staff boleh ubah status tugas miliknya sendiri -> completion_date terisi otomatis
        $this->actingAs($staff)
            ->patch("/tasks/{$ownTask->id}/status", ['status' => 'completed'])
            ->assertRedirect();

        $ownTask->refresh();
        $this->assertSame('completed', $ownTask->status);
        $this->assertNotNull($ownTask->completion_date);

        // Staff tidak boleh ubah status tugas milik orang lain
        $this->actingAs($staff)
            ->patch("/tasks/{$otherTask->id}/status", ['status' => 'completed'])
            ->assertForbidden();
    }

    public function test_sync_overdue_command_marks_past_due_tasks_as_overdue(): void
    {
        $employee = Employee::factory()->create();

        $pastPending = Task::factory()->create([
            'employee_id' => $employee->id,
            'due_date' => now()->subDays(2)->toDateString(),
            'status' => 'pending',
        ]);
        $pastCompleted = Task::factory()->create([
            'employee_id' => $employee->id,
            'due_date' => now()->subDays(2)->toDateString(),
            'status' => 'completed',
            'completion_date' => now()->subDays(3)->toDateString(),
        ]);
        $futureTask = Task::factory()->create([
            'employee_id' => $employee->id,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'in_progress',
        ]);

        $this->artisan('tasks:sync-overdue')->assertSuccessful();

        $this->assertSame('overdue', $pastPending->fresh()->status);
        $this->assertSame('completed', $pastCompleted->fresh()->status);
        $this->assertSame('in_progress', $futureTask->fresh()->status);
    }
}
