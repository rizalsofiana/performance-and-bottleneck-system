@extends('layouts.app')

@section('title', 'Audit Trail Eskalasi')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Audit Trail &amp; Riwayat Eskalasi (Bottleneck Logs)</h1>
        <p class="text-sm text-gray-500">
            Rekam jejak seluruh pengiriman notifikasi Telegram/Email dari n8n serta tindakan mitigasi, Reassign PIC, dan Proteksi SLA.
        </p>
    </div>

    {{-- Filter Audit Trail --}}
    <form method="GET" action="{{ route('audit-trail.index') }}" class="bg-white rounded-lg shadow-sm p-4 mb-6 grid grid-cols-1 md:grid-cols-6 gap-3">
        <div class="md:col-span-2">
            <label for="search" class="block text-xs font-medium text-gray-600 mb-1">Cari Log / Tugas / PIC</label>
            <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Kata kunci pesan, judul tugas, atau nama PIC"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
        </div>

        <div>
            <label for="escalation_level" class="block text-xs font-medium text-gray-600 mb-1">Level Eskalasi</label>
            <select id="escalation_level" name="escalation_level"
                    class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
                <option value="">Semua Level</option>
                <option value="warning_sent" @selected(($filters['escalation_level'] ?? '') === 'warning_sent')>Warning Sent</option>
                <option value="pdf_generated" @selected(($filters['escalation_level'] ?? '') === 'pdf_generated')>PDF Generated</option>
                <option value="resolved" @selected(($filters['escalation_level'] ?? '') === 'resolved')>Resolved</option>
            </select>
        </div>

        <div>
            <label for="channel" class="block text-xs font-medium text-gray-600 mb-1">Channel</label>
            <select id="channel" name="channel"
                    class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
                <option value="">Semua Channel</option>
                @foreach ($channels as $ch)
                    <option value="{{ $ch }}" @selected(($filters['channel'] ?? '') === $ch)>{{ $ch }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="from" class="block text-xs font-medium text-gray-600 mb-1">Dari Tanggal</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
        </div>

        <div>
            <label for="to" class="block text-xs font-medium text-gray-600 mb-1">Sampai Tanggal</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}"
                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm">
        </div>

        <div class="md:col-span-6 flex items-center gap-2 pt-1">
            <button type="submit"
                    class="rounded-md bg-gray-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-gray-800">
                Terapkan Filter
            </button>
            <a href="{{ route('audit-trail.index') }}"
               class="rounded-md border border-gray-300 px-4 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel Audit Trail --}}
    <div class="bg-white rounded-lg shadow-sm overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Level &amp; Channel</th>
                    <th class="px-4 py-3">Tugas &amp; PIC</th>
                    <th class="px-4 py-3">Detail Pesan / Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($logs as $log)
                    @php
                        $levelBadge = match ($log->escalation_level) {
                            'resolved' => 'bg-green-100 text-green-800',
                            'pdf_generated' => 'bg-red-100 text-red-800',
                            default => 'bg-amber-100 text-amber-800',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-500">
                            {{ $log->created_at?->format('d M Y H:i') }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ $levelBadge }}">
                                {{ $log->escalation_level }}
                            </span>
                            <div class="text-xs text-gray-600 mt-1">{{ $log->channel_used }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $log->task?->title ?? '-' }}</div>
                            <div class="text-xs text-gray-500">
                                {{ $log->task?->employee?->name ?? '-' }} ({{ $log->task?->employee?->department ?? '-' }})
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-700 text-xs max-w-md">
                            {{ $log->message_payload ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                            Belum ada riwayat log eskalasi yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
@endsection
