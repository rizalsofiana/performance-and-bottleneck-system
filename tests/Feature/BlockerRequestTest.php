<?php

namespace Tests\Feature;

use App\Models\BlockerRequest;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlockerRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_submit_blocker_with_evidence_and_download_it(): void
    {
        Storage::fake('local');

        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $task = Task::factory()->overdue(2)->create(['employee_id' => $staffEmployee->id]);
        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        $evidence = UploadedFile::fake()->create('error-log.pdf', 100, 'application/pdf');
        $proposedDate = now()->addDays(4)->toDateString();

        $this->actingAs($staff)
            ->post('/blockers', [
                'task_id' => $task->id,
                'category' => 'overload',
                'root_cause' => 'Saat ini sedang menangani 5 tugas prioritas bersamaan sehingga butuh penyesuaian SLA.',
                'estimated_delay_days' => 3,
                'proposed_due_date' => $proposedDate,
                'related_party' => 'Tim Backend',
                'evidence' => $evidence,
            ])
            ->assertRedirect('/blockers');

        $blocker = BlockerRequest::query()->firstOrFail();
        $this->assertSame('pending', $blocker->status);
        $this->assertSame('overload', $blocker->category);
        $this->assertNotNull($blocker->evidence_path);
        Storage::disk('local')->assertExists($blocker->evidence_path);

        // Staff pemilik boleh mengunduh bukti miliknya sendiri
        $this->actingAs($staff)
            ->get("/blockers/{$blocker->id}/evidence")
            ->assertOk();
    }

    public function test_staff_cannot_submit_blocker_for_other_employees_task_or_review(): void
    {
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $otherEmployee = Employee::factory()->create(['department' => 'IT']);
        $otherTask = Task::factory()->create(['employee_id' => $otherEmployee->id]);

        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        // Tidak boleh ajukan blocker untuk tugas orang lain
        $this->actingAs($staff)
            ->post('/blockers', [
                'task_id' => $otherTask->id,
                'category' => 'dependency',
                'root_cause' => 'Mencoba mengajukan blocker untuk tugas orang lain.',
                'estimated_delay_days' => 2,
                'proposed_due_date' => now()->addDays(3)->toDateString(),
            ])
            ->assertSessionHasErrors('task_id');

        $blocker = BlockerRequest::create([
            'request_code' => 'BLK-2026-TEST1',
            'task_id' => $otherTask->id,
            'employee_id' => $otherEmployee->id,
            'category' => 'dependency',
            'root_cause' => 'Menunggu API dari vendor pembayaran.',
            'estimated_delay_days' => 2,
            'proposed_due_date' => now()->addDays(3)->toDateString(),
            'status' => 'pending',
        ]);

        // Staff tidak boleh review pengajuan blocker
        $this->actingAs($staff)
            ->post("/blockers/{$blocker->id}/review", [
                'decision' => 'approved',
                'review_note' => 'Staff mencoba menyetujui sendiri.',
            ])
            ->assertForbidden();
    }

    public function test_hr_hod_approving_blocker_extends_deadline_and_logs_sla_protection(): void
    {
        $hodEmployee = Employee::factory()->create(['department' => 'IT']);
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $task = Task::factory()->overdue(2)->create(['employee_id' => $staffEmployee->id]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hodEmployee->id,
        ]);

        $proposedDate = now()->addDays(5)->toDateString();

        $blocker = BlockerRequest::create([
            'request_code' => 'BLK-2026-TEST2',
            'task_id' => $task->id,
            'employee_id' => $staffEmployee->id,
            'category' => 'infrastructure',
            'root_cause' => 'Server staging mengalami downtime selama 2 hari.',
            'estimated_delay_days' => 2,
            'proposed_due_date' => $proposedDate,
            'status' => 'pending',
        ]);

        $this->actingAs($hod)
            ->post("/blockers/{$blocker->id}/review", [
                'decision' => 'approved',
                'review_note' => 'Kendala valid, proteksi SLA disetujui.',
            ])
            ->assertRedirect('/blockers');

        $blocker->refresh();
        $task->refresh();

        $this->assertSame('approved', $blocker->status);
        $this->assertSame($hod->id, $blocker->reviewed_by);
        $this->assertSame($proposedDate, $task->due_date->toDateString());
        $this->assertSame('in_progress', $task->status);

        $this->assertDatabaseHas('bottleneck_logs', [
            'task_id' => $task->id,
            'escalation_level' => 'resolved',
            'channel_used' => 'Blocker Approved',
        ]);

        // Tidak boleh direview dua kali
        $this->actingAs($hod)
            ->post("/blockers/{$blocker->id}/review", [
                'decision' => 'rejected',
                'review_note' => 'Mencoba mengubah keputusan yang sudah final.',
            ])
            ->assertSessionHasErrors('decision');
    }

    public function test_hr_hod_cannot_review_blocker_from_other_department(): void
    {
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);
        $itEmployee = Employee::factory()->create(['department' => 'IT']);
        $itTask = Task::factory()->create(['employee_id' => $itEmployee->id]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hrEmployee->id,
        ]);

        $blocker = BlockerRequest::create([
            'request_code' => 'BLK-2026-TEST3',
            'task_id' => $itTask->id,
            'employee_id' => $itEmployee->id,
            'category' => 'approval',
            'root_cause' => 'Menunggu persetujuan arsitektur dari pimpinan IT.',
            'estimated_delay_days' => 3,
            'proposed_due_date' => now()->addDays(4)->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($hod)
            ->post("/blockers/{$blocker->id}/review", [
                'decision' => 'rejected',
                'review_note' => 'Mencoba review lintas departemen.',
            ])
            ->assertForbidden();
    }
}
