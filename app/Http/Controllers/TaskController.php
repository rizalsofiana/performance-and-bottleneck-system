<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Employee;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Daftar tugas dengan filter & scoping otomatis berdasarkan RBAC:
     * - director: semua departemen
     * - hr_hod: hanya departemen miliknya
     * - staff: hanya tugas milik employee_id sendiri
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Task::query()->with('employee');

        if ($user->isStaff()) {
            $query->where('employee_id', $user->employee_id);
        } elseif ($user->isHrOrHod()) {
            $department = $user->employee?->department;
            $query->whereHas('employee', fn ($q) => $q->where('department', $department));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('task_code', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhereHas('employee', fn ($emp) => $emp->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($user->isDirector() && $request->filled('department')) {
            $query->whereHas('employee', fn ($q) => $q->where('department', $request->input('department')));
        }

        if ($request->filled('due_from')) {
            $query->whereDate('due_date', '>=', $request->input('due_from'));
        }

        if ($request->filled('due_to')) {
            $query->whereDate('due_date', '<=', $request->input('due_to'));
        }

        $tasks = $query
            ->orderByRaw("CASE WHEN status = 'overdue' THEN 0 WHEN status = 'in_progress' THEN 1 WHEN status = 'pending' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->paginate(15)
            ->withQueryString();

        $departments = $user->isDirector()
            ? Employee::query()->select('department')->distinct()->orderBy('department')->pluck('department')
            : collect([$user->employee?->department])->filter()->values();

        return view('tasks.index', [
            'tasks' => $tasks,
            'departments' => $departments,
            'filters' => $request->only(['search', 'status', 'department', 'due_from', 'due_to']),
            'canManageTasks' => $user->isDirector() || $user->isHrOrHod(),
        ]);
    }

    /**
     * Form pembuatan tugas baru (director & hr_hod).
     */
    public function create(Request $request): View
    {
        return view('tasks.create', [
            'employees' => $this->assignableEmployees($request->user()),
        ]);
    }

    /**
     * Simpan tugas baru ke database.
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['task_code'])) {
            $data['task_code'] = $this->generateTaskCode();
        }

        $status = $data['status'] ?? 'pending';

        if ($status !== 'completed' && Carbon::parse($data['due_date'])->lt(today())) {
            $status = 'overdue';
        }

        $data['status'] = $status;
        $data['completion_date'] = $status === 'completed' ? now()->toDateString() : null;

        Task::create($data);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Tugas baru berhasil ditambahkan.');
    }

    /**
     * Form edit tugas (director & hr_hod dalam departemennya).
     */
    public function edit(Request $request, Task $task): View
    {
        $this->ensureCanManageTask($request->user(), $task);

        return view('tasks.edit', [
            'task' => $task->load('employee'),
            'employees' => $this->assignableEmployees($request->user()),
        ]);
    }

    /**
     * Perbarui data tugas.
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $data = $request->validated();

        if (empty($data['task_code'])) {
            $data['task_code'] = $task->task_code ?: $this->generateTaskCode();
        }

        if ($data['status'] === 'completed') {
            $data['completion_date'] = $task->completion_date?->toDateString() ?? now()->toDateString();
        } else {
            $data['completion_date'] = null;
        }

        $task->update($data);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Data tugas berhasil diperbarui.');
    }

    /**
     * Update cepat status tugas (bisa diakses staff untuk tugas miliknya sendiri,
     * hr_hod untuk departemennya, dan director untuk semua tugas).
     */
    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $status = $request->validated()['status'];

        $task->update([
            'status' => $status,
            'completion_date' => $status === 'completed'
                ? ($task->completion_date?->toDateString() ?? now()->toDateString())
                : null,
        ]);

        return back()->with('success', "Status tugas \"{$task->title}\" berhasil diubah.");
    }

    /**
     * Hapus tugas (director & hr_hod dalam departemennya).
     */
    public function destroy(Request $request, Task $task): RedirectResponse
    {
        $this->ensureCanManageTask($request->user(), $task);

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Tugas berhasil dihapus.');
    }

    /**
     * Daftar karyawan aktif yang boleh diberi tugas sesuai role user.
     *
     * @return Collection<int, Employee>
     */
    private function assignableEmployees(User $user): Collection
    {
        $query = Employee::query()
            ->where('status', 'active')
            ->orderBy('department')
            ->orderBy('name');

        if ($user->isHrOrHod()) {
            $query->where('department', $user->employee?->department);
        }

        return $query->get();
    }

    /**
     * Pastikan hr_hod hanya mengelola tugas di departemennya sendiri.
     */
    private function ensureCanManageTask(User $user, Task $task): void
    {
        if ($user->isDirector()) {
            return;
        }

        if ($user->isHrOrHod() && $task->employee?->department === $user->employee?->department) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses untuk mengelola tugas dari departemen lain.');
    }

    /**
     * Generate kode tugas unik otomatis (contoh: PRJ-2026-A1B2C).
     */
    private function generateTaskCode(): string
    {
        $year = now()->year;

        do {
            $code = sprintf('PRJ-%d-%s', $year, Str::upper(Str::random(5)));
        } while (Task::query()->where('task_code', $code)->exists());

        return $code;
    }
}
