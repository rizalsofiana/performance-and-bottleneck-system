<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Models\VoiceQueryLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoiceQueryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_voice_query(): void
    {
        $response = $this->postJson('/voice-query', ['transcript' => 'tampilkan tugas overdue']);

        $response->assertStatus(401);
    }

    public function test_staff_is_forbidden_from_using_voice_query(): void
    {
        $employee = Employee::factory()->create();
        $staff = User::factory()->create(['role' => 'staff', 'employee_id' => $employee->id]);

        $response = $this->actingAs($staff)->postJson('/voice-query', [
            'transcript' => 'tampilkan tugas overdue',
        ]);

        $response->assertStatus(403);
    }

    public function test_director_can_send_transcript_and_audit_log_is_saved(): void
    {
        config(['services.n8n.voice_webhook_url' => 'http://localhost:5678/webhook-test/hr-voice-report']);

        Http::fake([
            'localhost:5678/*' => Http::response([
                'parsed_intent' => 'overdue_this_week',
                'query_params' => ['period' => 'this_week'],
                'results' => [
                    ['task_code' => 'PRJ-2026-001', 'title' => 'Contoh tugas', 'status' => 'overdue'],
                ],
            ], 200),
        ]);

        $employee = Employee::factory()->create();
        $director = User::factory()->create(['role' => 'director', 'employee_id' => $employee->id]);

        $response = $this->actingAs($director)->postJson('/voice-query', [
            'transcript' => 'tampilkan tugas overdue minggu ini',
        ]);

        $response->assertOk();
        $response->assertJson([
            'parsed_intent' => 'overdue_this_week',
            'result_count' => 1,
        ]);

        $this->assertDatabaseHas('voice_query_logs', [
            'user_id' => $director->id,
            'raw_transcript' => 'tampilkan tugas overdue minggu ini',
            'parsed_intent' => 'overdue_this_week',
            'result_count' => 1,
        ]);

        $this->assertSame(1, VoiceQueryLog::count());
    }

    public function test_director_can_send_transcript_when_n8n_returns_plain_array(): void
    {
        config(['services.n8n.voice_webhook_url' => 'http://localhost:5678/webhook-test/hr-voice-report']);

        Http::fake([
            'localhost:5678/*' => Http::response([
                [
                    'employee_name' => 'Budi Santoso',
                    'department' => 'Operasional',
                    'task_title' => 'Rekonsiliasi laporan',
                    'due_date' => '2026-11-20',
                    'days_late' => 10,
                ],
                [
                    'employee_name' => 'Siti Aminah',
                    'department' => 'Keuangan',
                    'task_title' => 'Audit kas kecil',
                    'due_date' => '2026-11-22',
                    'days_late' => 8,
                ],
            ], 200),
        ]);

        $employee = Employee::factory()->create();
        $director = User::factory()->create(['role' => 'director', 'employee_id' => $employee->id]);

        $response = $this->actingAs($director)->postJson('/voice-query', [
            'transcript' => 'tampilkan tugas overdue minggu ini',
        ]);

        $response->assertOk();
        $response->assertJson([
            'parsed_intent' => null,
            'result_count' => 2,
        ]);
        $response->assertJsonCount(2, 'results');
        $response->assertJsonPath('results.0.employee_name', 'Budi Santoso');

        $this->assertDatabaseHas('voice_query_logs', [
            'user_id' => $director->id,
            'raw_transcript' => 'tampilkan tugas overdue minggu ini',
            'parsed_intent' => null,
            'result_count' => 2,
        ]);
    }

    public function test_handles_n8n_connection_failure_gracefully(): void
    {
        config(['services.n8n.voice_webhook_url' => 'http://localhost:5678/webhook-test/hr-voice-report']);

        Http::fake(function () {
            throw new ConnectionException('Connection refused');
        });

        $employee = Employee::factory()->create();
        $director = User::factory()->create(['role' => 'director', 'employee_id' => $employee->id]);

        $response = $this->actingAs($director)->postJson('/voice-query', [
            'transcript' => 'tampilkan tugas overdue',
        ]);

        $response->assertStatus(503);
        $this->assertSame(0, VoiceQueryLog::count());
    }
}
