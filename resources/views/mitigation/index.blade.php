@extends('layouts.app')

@section('title', 'Pusat Mitigasi & Eskalasi')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Pusat Mitigasi, Reassign PIC &amp; Otorisasi Eskalasi</h1>
        <p class="text-sm text-gray-500">
            Pantau beban kerja tim, limpahkan tugas bottleneck ke PIC lain, dan kelola otorisasi eskalasi kritis.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan KPI --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-red-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Tugas Overdue Aktif</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['overdue_tasks'] }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-amber-500">
            <div class="text-xs font-medium text-gray-500 uppercase">Tier 1 (Warning / Reassign)</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['warning_sent'] }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-rose-600">
            <div class="text-xs font-medium text-gray-500 uppercase">Tier 2 (Surat Teguran PDF)</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['pdf_generated'] }}</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4 border-l-4 border-green-600">
            <div class="text-xs font-medium text-gray-500 uppercase">Kasus Resolved</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $summary['resolved'] }}</div>
        </div>
    </div>

    {{-- Matriks Beban Kerja per Divisi (Khusus Direktur) --}}
    @if ($isDirector && $divisionMatrix->isNotEmpty())
        <div class="bg-white rounded-lg shadow-sm p-5 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">Matriks Bottleneck &amp; Beban Kerja Lintas Divisi</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-2">Divisi</th>
                            <th class="px-4 py-2">PIC Aktif</th>
                            <th class="px-4 py-2">Tugas Aktif</th>
                            <th class="px-4 py-2">Overdue</th>
                            <th class="px-4 py-2">Kepatuhan SLA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($divisionMatrix as $row)
                            <tr>
                                <td class="px-4 py-2 font-medium text-gray-900">{{ $row['department'] }}</td>
                                <td class="px-4 py-2">{{ $row['headcount'] }} orang</td>
                                <td class="px-4 py-2">{{ $row['active_tasks'] }}</td>
                                <td class="px-4 py-2 font-semibold {{ $row['overdue_tasks'] > 0 ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $row['overdue_tasks'] }}
                                </td>
                                <td class="px-4 py-2">{{ $row['sla_rate'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Daftar Tugas Bottleneck + Form Reassign PIC & Otorisasi Direktur --}}
    <div class="bg-white rounded-lg shadow-sm p-5 mb-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Daftar Tugas Bottleneck (Overdue)</h2>

        @forelse ($bottleneckTasks as $task)
            @php
                $daysLate = max(0, (int) $task->due_date?->diffInDays(today(), false));
            @endphp
            <div class="border border-gray-200 rounded-lg p-4 mb-4 last:mb-0">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-2 mb-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-semibold text-gray-900">{{ $task->title }}</span>
                            <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                                Telat {{ $daysLate }} hari
                            </span>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            Kode: {{ $task->task_code ?? '-' }}
                            &bull; PIC Saat Ini: <strong>{{ $task->employee?->name ?? '-' }}</strong> ({{ $task->employee?->department ?? '-' }})
                            &bull; Deadline: {{ $task->due_date?->format('d M Y') }}
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 {{ $isDirector ? 'lg:grid-cols-2' : '' }} gap-4 pt-3 border-t border-gray-100">
                    {{-- Form Reassign PIC --}}
                    <form method="POST" action="{{ route('mitigation.reassign', $task) }}" class="bg-gray-50 rounded-md p-3 space-y-2">
                        @csrf
                        <div class="text-xs font-semibold uppercase text-gray-700">Reassign PIC (Pelimpahan Tugas)</div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <select name="new_employee_id" required
                                    class="w-full rounded border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                                <option value="">-- Pilih PIC Baru --</option>
                                @foreach ($employeeWorkloads as $candidate)
                                    @if ($candidate->id !== $task->employee_id)
                                        <option value="{{ $candidate->id }}">
                                            {{ $candidate->name }} ({{ $candidate->department }} - {{ $candidate->workload_level }}, {{ $candidate->active_tasks_count }} aktif)
                                        </option>
                                    @endif
                                @endforeach
                            </select>

                            <input type="date" name="new_due_date"
                                   title="Deadline baru (opsional)"
                                   class="w-full rounded border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                        </div>

                        <div class="flex gap-2">
                            <input type="text" name="reason" required placeholder="Alasan pelimpahan (misal: PIC lama overload)"
                                   class="flex-1 rounded border border-gray-300 bg-white px-2.5 py-1.5 text-xs">
                            <button type="submit"
                                    class="rounded bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700 whitespace-nowrap">
                                Limpahkan
                            </button>
                        </div>
                    </form>

                    {{-- Form Otorisasi Eskalasi (Khusus Direktur) --}}
                    @if ($isDirector)
                        <form method="POST" action="{{ route('mitigation.resolve', $task) }}" class="bg-emerald-50 rounded-md p-3 space-y-2">
                            @csrf
                            <div class="text-xs font-semibold uppercase text-emerald-800">Konsol Otorisasi Direktur (Resolve)</div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <select name="action" required
                                        class="w-full rounded border border-emerald-300 bg-white px-2.5 py-1.5 text-xs">
                                    <option value="extend_deadline">Perpanjang Deadline</option>
                                    <option value="keep_in_progress">Lanjutkan (In Progress)</option>
                                    <option value="mark_completed">Tandai Selesai</option>
                                </select>

                                <input type="date" name="new_due_date"
                                       title="Wajib diisi jika pilih Perpanjang Deadline"
                                       class="w-full rounded border border-emerald-300 bg-white px-2.5 py-1.5 text-xs">
                            </div>

                            <div class="flex gap-2">
                                <input type="text" name="resolution_note" required placeholder="Catatan otorisasi / keputusan direktur"
                                       class="flex-1 rounded border border-emerald-300 bg-white px-2.5 py-1.5 text-xs">
                                <button type="submit"
                                        class="rounded bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 whitespace-nowrap">
                                    Setujui &amp; Resolve
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500 py-4 text-center">Tidak ada tugas overdue yang membutuhkan mitigasi saat ini.</p>
        @endforelse
    </div>

    {{-- Beban Kerja PIC & Riwayat Log Eskalasi --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-lg shadow-sm p-5">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">Kapasitas Beban Kerja PIC Aktif</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-xs">
                    <thead class="bg-gray-50 text-left uppercase text-gray-500">
                        <tr>
                            <th class="px-3 py-2">Karyawan</th>
                            <th class="px-3 py-2">Aktif</th>
                            <th class="px-3 py-2">Overdue</th>
                            <th class="px-3 py-2">Status Beban</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($employeeWorkloads as $emp)
                            @php
                                $loadBadge = match ($emp->workload_level) {
                                    'Overload' => 'bg-red-100 text-red-800',
                                    'Padat' => 'bg-amber-100 text-amber-800',
                                    default => 'bg-green-100 text-green-800',
                                };
                            @endphp
                            <tr>
                                <td class="px-3 py-2">
                                    <div class="font-medium text-gray-900">{{ $emp->name }}</div>
                                    <div class="text-gray-500">{{ $emp->department }}</div>
                                </td>
                                <td class="px-3 py-2">{{ $emp->active_tasks_count }}</td>
                                <td class="px-3 py-2">{{ $emp->overdue_tasks_count }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-full px-2 py-0.5 font-medium {{ $loadBadge }}">{{ $emp->workload_level }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-5">
            <h2 class="text-lg font-semibold text-gray-900 mb-3">Riwayat Log Mitigasi &amp; Eskalasi Terbaru</h2>
            <div class="space-y-3 text-xs">
                @forelse ($recentLogs as $log)
                    <div class="border-l-2 border-blue-500 pl-3 py-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-gray-900">
                                {{ $log->channel_used }} ({{ $log->escalation_level }})
                            </span>
                            <span class="text-gray-400">{{ $log->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        <div class="text-gray-700 mt-0.5">{{ $log->message_payload }}</div>
                        <div class="text-gray-400 mt-0.5">Tugas: {{ $log->task?->title ?? '-' }}</div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center py-4">Belum ada riwayat log mitigasi.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
