<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReassignTaskRequest;
use App\Http\Requests\ResolveEscalationRequest;
use App\Models\BottleneckLog;
use App\Models\Employee;
use App\Models\Task;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MitigationController extends Controller
{
    /**
     * Pusat Mitigasi, Matriks Beban Kerja, Reassign PIC & Konsol Otorisasi Eskalasi.
     * - director: seluruh divisi + akses Konsol Otorisasi (resolve)
     * - hr_hod: hanya divisinya sendiri + Reassign PIC
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $department = $user->isHrOrHod() ? $user->employee?->department : null;

        // Daftar tugas bottleneck (overdue) sesuai scope RBAC
        $bottleneckTasksQuery = Task::query()
            ->with(['employee', 'bottleneckLogs' => fn ($q) => $q->latest('created_at')])
            ->where('status', 'overdue')
            ->orderBy('due_date');

        if ($department !== null) {
            $bottleneckTasksQuery->whereHas('employee', fn ($q) => $q->where('department', $department));
        }

        $bottleneckTasks = $bottleneckTasksQuery->get();

        // Beban kerja per karyawan aktif (untuk membantu keputusan Reassign PIC)
        $employeesQuery = Employee::query()
            ->where('status', 'active')
            ->withCount([
                'tasks as active_tasks_count' => fn ($q) => $q->whereIn('status', ['pending', 'in_progress', 'overdue']),
                'tasks as overdue_tasks_count' => fn ($q) => $q->where('status', 'overdue'),
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->orderBy('department')
            ->orderBy('overdue_tasks_count')
            ->orderBy('active_tasks_count')
            ->orderBy('name');

        if ($department !== null) {
            $employeesQuery->where('department', $department);
        }

        $employeeWorkloads = $employeesQuery->get()->map(function (Employee $employee) {
            $employee->workload_level = match (true) {
                $employee->overdue_tasks_count >= 2 || $employee->active_tasks_count >= 5 => 'Overload',
                $employee->overdue_tasks_count === 1 || $employee->active_tasks_count >= 3 => 'Padat',
                default => 'Normal',
            };

            return $employee;
        });

        // Matriks beban kerja per divisi (khusus director)
        $divisionMatrix = $user->isDirector()
            ? $employeeWorkloads->groupBy('department')->map(function ($members, $deptName) {
                $active = $members->sum('active_tasks_count');
                $overdue = $members->sum('overdue_tasks_count');
                $completed = $members->sum('completed_tasks_count');
                $total = $active + $completed;

                return [
                    'department' => $deptName,
                    'headcount' => $members->count(),
                    'active_tasks' => $active,
                    'overdue_tasks' => $overdue,
                    'sla_rate' => $total > 0 ? round((($total - $overdue) / $total) * 100, 1) : 100.0,
                ];
            })->sortByDesc('overdue_tasks')->values()
            : collect();

        // Statistik & riwayat bottleneck_logs sesuai scope RBAC
        $logsQuery = BottleneckLog::query()->with('task.employee')->latest('created_at');

        if ($department !== null) {
            $logsQuery->whereHas('task.employee', fn ($q) => $q->where('department', $department));
        }

        $allScopedLogs = $logsQuery->get();

        $summary = [
            'overdue_tasks' => $bottleneckTasks->count(),
            'warning_sent' => $allScopedLogs->where('escalation_level', 'warning_sent')->count(),
            'pdf_generated' => $allScopedLogs->where('escalation_level', 'pdf_generated')->count(),
            'resolved' => $allScopedLogs->where('escalation_level', 'resolved')->count(),
        ];

        return view('mitigation.index', [
            'summary' => $summary,
            'divisionMatrix' => $divisionMatrix,
            'employeeWorkloads' => $employeeWorkloads,
            'bottleneckTasks' => $bottleneckTasks,
            'recentLogs' => $allScopedLogs->take(10),
            'isDirector' => $user->isDirector(),
        ]);
    }

    /**
     * Limpahkan tugas bermasalah ke PIC baru (Reassign PIC) + catat ke bottleneck_logs
     * + kirim webhook opsional ke n8n untuk notifikasi Telegram.
     */
    public function reassign(ReassignTaskRequest $request, Task $task): RedirectResponse
    {
        $actor = $request->user();
        $validated = $request->validated();

        $oldEmployee = $task->employee;
        $newEmployee = Employee::query()->findOrFail($validated['new_employee_id']);

        DB::transaction(function () use ($task, $oldEmployee, $newEmployee, $validated, $actor) {
            $updateData = [
                'employee_id' => $newEmployee->id,
            ];

            if (! empty($validated['new_due_date'])) {
                $updateData['due_date'] = $validated['new_due_date'];

                if ($task->status === 'overdue') {
                    $updateData['status'] = 'in_progress';
                }
            }

            $task->update($updateData);

            $oldName = $oldEmployee?->name ?? 'Tidak diketahui';
            $payload = "Reassign PIC oleh {$actor->name}: {$oldName} -> {$newEmployee->name}. Alasan: {$validated['reason']}";

            if (! empty($validated['new_due_date'])) {
                $payload .= " | Deadline baru: {$validated['new_due_date']}";
            }

            BottleneckLog::create([
                'task_id' => $task->id,
                'escalation_level' => 'warning_sent',
                'channel_used' => 'Reassign PIC',
                'message_payload' => $payload,
                'created_at' => now(),
            ]);
        });

        $this->notifyN8nReassign($task->fresh('employee'), $oldEmployee, $newEmployee, $validated['reason'], $actor->name);

        return redirect()
            ->route('mitigation.index')
            ->with('success', "Tugas \"{$task->title}\" berhasil dilimpahkan ke {$newEmployee->name}.");
    }

    /**
     * Konsol Otorisasi Eskalasi (khusus Direktur): selesaikan / beri keputusan pada tugas kritis
     * dan catat status 'resolved' ke bottleneck_logs.
     */
    public function resolve(ResolveEscalationRequest $request, Task $task): RedirectResponse
    {
        $director = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($task, $validated, $director) {
            $actionLabel = match ($validated['action']) {
                'mark_completed' => 'Ditandai Selesai',
                'extend_deadline' => 'Perpanjangan Deadline ke '.$validated['new_due_date'],
                default => 'Dilanjutkan (In Progress)',
            };

            if ($validated['action'] === 'mark_completed') {
                $task->update([
                    'status' => 'completed',
                    'completion_date' => now()->toDateString(),
                ]);
            } elseif ($validated['action'] === 'extend_deadline') {
                $task->update([
                    'due_date' => $validated['new_due_date'],
                    'status' => 'in_progress',
                ]);
            } else {
                $task->update([
                    'status' => 'in_progress',
                ]);
            }

            BottleneckLog::create([
                'task_id' => $task->id,
                'escalation_level' => 'resolved',
                'channel_used' => 'Director Override',
                'message_payload' => "Otorisasi Direktur ({$director->name}) [{$actionLabel}]: {$validated['resolution_note']}",
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('mitigation.index')
            ->with('success', "Eskalasi tugas \"{$task->title}\" berhasil diotorisasi dan ditandai resolved.");
    }

    /**
     * Kirim notifikasi opsional ke webhook n8n saat Reassign PIC (tidak menggagalkan proses utama).
     */
    private function notifyN8nReassign(
        Task $task,
        ?Employee $oldEmployee,
        Employee $newEmployee,
        string $reason,
        string $actorName
    ): void {
        $webhookUrl = config('services.n8n.reassign_webhook_url');

        if (empty($webhookUrl)) {
            return;
        }

        try {
            Http::timeout(5)->post($webhookUrl, [
                'task_id' => $task->id,
                'task_code' => $task->task_code,
                'title' => $task->title,
                'due_date' => $task->due_date?->toDateString(),
                'old_pic_name' => $oldEmployee?->name,
                'new_pic_name' => $newEmployee->name,
                'new_pic_email' => $newEmployee->email,
                'new_pic_telegram_chat_id' => $newEmployee->telegram_chat_id,
                'reason' => $reason,
                'reassigned_by' => $actorName,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Gagal mengirim notifikasi Reassign PIC ke webhook n8n.', [
                'task_id' => $task->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
