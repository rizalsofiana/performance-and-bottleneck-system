<?php

namespace App\Http\Requests;

use App\Models\BlockerRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewBlockerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var BlockerRequest|null $blocker */
        $blocker = $this->route('blockerRequest');

        if (! $user || ! $blocker) {
            return false;
        }

        if ($user->isDirector()) {
            return true;
        }

        if ($user->isHrOrHod()) {
            return $blocker->employee?->department === $user->employee?->department;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
            'approved_due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'review_note.required' => 'Catatan verifikasi (alasan disetujui/ditolak) wajib diisi.',
            'review_note.min' => 'Catatan verifikasi minimal 5 karakter.',
            'approved_due_date.after_or_equal' => 'Tanggal deadline persetujuan minimal hari ini atau setelahnya.',
        ];
    }
}
