@extends('layouts.app')

@section('title', 'Daftar Tugas')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Manajemen Tugas</h1>
            <p class="text-sm text-gray-500">
                Pantau, filter, dan perbarui progres tugas sesuai hak akses peran Anda.
            </p>
        </div>

        @if ($canManageTasks)
            <a href="{{ route('tasks.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                + Tambah Tugas
            </a>
        @endif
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
    <form method="GET" action="{{ route('tasks.index') }}" class="bg-white rounded-lg shadow-sm p-4 mb-6 grid grid-cols-1 md:grid-cols-6 gap-3">
        <div class="md:col-span-2">
            <label for="search" class="block text-xs font-medium text-gray-600 mb-1">Cari Tugas / Kode / PIC</label>
            <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Judul, PRJ-..., proyek, atau nama PIC"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
        </div>

        <div>
            <label for="status" class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select id="status" name="status"
                    class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
                <option value="">Semua Status</option>
                @foreach (['pending' => 'Pending', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'overdue' => 'Overdue'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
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
            <label for="due_from" class="block text-xs font-medium text-gray-600 mb-1">Deadline Dari</label>
            <input type="date" id="due_from" name="due_from" value="{{ $filters['due_from'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
        </div>

        <div>
            <label for="due_to" class="block text-xs font-medium text-gray-600 mb-1">Deadline Sampai</label>
            <input type="date" id="due_to" name="due_to" value="{{ $filters['due_to'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm focus:border-blue-500 focus:outline-none">
        </div>

        <div class="md:col-span-6 flex items-center gap-2 pt-1">
            <button type="submit"
                    class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800">
                Terapkan Filter
            </button>
            <a href="{{ route('tasks.index') }}"
               class="rounded-md border border-gray-300 px-4 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel Daftar Tugas --}}
    <div class="bg-white rounded-lg shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kode &amp; Tugas</th>
                    <th class="px-4 py-3">PIC &amp; Divisi</th>
                    <th class="px-4 py-3">Deadline</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($tasks as $task)
                    @php
                        $badgeClass = match ($task->status) {
                            'completed' => 'bg-green-100 text-green-800',
                            'in_progress' => 'bg-blue-100 text-blue-800',
                            'overdue' => 'bg-red-100 text-red-800',
                            default => 'bg-gray-100 text-gray-700',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $task->title }}</div>
                            <div class="text-xs text-gray-500">
                                {{ $task->task_code ?? '-' }}
                                @if ($task->project_name)
                                    &bull; {{ $task->project_name }}
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800">{{ $task->employee?->name ?? '-' }}</div>
                            <div class="text-xs text-gray-500">{{ $task->employee?->department ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div>{{ $task->due_date?->format('d M Y') }}</div>
                            @if ($task->completion_date)
                                <div class="text-xs text-green-600">Selesai: {{ $task->completion_date->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <form method="POST" action="{{ route('tasks.update-status', $task) }}" class="inline-flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                    {{ str_replace('_', ' ', ucfirst($task->status)) }}
                                </span>
                                <select name="status" onchange="this.form.submit()" aria-label="Ubah status tugas"
                                        class="rounded border border-gray-300 bg-white px-2 py-1 text-xs text-gray-700">
                                    @foreach (['pending' => 'Pending', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'overdue' => 'Overdue'] as $value => $label)
                                        <option value="{{ $value }}" @selected($task->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right">
                            @if ($canManageTasks)
                                <a href="{{ route('tasks.edit', $task) }}"
                                   class="text-blue-600 hover:underline mr-3">Edit</a>
                                <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="inline"
                                      onsubmit="return confirm('Yakin ingin menghapus tugas ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="text-xs text-gray-400">Ubah via status</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            Belum ada tugas yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $tasks->links() }}
    </div>
@endsection
