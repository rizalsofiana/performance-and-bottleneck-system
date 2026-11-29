<?php

namespace App\Http\Controllers;

use App\Models\BottleneckLog;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard pemantauan kinerja, data di-scope berdasarkan RBAC:
     * - director: full access (semua department)
     * - hr_hod: hanya department milik employee-nya
     * - staff: hanya tugas milik employee_id sendiri
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $tasksQuery = Task::query()->with('employee');

        if ($user->isStaff()) {
            $tasksQuery->where('employee_id', $user->employee_id);
        } elseif ($user->isHrOrHod()) {
            $department = $user->employee?->department;
            $tasksQuery->whereHas('employee', fn ($query) => $query->where('department', $department));
        }

        $allTasks = $tasksQuery->get();

        $statusCounts = [
            'pending' => $allTasks->where('status', 'pending')->count(),
            'in_progress' => $allTasks->where('status', 'in_progress')->count(),
            'completed' => $allTasks->where('status', 'completed')->count(),
            'overdue' => $allTasks->where('status', 'overdue')->count(),
        ];

        $overdueByDepartment = $allTasks
            ->where('status', 'overdue')
            ->groupBy(fn (Task $task) => $task->employee?->department ?? 'Tidak diketahui')
            ->map->count();

        $criticalTasks = $allTasks
            ->where('status', 'overdue')
            ->sortBy(fn (Task $task) => $task->due_date)
            ->take(10)
            ->values();

        $totalTasks = $allTasks->count();
        $completionRate = $totalTasks > 0
            ? round(($statusCounts['completed'] / $totalTasks) * 100, 1)
            : 0.0;

        $bottleneckLogsQuery = BottleneckLog::query()->with('task.employee');

        if (! $user->isDirector()) {
            $bottleneckLogsQuery->whereHas('task.employee', function ($query) use ($user) {
                if ($user->isStaff()) {
                    $query->where('id', $user->employee_id);
                } else {
                    $query->where('department', $user->employee?->department);
                }
            });
        }

        $bottleneckTrend = $bottleneckLogsQuery->get()
            ->groupBy(fn (BottleneckLog $log) => $log->created_at->format('Y-\WW'))
            ->map->count()
            ->sortKeys();

        return view('dashboard.index', [
            'statusCounts' => $statusCounts,
            'overdueByDepartment' => $overdueByDepartment,
            'criticalTasks' => $criticalTasks,
            'completionRate' => $completionRate,
            'totalTasks' => $totalTasks,
            'bottleneckTrend' => $bottleneckTrend,
        ]);
    }
}
