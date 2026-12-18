<?php

namespace Tests\Feature;

use App\Models\BlockerRequest;
use App\Models\BottleneckLog;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaReportAndAuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_sla_report_or_audit_trail(): void
    {
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        $this->actingAs($staff)->get('/reports/sla')->assertForbidden();
        $this->actingAs($staff)->get('/reports/sla/export-csv')->assertForbidden();
        $this->actingAs($staff)->get('/audit-trail')->assertForbidden();
    }

    public function test_director_sees_accurate_sla_metrics_and_can_export_csv(): void
    {
        $directorEmployee = Employee::factory()->create(['department' => 'Direksi']);
        $itEmployee = Employee::factory()->create(['department' => 'IT']);
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);

        // 1 tugas tepat waktu (completed sebelum due_date)
        Task::factory()->create([
            'employee_id' => $itEmployee->id,
            'due_date' => now()->addDays(2)->toDateString(),
            'completion_date' => now()->toDateString(),
            'status' => 'completed',
        ]);

        // 1 tugas melanggar SLA (telat 4 hari)
        $lateTask = Task::factory()->overdue(4)->create([
            'employee_id' => $itEmployee->id,
            'title' => 'Migrasi Core Payment',
        ]);

        // 1 blocker disetujui (terproteksi SLA)
        BlockerRequest::create([
            'request_code' => 'BLK-2026-SLA01',
            'task_id' => $lateTask->id,
            'employee_id' => $itEmployee->id,
            'category' => 'dependency',
            'root_cause' => 'Menunggu sertifikat SSL dari vendor.',
            'estimated_delay_days' => 2,
            'proposed_due_date' => now()->addDays(3)->toDateString(),
            'status' => 'approved',
        ]);

        // 1 tugas HR tepat waktu
        Task::factory()->create([
            'employee_id' => $hrEmployee->id,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'in_progress',
        ]);

        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        // Filter hanya divisi IT: 1 patuh, 1 melanggar -> SLA 50%, avg delay 4.0 hari
        $this->actingAs($director)
            ->get('/reports/sla?department=IT')
            ->assertOk()
            ->assertViewHas('summary', function (array $summary) {
                return $summary['total_tasks'] === 2
                    && $summary['on_time_tasks'] === 1
                    && $summary['breached_tasks'] === 1
                    && $summary['sla_compliance_rate'] === 50.0
                    && $summary['avg_delay_days'] === 4.0
                    && $summary['protected_blockers'] === 1;
            })
            ->assertSee('Migrasi Core Payment');

        // Tes Export CSV
        $csvResponse = $this->actingAs($director)->get('/reports/sla/export-csv?department=IT');
        $csvResponse->assertOk();
        $csvResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith('sep=;', $csvContent);
        $this->assertStringContainsString('Migrasi Core Payment', $csvContent);
    }

    public function test_hr_hod_audit_trail_is_scoped_to_own_department_and_supports_filters(): void
    {
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);
        $itEmployee = Employee::factory()->create(['department' => 'IT']);

        $hrTask = Task::factory()->overdue(3)->create(['employee_id' => $hrEmployee->id, 'title' => 'Audit Kontrak HR']);
        $itTask = Task::factory()->overdue(3)->create(['employee_id' => $itEmployee->id, 'title' => 'Audit Server IT']);

        BottleneckLog::create([
            'task_id' => $hrTask->id,
            'escalation_level' => 'pdf_generated',
            'channel_used' => 'Email',
            'message_payload' => 'Surat teguran HR terkirim via SMTP',
            'created_at' => now(),
        ]);

        BottleneckLog::create([
            'task_id' => $hrTask->id,
            'escalation_level' => 'warning_sent',
            'channel_used' => 'Telegram',
            'message_payload' => 'Pengingat Telegram HR',
            'created_at' => now(),
        ]);

        BottleneckLog::create([
            'task_id' => $itTask->id,
            'escalation_level' => 'pdf_generated',
            'channel_used' => 'Email',
            'message_payload' => 'Surat teguran IT terkirim via SMTP',
            'created_at' => now(),
        ]);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hrEmployee->id,
        ]);

        $this->actingAs($hod)
            ->get('/audit-trail?escalation_level=pdf_generated&channel=Email')
            ->assertOk()
            ->assertSee('Surat teguran HR terkirim via SMTP')
            ->assertDontSee('Pengingat Telegram HR')
            ->assertDontSee('Surat teguran IT terkirim via SMTP');
    }
}
