<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Task|null $task */
        $task = $this->route('task');

        if (! $user || ! $task) {
            return false;
        }

        if ($user->isDirector()) {
            return true;
        }

        if ($user->isHrOrHod()) {
            return $task->employee?->department === $user->employee?->department;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        /** @var Task|null $task */
        $task = $this->route('task');

        return [
            'task_code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('tasks', 'task_code')->ignore($task?->id),
            ],
            'title' => ['required', 'string', 'max:150'],
            'project_name' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->where(function ($query) use ($user) {
                    if ($user && $user->isHrOrHod()) {
                        $query->where('department', $user->employee?->department);
                    }
                }),
            ],
            'assigned_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:assigned_date'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed', 'overdue'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.exists' => 'Karyawan (PIC) tidak ditemukan atau berada di luar departemen Anda.',
            'due_date.after_or_equal' => 'Tanggal deadline harus sama dengan atau setelah tanggal penugasan.',
        ];
    }
}
