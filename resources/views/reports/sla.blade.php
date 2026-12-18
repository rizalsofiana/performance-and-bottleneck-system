@extends('layouts.app')

@section('title', 'Laporan Kepatuhan SLA')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan Kepatuhan SLA &amp; Analisis Keterlambatan</h1>
            <p class="text-sm text-gray-500">
                Rekap persentase ketepatan waktu penyelesaian tugas (SLA), rata-rata keterlambatan (MTTR), dan audit pelanggaran.
            </p>
        </div>

        <div class="flex items-center gap-2 print:hidden">
            <a href="{{ route('reports.sla.export-csv', request()->query()) }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Export CSV (Excel)
            </a>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    {{-- Filter Periode & Divisi --}}
    <form method="GET" action="{{ route('reports.sla') }}" class="bg-white rounded-lg shadow-sm p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3 print:hidden">
        @if ($isDirector)
            <div>
                <label for="department" class="block text-xs font-medium text-gray-600 mb-1">Divisi</label>
                <select id="department" name="department"
                        class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
                    <option value="">Semua Divisi</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept }}" @selected(($filters['department'] ?? '') === $dept)>{{ $dept }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <label for="from" class="block text-xs font-medium text-gray-600 mb-1">Deadline Dari</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
        </div>

        <div>
            <label for="to" class="block text-xs font-medium text-gray-600 mb-1">Deadline Sampai</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit"
                    class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800">
                Terapkan
            </button>
            <a href="{{ route('reports.sla') }}"
               class="rounded-md border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    {{-- KPI Ringkasan SLA --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-blue-600">
            <div class="text-xs font-medium text-gray-500 uppercase">Tingkat Kepatuhan SLA</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['sla_compliance_rate'] }}%</div>
            <div class="text-xs text-gray-500 mt-1">{{ $summary['on_time_tasks'] }} dari {{ $summary['total_tasks'] }} tugas</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-red-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Pelanggaran SLA</div>
            <div class="text-2xl font-bold text-red-600 mt-1">{{ $summary['breached_tasks'] }}</div>
            <div class="text-xs text-gray-500 mt-1">Tugas melewati deadline</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-amber-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Rata-rata Delay (MTTR)</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['avg_delay_days'] }} hari</div>
            <div class="text-xs text-gray-500 mt-1">Untuk tugas terlambat</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-green-600">
            <div class="text-xs font-medium text-gray-500 uppercase">Blocker Terproteksi</div>
            <div class="text-2xl font-bold text-green-700 mt-1">{{ $summary['protected_blockers'] }}</div>
            <div class="text-xs text-gray-500 mt-1">Pengajuan SLA disetujui</div>
        </div>
    </div>

    {{-- Komparasi Kepatuhan SLA per Divisi --}}
    <div class="bg-white rounded-lg shadow-sm p-5 mb-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Komparasi Kepatuhan SLA per Divisi</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-2">Divisi</th>
                        <th class="px-4 py-2">Total Tugas</th>
                        <th class="px-4 py-2">Patuh SLA</th>
                        <th class="px-4 py-2">Melanggar SLA</th>
                        <th class="px-4 py-2">Tingkat SLA</th>
                        <th class="px-4 py-2">Rata-rata Delay</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($divisionBreakdown as $row)
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-900">{{ $row['department'] }}</td>
                            <td class="px-4 py-2">{{ $row['total_tasks'] }}</td>
                            <td class="px-4 py-2 text-green-700">{{ $row['on_time_tasks'] }}</td>
                            <td class="px-4 py-2 {{ $row['breached_tasks'] > 0 ? 'text-red-600 font-semibold' : 'text-gray-600' }}">
                                {{ $row['breached_tasks'] }}
                            </td>
                            <td class="px-4 py-2 font-semibold">{{ $row['sla_rate'] }}%</td>
                            <td class="px-4 py-2">{{ $row['avg_delay_days'] }} hari</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada data tugas pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Matriks Audit Tugas Melanggar SLA --}}
    <div class="bg-white rounded-lg shadow-sm p-5">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Matriks Audit Pelanggaran SLA</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-2">Kode &amp; Tugas</th>
                        <th class="px-4 py-2">PIC &amp; Divisi</th>
                        <th class="px-4 py-2">Deadline</th>
                        <th class="px-4 py-2">Selesai</th>
                        <th class="px-4 py-2">Status</th>
                        <th class="px-4 py-2 text-right">Keterlambatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($breachedTasks as $item)
                        @php $task = $item['task']; @endphp
                        <tr>
                            <td class="px-4 py-2">
                                <div class="font-medium text-gray-900">{{ $task->title }}</div>
                                <div class="text-xs text-gray-500">{{ $task->task_code ?? '-' }} {{ $task->project_name ? '• '.$task->project_name : '' }}</div>
                            </td>
                            <td class="px-4 py-2">
                                <div class="font-medium text-gray-800">{{ $task->employee?->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">{{ $task->employee?->department ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $task->due_date?->format('d M Y') }}</td>
                            <td class="px-4 py-2 whitespace-nowrap">{{ $task->completion_date?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-2 whitespace-nowrap uppercase text-xs">{{ $task->status }}</td>
                            <td class="px-4 py-2 whitespace-nowrap text-right font-semibold text-red-600">
                                +{{ $item['delay_days'] }} hari
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-green-700">
                                Tidak ada pelanggaran SLA pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
