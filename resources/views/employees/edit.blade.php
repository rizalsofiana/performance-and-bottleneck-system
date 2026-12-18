@extends('layouts.app')

@section('title', 'Edit Karyawan')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('employees.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Kembali ke Data Karyawan</a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2">Edit Data Karyawan</h1>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('employees.update', $employee) }}" class="bg-white rounded-lg shadow-sm p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="nik" class="block text-sm font-medium text-gray-700 mb-1">NIK Pegawai <span class="text-red-500">*</span></label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $employee->nik) }}" required
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>

                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $employee->name) }}" required
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="department" class="block text-sm font-medium text-gray-700 mb-1">Divisi <span class="text-red-500">*</span></label>
                    @if ($lockedDepartment)
                        <input type="text" id="department" name="department" value="{{ $lockedDepartment }}" readonly
                               class="w-full rounded-md border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-600">
                    @else
                        <input type="text" id="department" name="department" value="{{ old('department', $employee->department) }}" required
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    @endif
                </div>

                <div>
                    <label for="position" class="block text-sm font-medium text-gray-700 mb-1">Jabatan <span class="text-red-500">*</span></label>
                    <input type="text" id="position" name="position" value="{{ old('position', $employee->position) }}" required
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Resmi <span class="text-red-500">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $employee->email) }}" required
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>

                <div>
                    <label for="telegram_chat_id" class="block text-sm font-medium text-gray-700 mb-1">Telegram Chat ID</label>
                    <input type="text" id="telegram_chat_id" name="telegram_chat_id" value="{{ old('telegram_chat_id', $employee->telegram_chat_id) }}"
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status Karyawan</label>
                <select id="status" name="status"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    <option value="active" @selected(old('status', $employee->status) === 'active')>Aktif</option>
                    <option value="inactive" @selected(old('status', $employee->status) === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <hr class="my-4">

            {{-- Manajemen Akun Login --}}
            <div class="space-y-3">
                @if ($employee->user)
                    <p class="text-sm font-medium text-gray-800">Pengaturan Akun Login (Sudah Terhubung)</p>
                @else
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-800">
                        <input type="checkbox" name="create_user_account" value="1" @checked(old('create_user_account'))
                               class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                        Buat akun login SmartHRIS untuk karyawan ini
                    </label>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-1">Role Akun</label>
                        <select id="role" name="role"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                            @foreach ($allowedRoles as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $employee->user?->role ?? 'staff') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                            {{ $employee->user ? 'Reset Sandi (Opsional)' : 'Kata Sandi' }}
                        </label>
                        <input type="password" id="password" name="password"
                               placeholder="{{ $employee->user ? 'Kosongkan jika tetap' : 'Min. 8 karakter' }}"
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('employees.index') }}"
                   class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
