@extends('layouts.app')

@section('title', 'Data Karyawan')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Manajemen Karyawan</h1>
            <p class="text-sm text-gray-500">
                Kelola data pegawai, ID Telegram untuk pengingat bot n8n, serta akun login RBAC.
            </p>
        </div>

        <a href="{{ route('employees.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
            + Tambah Karyawan
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('employees.index') }}" class="bg-white rounded-lg shadow-sm p-4 mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
        <div class="md:col-span-2">
            <label for="search" class="block text-xs font-medium text-gray-600 mb-1">Cari Karyawan</label>
            <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="NIK, nama, email, atau jabatan"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
        </div>

        @if (auth()->user()->isDirector())
            <div>
                <label for="department" class="block text-xs font-medium text-gray-600 mb-1">Divisi</label>
                <select id="department" name="department"
                        class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
                    <option value="">Semua Divisi</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept }}" @selected(($filters['department'] ?? '') === $dept)>{{ $dept }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="status" class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select id="status" name="status"
                    class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit"
                    class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800">
                Filter
            </button>
            <a href="{{ route('employees.index') }}"
               class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel Karyawan --}}
    <div class="bg-white rounded-lg shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-4 py-3">NIK &amp; Nama</th>
                    <th class="px-4 py-3">Divisi &amp; Jabatan</th>
                    <th class="px-4 py-3">Telegram Chat ID</th>
                    <th class="px-4 py-3">Akun &amp; Role</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($employees as $employee)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $employee->name }}</div>
                            <div class="text-xs text-gray-500">{{ $employee->nik }} &bull; {{ $employee->email }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800">{{ $employee->department }}</div>
                            <div class="text-xs text-gray-500">{{ $employee->position }} ({{ $employee->tasks_count }} tugas)</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($employee->telegram_chat_id)
                                <span class="font-mono text-xs text-gray-700">{{ $employee->telegram_chat_id }}</span>
                            @else
                                <span class="text-xs text-amber-600">Belum diisi</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($employee->user)
                                <span class="inline-block rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 uppercase">
                                    {{ $employee->user->role }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400">Belum ada akun</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $employee->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                {{ $employee->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right space-x-3">
                            <a href="{{ route('employees.edit', $employee) }}" class="text-blue-600 hover:underline">Edit</a>

                            @if ((int) $employee->id !== (int) auth()->user()->employee_id)
                                <form method="POST" action="{{ route('employees.toggle-status', $employee) }}" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-amber-600 hover:underline">
                                        {{ $employee->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('employees.destroy', $employee) }}" class="inline"
                                      onsubmit="return confirm('Yakin ingin menghapus karyawan ini? Semua tugas terkait juga akan ikut terhapus.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                            Belum ada data karyawan yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $employees->links() }}
    </div>
@endsection
