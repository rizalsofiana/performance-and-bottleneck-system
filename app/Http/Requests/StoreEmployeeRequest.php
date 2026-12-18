<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isDirector() || $user->isHrOrHod());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $allowedRoles = $user && $user->isDirector()
            ? ['director', 'hr_hod', 'staff']
            : ['hr_hod', 'staff'];

        return [
            'nik' => ['required', 'string', 'max:30', 'unique:employees,nik'],
            'name' => ['required', 'string', 'max:100'],
            'department' => $user && $user->isHrOrHod()
                ? ['nullable', 'string', 'max:50']
                : ['required', 'string', 'max:50'],
            'position' => ['required', 'string', 'max:50'],
            'email' => [
                'required',
                'email',
                'max:100',
                'unique:employees,email',
                Rule::when($this->boolean('create_user_account'), ['unique:users,email']),
            ],
            'telegram_chat_id' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'create_user_account' => ['nullable', 'boolean'],
            'role' => ['required_if:create_user_account,1', 'nullable', Rule::in($allowedRoles)],
            'password' => ['required_if:create_user_account,1', 'nullable', 'string', 'min:8', 'confirmed'],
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
