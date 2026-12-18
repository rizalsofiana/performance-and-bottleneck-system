<?php

namespace App\Http\Controllers;

use App\Models\BlockerRequest;
use App\Models\BottleneckLog;
use App\Models\Employee;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SlaReportController extends Controller
{
    /**
     * Halaman Laporan Kepatuhan SLA & Analisis Keterlambatan (director & hr_hod).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopedDepartment = $user->isHrOrHod() ? $user->employee?->department : null;

        $tasks = $this->filteredTasksQuery($request, $scopedDepartment)->get();
        $metrics = $this->computeSlaMetrics($tasks, $scopedDepartment, $request);

        $departments = $user->isDirector()
            ? Employee::query()->select('department')->distinct()->orderBy('department')->pluck('department')
            : collect([$scopedDepartment])->filter()->values();

        return view('reports.sla', [
            'summary' => $metrics['summary'],
            'divisionBreakdown' => $metrics['divisionBreakdown'],
            'breachedTasks' => $metrics['breachedTasks'],
            'departments' => $departments,
            'filters' => $request->only(['department', 'from', 'to']),
            'isDirector' => $user->isDirector(),
        ]);
    }

    /**
     * Export daftar pelanggaran SLA ke format CSV (UTF-8 BOM agar rapi di Excel).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $scopedDepartment = $user->isHrOrHod() ? $user->employee?->department : null;

        $tasks = $this->filteredTasksQuery($request, $scopedDepartment)->get();
        $breachedTasks = $this->computeSlaMetrics($tasks, $scopedDepartment, $request)['breachedTasks'];

        $filename = 'laporan-sla-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($breachedTasks) {
            $handle = fopen('php://output', 'w');

            // Beri tahu Microsoft Excel agar selalu memisahkan kolom memakai titik koma (;)
            // baik di Windows regional Indonesia maupun US/Inggris.
            fwrite($handle, "sep=;\r\n");

            fputcsv($handle, [
                'Kode Tugas',
                'Judul Tugas',
                'Proyek',
                'PIC',
                'Divisi',
                'Deadline',
                'Tanggal Selesai',
                'Status',
                'Keterlambatan (Hari)',
            ], ';');

            foreach ($breachedTasks as $item) {
                /** @var Task $task */
                $task = $item['task'];

                $statusLabel = match ($task->status) {
                    'in_progress' => 'In Progress',
                    'completed' => 'Completed',
                    'overdue' => 'Overdue',
                    default => 'Pending',
                };

                fputcsv($handle, [
                    $task->task_code ?? '-',
                    $task->title,
                    $task->project_name ?? '-',
                    $task->employee?->name ?? '-',
                    $task->employee?->department ?? '-',
                    $task->due_date?->format('d/m/Y') ?? '-',
                    $task->completion_date?->format('d/m/Y') ?? '-',
                    $statusLabel,
                    $item['delay_days'],
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Halaman Audit Trail (riwayat seluruh bottleneck_logs dari n8n & tindakan mitigasi).
     */
    public function auditTrail(Request $request): View
    {
        $user = $request->user();
        $scopedDepartment = $user->isHrOrHod() ? $user->employee?->department : null;

        $query = BottleneckLog::query()
            ->with('task.employee')
            ->latest('created_at');

        if ($scopedDepartment !== null) {
            $query->whereHas('task.employee', fn ($q) => $q->where('department', $scopedDepartment));
        }

        if ($request->filled('escalation_level')) {
            $query->where('escalation_level', $request->input('escalation_level'));
        }

        if ($request->filled('channel')) {
            $query->where('channel_used', $request->input('channel'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('message_payload', 'like', "%{$search}%")
                    ->orWhereHas('task', fn ($t) => $t->where('title', 'like', "%{$search}%")->orWhere('task_code', 'like', "%{$search}%"))
                    ->orWhereHas('task.employee', fn ($e) => $e->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        $logs = $query->paginate(20)->withQueryString();

        $channelsQuery = BottleneckLog::query()->select('channel_used')->distinct()->orderBy('channel_used');
        if ($scopedDepartment !== null) {
            $channelsQuery->whereHas('task.employee', fn ($q) => $q->where('department', $scopedDepartment));
        }

        return view('reports.audit-trail', [
            'logs' => $logs,
            'channels' => $channelsQuery->pluck('channel_used'),
            'filters' => $request->only(['escalation_level', 'channel', 'search', 'from', 'to']),
        ]);
    }

    /**
     * Query tugas dengan filter RBAC & periode deadline.
     *
     * @return Builder<Task>
     */
    private function filteredTasksQuery(Request $request, ?string $scopedDepartment): Builder
    {
        $query = Task::query()->with('employee');

        if ($scopedDepartment !== null) {
            $query->whereHas('employee', fn ($q) => $q->where('department', $scopedDepartment));
        } elseif ($request->filled('department')) {
            $query->whereHas('employee', fn ($q) => $q->where('department', $request->input('department')));
        }

        if ($request->filled('from')) {
            $query->whereDate('due_date', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('due_date', '<=', $request->input('to'));
        }

        return $query;
    }

    /**
     * Hitung ringkasan metrik SLA, komparasi per divisi, dan daftar tugas melanggar SLA.
     *
     * @param  Collection<int, Task>  $tasks
     * @return array{summary: array<string, mixed>, divisionBreakdown: Collection<int, array<string, mixed>>, breachedTasks: Collection<int, array<string, mixed>>}
     */
    private function computeSlaMetrics(Collection $tasks, ?string $scopedDepartment, Request $request): array
    {
        $breachedTasks = collect();

        foreach ($tasks as $task) {
            $delayDays = $this->calculateDelayDays($task);

            if ($delayDays > 0) {
                $breachedTasks->push([
                    'task' => $task,
                    'delay_days' => $delayDays,
                ]);
            }
        }

        $breachedTasks = $breachedTasks->sortByDesc('delay_days')->values();

        $totalTasks = $tasks->count();
        $breachedCount = $breachedTasks->count();
        $onTimeCount = $totalTasks - $breachedCount;
        $complianceRate = $totalTasks > 0 ? round(($onTimeCount / $totalTasks) * 100, 1) : 100.0;
        $avgDelayDays = $breachedCount > 0 ? round($breachedTasks->avg('delay_days'), 1) : 0.0;

        $blockersQuery = BlockerRequest::query()->where('status', 'approved');
        if ($scopedDepartment !== null) {
            $blockersQuery->whereHas('employee', fn ($q) => $q->where('department', $scopedDepartment));
        } elseif ($request->filled('department')) {
            $blockersQuery->whereHas('employee', fn ($q) => $q->where('department', $request->input('department')));
        }

        $divisionBreakdown = $tasks
            ->groupBy(fn (Task $task) => $task->employee?->department ?? 'Tidak diketahui')
            ->map(function (Collection $deptTasks, string $deptName) {
                $total = $deptTasks->count();
                $delays = $deptTasks->map(fn (Task $t) => $this->calculateDelayDays($t))->filter(fn (int $d) => $d > 0);
                $breached = $delays->count();
                $onTime = $total - $breached;

                return [
                    'department' => $deptName,
                    'total_tasks' => $total,
                    'on_time_tasks' => $onTime,
                    'breached_tasks' => $breached,
                    'sla_rate' => $total > 0 ? round(($onTime / $total) * 100, 1) : 100.0,
                    'avg_delay_days' => $breached > 0 ? round($delays->avg(), 1) : 0.0,
                ];
            })
            ->sortBy('sla_rate')
            ->values();

        return [
            'summary' => [
                'total_tasks' => $totalTasks,
                'on_time_tasks' => $onTimeCount,
                'breached_tasks' => $breachedCount,
                'sla_compliance_rate' => $complianceRate,
                'avg_delay_days' => $avgDelayDays,
                'protected_blockers' => $blockersQuery->count(),
            ],
            'divisionBreakdown' => $divisionBreakdown,
            'breachedTasks' => $breachedTasks,
        ];
    }

    /**
     * Hitung jumlah hari keterlambatan sebuah tugas (0 jika patuh SLA).
     */
    private function calculateDelayDays(Task $task): int
    {
        if (! $task->due_date) {
            return 0;
        }

        if ($task->status === 'completed' && $task->completion_date) {
            return $task->completion_date->gt($task->due_date)
                ? (int) $task->due_date->diffInDays($task->completion_date)
                : 0;
        }

        if ($task->status === 'overdue' || $task->due_date->lt(today())) {
            return max(1, (int) $task->due_date->diffInDays(today()));
        }

        return 0;
    }
}
