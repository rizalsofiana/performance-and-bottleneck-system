<?php

namespace App\Http\Requests;

use App\Models\BlockerRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlockerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->employee_id !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $employeeId = $this->user()?->employee_id;

        return [
            'task_id' => [
                'required',
                'integer',
                Rule::exists('tasks', 'id')->where(function ($query) use ($employeeId) {
                    $query->where('employee_id', $employeeId)
                        ->where('status', '!=', 'completed');
                }),
            ],
            'category' => ['required', Rule::in(array_keys(BlockerRequest::categories()))],
            'root_cause' => ['required', 'string', 'min:10', 'max:1000'],
            'estimated_delay_days' => ['required', 'integer', 'min:1', 'max:60'],
            'proposed_due_date' => ['required', 'date', 'after_or_equal:today'],
            'related_party' => ['nullable', 'string', 'max:120'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'task_id.exists' => 'Tugas tidak valid, sudah selesai, atau bukan milik Anda.',
            'root_cause.required' => 'Detail akar masalah & kronologi wajib diisi.',
            'root_cause.min' => 'Jelaskan akar masalah minimal 10 karakter agar mudah diverifikasi.',
            'proposed_due_date.after_or_equal' => 'Usulan deadline baru minimal hari ini atau setelahnya.',
            'evidence.mimes' => 'Lampiran bukti harus berupa file JPG, PNG, atau PDF.',
            'evidence.max' => 'Ukuran lampiran bukti maksimal 2 MB.',
        ];
    }
}
