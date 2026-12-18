<?php

namespace App\Http\Requests;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var Employee|null $employee */
        $employee = $this->route('employee');

        if (! $user || ! $employee) {
            return false;
        }

        if ($user->isDirector()) {
            return true;
        }

        if ($user->isHrOrHod()) {
            return $employee->department === $user->employee?->department;
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        /** @var Employee|null $employee */
        $employee = $this->route('employee');
        $linkedUserId = $employee?->user?->id;

        $allowedRoles = $user && $user->isDirector()
            ? ['director', 'hr_hod', 'staff']
            : ['hr_hod', 'staff'];

        $willHaveUserAccount = $linkedUserId !== null || $this->boolean('create_user_account');

        return [
            'nik' => ['required', 'string', 'max:30', Rule::unique('employees', 'nik')->ignore($employee?->id)],
            'name' => ['required', 'string', 'max:100'],
            'department' => $user && $user->isHrOrHod()
                ? ['nullable', 'string', 'max:50']
                : ['required', 'string', 'max:50'],
            'position' => ['required', 'string', 'max:50'],
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('employees', 'email')->ignore($employee?->id),
                Rule::when($willHaveUserAccount, [
                    Rule::unique('users', 'email')->ignore($linkedUserId),
                ]),
            ],
            'telegram_chat_id' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'create_user_account' => ['nullable', 'boolean'],
            'role' => [
                Rule::requiredIf($willHaveUserAccount),
                'nullable',
                Rule::in($allowedRoles),
            ],
            'password' => [
                Rule::requiredIf($linkedUserId === null && $this->boolean('create_user_account')),
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.unique' => 'NIK pegawai sudah terdaftar.',
            'email.unique' => 'Email sudah digunakan oleh karyawan atau akun lain.',
            'role.in' => 'Anda tidak memiliki hak untuk menetapkan role tersebut.',
            'password.min' => 'Kata sandi akun minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];
    }
}
