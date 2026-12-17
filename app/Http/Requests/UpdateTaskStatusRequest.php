<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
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

        if ($user->isStaff()) {
            return (int) $task->employee_id === (int) $user->employee_id;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['pending', 'in_progress', 'completed', 'overdue'])],
        ];
    }
}
