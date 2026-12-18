<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MitigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_mitigation_center(): void
    {
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        $this->actingAs($staff)->get('/mitigation')->assertForbidden();
    }

    public function test_hr_hod_can_reassign_pic_within_department_and_trigger_n8n_webhook(): void
    {
        Http::fake();
        config(['services.n8n.reassign_webhook_url' => 'http://localhost:5678/webhook/reassign']);

        $hodEmployee = Employee::factory()->create(['department' => 'IT', 'status' => 'active']);
        $oldPic = Employee::factory()->create(['department' => 'IT', 'status' => 'active', 'name' => 'Budi Lama']);
        $newPic = Employee::factory()->create([
            'department' => 'IT',
            'status' => 'active',
            'name' => 'Rina Baru',
            'telegram_chat_id' => '555666777',
        ]);

        $task = Task::factory()->overdue(3)->create([
            'employee_id' => $oldPic->id,
            'title' => 'Integrasi Payment Gateway',
        ]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hodEmployee->id,
        ]);

        $newDueDate = now()->addDays(4)->toDateString();

        $this->actingAs($hod)
            ->post("/mitigation/tasks/{$task->id}/reassign", [
                'new_employee_id' => $newPic->id,
                'reason' => 'PIC lama sedang overload 5 tugas sekaligus',
                'new_due_date' => $newDueDate,
            ])
            ->assertRedirect('/mitigation');

        $task->refresh();
        $this->assertSame($newPic->id, $task->employee_id);
        $this->assertSame('in_progress', $task->status);
        $this->assertSame($newDueDate, $task->due_date->toDateString());

        $this->assertDatabaseHas('bottleneck_logs', [
            'task_id' => $task->id,
            'escalation_level' => 'warning_sent',
            'channel_used' => 'Reassign PIC',
        ]);

        Http::assertSent(function ($request) use ($task) {
            return $request->url() === 'http://localhost:5678/webhook/reassign'
                && $request['task_id'] === $task->id
                && $request['new_pic_telegram_chat_id'] === '555666777';
        });
    }

    public function test_hr_hod_cannot_reassign_cross_department_or_resolve_escalation(): void
    {
        $hrEmployee = Employee::factory()->create(['department' => 'HR', 'status' => 'active']);
        $itEmployeeA = Employee::factory()->create(['department' => 'IT', 'status' => 'active']);
        $itEmployeeB = Employee::factory()->create(['department' => 'IT', 'status' => 'active']);

        $itTask = Task::factory()->overdue(2)->create(['employee_id' => $itEmployeeA->id]);
        $hrTask = Task::factory()->overdue(2)->create(['employee_id' => $hrEmployee->id]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hrEmployee->id,
        ]);

        // Tidak boleh reassign tugas departemen lain
        $this->actingAs($hod)
            ->post("/mitigation/tasks/{$itTask->id}/reassign", [
                'new_employee_id' => $itEmployeeB->id,
                'reason' => 'Mencoba akses lintas divisi',
            ])
            ->assertForbidden();

        // Tidak boleh resolve (otorisasi khusus director)
        $this->actingAs($hod)
            ->post("/mitigation/tasks/{$hrTask->id}/resolve", [
                'action' => 'keep_in_progress',
                'resolution_note' => 'Mencoba resolve tanpa hak direktur',
            ])
            ->assertForbidden();
    }

    public function test_director_can_authorize_and_resolve_critical_escalation(): void
    {
        $directorEmployee = Employee::factory()->create(['department' => 'Direksi', 'status' => 'active']);
        $itEmployee = Employee::factory()->create(['department' => 'IT', 'status' => 'active']);
        $task = Task::factory()->overdue(5)->create(['employee_id' => $itEmployee->id]);

        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $this->actingAs($director)->get('/mitigation')->assertOk()->assertSee($task->title);

        $this->actingAs($director)
            ->post("/mitigation/tasks/{$task->id}/resolve", [
                'action' => 'mark_completed',
                'resolution_note' => 'Sudah diselesaikan bersama vendor eksternal.',
            ])
            ->assertRedirect('/mitigation');

        $task->refresh();
        $this->assertSame('completed', $task->status);
        $this->assertNotNull($task->completion_date);

        $this->assertDatabaseHas('bottleneck_logs', [
            'task_id' => $task->id,
            'escalation_level' => 'resolved',
            'channel_used' => 'Director Override',
        ]);
    }
}
