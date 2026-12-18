<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveEscalationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isDirector();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['keep_in_progress', 'extend_deadline', 'mark_completed'])],
            'resolution_note' => ['required', 'string', 'min:5', 'max:500'],
            'new_due_date' => [
                'required_if:action,extend_deadline',
                'nullable',
                'date',
                'after_or_equal:today',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'resolution_note.required' => 'Catatan otorisasi / penyelesaian wajib diisi.',
            'resolution_note.min' => 'Catatan otorisasi minimal 5 karakter.',
            'new_due_date.required_if' => 'Deadline baru wajib diisi jika memilih perpanjang deadline.',
            'new_due_date.after_or_equal' => 'Deadline baru minimal hari ini atau setelahnya.',
        ];
    }
}
