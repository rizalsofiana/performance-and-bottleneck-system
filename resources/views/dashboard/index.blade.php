@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold">Dashboard Pemantauan Kinerja</h1>

        @if (in_array(auth()->user()->role, ['director', 'hr_hod']))
            <button id="voice-mic-btn" type="button"
                class="flex items-center gap-2 rounded-full bg-blue-600 text-white px-5 py-3 shadow hover:bg-blue-700 transition">
                🎤 <span>Voice Command</span>
            </button>
        @endif
    </div>

    @if (in_array(auth()->user()->role, ['director', 'hr_hod']))
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <p id="voice-status" class="text-sm text-gray-500">Klik tombol mikrofon lalu ucapkan perintah, contoh: "tampilkan tugas overdue minggu ini".</p>
            <p id="voice-transcript" class="text-sm text-gray-800 font-medium mt-1"></p>
            <p class="text-xs text-gray-400 mt-1">Intent terdeteksi: <span id="voice-intent">-</span></p>

            <div id="voice-result" class="mt-4 overflow-x-auto hidden">
                <table id="voice-result-table" class="w-full text-sm">
                    <thead></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Total Tugas</p>
            <p class="text-2xl font-bold">{{ $totalTasks }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Overdue</p>
            <p class="text-2xl font-bold text-red-600">{{ $statusCounts['overdue'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">In Progress</p>
            <p class="text-2xl font-bold text-blue-600">{{ $statusCounts['in_progress'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-500">Completion Rate</p>
            <p class="text-2xl font-bold text-green-600">{{ $completionRate }}%</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="bg-white rounded-lg shadow p-4">
            <h2 class="font-semibold mb-2">Distribusi Status Tugas</h2>
            <div class="h-64">
                <canvas id="chart-status-tugas"
                    data-labels='{{ json_encode(array_map('ucfirst', array_keys($statusCounts))) }}'
                    data-values='{{ json_encode(array_values($statusCounts)) }}'></canvas>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <h2 class="font-semibold mb-2">Overdue per Department</h2>
            <div class="h-64">
                <canvas id="chart-overdue-department"
                    data-labels='{{ json_encode($overdueByDepartment->keys()) }}'
                    data-values='{{ json_encode($overdueByDepartment->values()) }}'></canvas>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <h2 class="font-semibold mb-2">Tren Eskalasi Bottleneck</h2>
            <div class="h-64">
                <canvas id="chart-bottleneck-trend"
                    data-labels='{{ json_encode($bottleneckTrend->keys()) }}'
                    data-values='{{ json_encode($bottleneckTrend->values()) }}'></canvas>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-4">
        <h2 class="font-semibold mb-4">Tugas Kritis (Overdue)</h2>

        @if ($criticalTasks->isEmpty())
            <p class="text-sm text-gray-400">Tidak ada tugas overdue saat ini. 🎉</p>
        @else
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-2 pr-4">Kode</th>
                        <th class="py-2 pr-4">Judul</th>
                        <th class="py-2 pr-4">PIC</th>
                        <th class="py-2 pr-4">Department</th>
                        <th class="py-2 pr-4">Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($criticalTasks as $task)
                        <tr class="border-t">
                            <td class="py-2 pr-4">{{ $task->task_code ?? '-' }}</td>
                            <td class="py-2 pr-4">{{ $task->title }}</td>
                            <td class="py-2 pr-4">{{ $task->employee?->name }}</td>
                            <td class="py-2 pr-4">{{ $task->employee?->department }}</td>
                            <td class="py-2 pr-4 text-red-600">{{ $task->due_date->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
