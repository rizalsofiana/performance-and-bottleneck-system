<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReassignTaskRequest extends FormRequest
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
            'new_employee_id' => [
                'required',
                'integer',
                Rule::notIn([$task?->employee_id]),
                Rule::exists('employees', 'id')->where(function ($query) use ($user) {
                    $query->where('status', 'active');

                    if ($user && $user->isHrOrHod()) {
                        $query->where('department', $user->employee?->department);
                    }
                }),
            ],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'new_due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_employee_id.not_in' => 'PIC baru harus berbeda dari PIC saat ini.',
            'new_employee_id.exists' => 'PIC baru harus karyawan aktif dan berada di dalam cakupan departemen Anda.',
            'reason.required' => 'Alasan pelimpahan (Reassign PIC) wajib diisi.',
            'reason.min' => 'Alasan pelimpahan minimal 5 karakter.',
            'new_due_date.after_or_equal' => 'Deadline baru minimal hari ini atau setelahnya.',
        ];
    }
}
