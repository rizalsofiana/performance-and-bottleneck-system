<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Daftar karyawan (hanya director & hr_hod).
     * - director: semua departemen
     * - hr_hod: hanya departemen miliknya
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Employee::query()
            ->with('user')
            ->withCount('tasks');

        if ($user->isHrOrHod()) {
            $query->where('department', $user->employee?->department);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($user->isDirector() && $request->filled('department')) {
            $query->where('department', $request->input('department'));
        }

        $employees = $query
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('department')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $departments = $user->isDirector()
            ? Employee::query()->select('department')->distinct()->orderBy('department')->pluck('department')
            : collect([$user->employee?->department])->filter()->values();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => $departments,
            'filters' => $request->only(['search', 'status', 'department']),
        ]);
    }

    /**
     * Form tambah karyawan baru.
     */
    public function create(Request $request): View
    {
        return view('employees.create', [
            'allowedRoles' => $this->allowedRolesFor($request->user()),
            'lockedDepartment' => $request->user()->isHrOrHod() ? $request->user()->employee?->department : null,
        ]);
    }

    /**
     * Simpan data karyawan baru (dan akun login User jika dipilih).
     */
    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $department = $user->isHrOrHod()
            ? (string) $user->employee?->department
            : (string) $validated['department'];

        DB::transaction(function () use ($validated, $department, $request) {
            $employee = Employee::create([
                'nik' => $validated['nik'],
                'name' => $validated['name'],
                'department' => $department,
                'position' => $validated['position'],
                'email' => $validated['email'],
                'telegram_chat_id' => $validated['telegram_chat_id'] ?? null,
                'status' => $validated['status'],
            ]);

            if ($request->boolean('create_user_account')) {
                User::create([
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'password' => $validated['password'],
                    'role' => $validated['role'],
                    'employee_id' => $employee->id,
                ]);
            }
        });

        return redirect()
            ->route('employees.index')
            ->with('success', 'Data karyawan berhasil ditambahkan.');
    }

    /**
     * Form edit data karyawan & akun login terkait.
     */
    public function edit(Request $request, Employee $employee): View
    {
        $this->ensureCanManageEmployee($request->user(), $employee);

        return view('employees.edit', [
            'employee' => $employee->load('user'),
            'allowedRoles' => $this->allowedRolesFor($request->user()),
            'lockedDepartment' => $request->user()->isHrOrHod() ? $request->user()->employee?->department : null,
        ]);
    }

    /**
     * Perbarui data karyawan dan sinkronkan akun User terkait.
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $actor = $request->user();
        $validated = $request->validated();

        if ((int) $employee->id === (int) $actor->employee_id && $validated['status'] === 'inactive') {
            return back()
                ->withInput()
                ->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun karyawan milik sendiri.']);
        }

        $department = $actor->isHrOrHod()
            ? (string) $actor->employee?->department
            : (string) $validated['department'];

        DB::transaction(function () use ($employee, $validated, $department, $request) {
            $employee->update([
                'nik' => $validated['nik'],
                'name' => $validated['name'],
                'department' => $department,
                'position' => $validated['position'],
                'email' => $validated['email'],
                'telegram_chat_id' => $validated['telegram_chat_id'] ?? null,
                'status' => $validated['status'],
            ]);

            $linkedUser = $employee->user;

            if ($linkedUser) {
                $userData = [
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'role' => $validated['role'],
                ];

                if (! empty($validated['password'])) {
                    $userData['password'] = $validated['password'];
                }

                $linkedUser->update($userData);
            } elseif ($request->boolean('create_user_account')) {
                User::create([
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'password' => $validated['password'],
                    'role' => $validated['role'],
                    'employee_id' => $employee->id,
                ]);
            }
        });

        return redirect()
            ->route('employees.index')
            ->with('success', 'Data karyawan berhasil diperbarui.');
    }

    /**
     * Aktifkan / nonaktifkan karyawan tanpa menghapus riwayat tugasnya.
     */
    public function toggleStatus(Request $request, Employee $employee): RedirectResponse
    {
        $actor = $request->user();
        $this->ensureCanManageEmployee($actor, $employee);

        if ((int) $employee->id === (int) $actor->employee_id) {
            return back()->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun karyawan milik sendiri.']);
        }

        $nextStatus = $employee->status === 'active' ? 'inactive' : 'active';
        $employee->update(['status' => $nextStatus]);

        $label = $nextStatus === 'active' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Karyawan \"{$employee->name}\" berhasil {$label}.");
    }

    /**
     * Hapus data karyawan secara permanen.
     */
    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        $actor = $request->user();
        $this->ensureCanManageEmployee($actor, $employee);

        if ((int) $employee->id === (int) $actor->employee_id) {
            return back()->withErrors(['employee' => 'Anda tidak dapat menghapus data karyawan milik sendiri.']);
        }

        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Data karyawan berhasil dihapus.');
    }

    /**
     * Pastikan hr_hod hanya mengelola karyawan dari departemennya sendiri.
     */
    private function ensureCanManageEmployee(User $user, Employee $employee): void
    {
        if ($user->isDirector()) {
            return;
        }

        if ($user->isHrOrHod() && $employee->department === $user->employee?->department) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses untuk mengelola karyawan dari departemen lain.');
    }

    /**
     * Role yang boleh ditetapkan oleh user yang sedang login.
     *
     * @return array<string, string>
     */
    private function allowedRolesFor(User $user): array
    {
        if ($user->isDirector()) {
            return [
                'director' => 'Director (Level 1)',
                'hr_hod' => 'HR / Head of Department (Level 2)',
                'staff' => 'Staff / PIC (Level 3)',
            ];
        }

        return [
            'hr_hod' => 'HR / Head of Department (Level 2)',
            'staff' => 'Staff / PIC (Level 3)',
        ];
    }
}
