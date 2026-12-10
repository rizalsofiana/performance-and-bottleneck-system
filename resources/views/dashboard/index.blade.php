@extends('layouts.app')

@section('title', 'Dashboard Pemantauan Kinerja - ' . config('app.name', 'SmartHRIS'))

@section('content')
@php
    $user = auth()->user();
    $role = $user?->role ?? '';
    $canUseVoice = in_array($role, ['director', 'hr_hod']);

    $pendingCount = $statusCounts['pending'] ?? 0;
    $inProgressCount = $statusCounts['in_progress'] ?? 0;
    $completedCount = $statusCounts['completed'] ?? 0;
    $overdueCount = $statusCounts['overdue'] ?? 0;
    $totalTaskCount = $totalTasks ?? 0;
    $rateCount = $completionRate ?? 0;

    $deptCollection = collect($overdueByDepartment ?? []);
    $trendCollection = collect($bottleneckTrend ?? []);
    $criticalList = collect($criticalTasks ?? []);

    $overduePct = $totalTaskCount > 0 ? round(($overdueCount / $totalTaskCount) * 100, 1) : 0;
    $completedPct = $totalTaskCount > 0 ? round(($completedCount / $totalTaskCount) * 100, 1) : 0;
    $inProgressPct = $totalTaskCount > 0 ? round(($inProgressCount / $totalTaskCount) * 100, 1) : 0;

    $tier1List = $criticalList->filter(function ($t) {
        if (empty($t->due_date)) return false;
        $days = \Carbon\Carbon::parse($t->due_date)->startOfDay()->diffInDays(now()->startOfDay(), false);
        return $days >= 1 && $days <= 2;
    });

    $tier2List = $criticalList->filter(function ($t) {
        if (empty($t->due_date)) return false;
        $days = \Carbon\Carbon::parse($t->due_date)->startOfDay()->diffInDays(now()->startOfDay(), false);
        return $days >= 3;
    });

    $tier1Count = $tier1List->count();
    $tier2Count = $tier2List->count();
@endphp

<div class="min-h-screen bg-[#f4f7fb] text-slate-900 pb-14">

    {{-- Top Telemetry Bar --}}
    <div class="bg-[#060d1c] text-slate-300 border-b border-slate-800/90 px-4 sm:px-6 lg:px-8 py-2 text-[11px] font-mono">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                <span class="inline-flex items-center gap-1.5 text-emerald-400">
                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                    PHP Laravel {{ app()->version() }}
                </span>
                <span class="text-slate-400">
                    Role Scope: <strong class="text-slate-100 uppercase">{{ str_replace('_', ' ', $role ?: 'guest') }}</strong>
                </span>
                <span class="hidden sm:inline text-slate-400">
                    Completion: <strong class="text-sky-400">{{ $rateCount }}%</strong>
                </span>
            </div>
            <div class="text-slate-400">
                <span>SmartHRIS Telemetry • {{ now()->format('d M Y H:i') }} WIB</span>
            </div>
        </div>
    </div>

    {{-- Top Navigation Bar --}}
    <header class="bg-white border-b border-slate-200/90 sticky top-0 z-30 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6">
                <a href="{{ \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard') : '#' }}" class="flex items-center gap-3 shrink-0">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0038a8] text-white shadow-sm">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="4" width="6" height="6" rx="1"></rect>
                            <rect x="14" y="14" width="6" height="6" rx="1"></rect>
                            <path d="M10 7h4v7"></path>
                            <path d="M7 10v4h7"></path>
                        </svg>
                    </div>
                    <div class="leading-tight">
                        <div class="flex items-center gap-1.5">
                            <span class="font-bold text-base tracking-tight text-slate-900">SmartHRIS</span>
                            <span class="rounded bg-blue-50 border border-blue-200/70 px-1.5 py-0.5 text-[10px] font-bold text-[#0038a8] uppercase">Core</span>
                        </div>
                        <span class="text-[11px] text-slate-500 hidden md:block">Performance &amp; Bottleneck Tracking</span>
                    </div>
                </a>

                <nav class="hidden lg:flex items-center gap-1 text-xs font-semibold">
                    <a href="#section-overview" class="rounded-full bg-[#0038a8] text-white px-3.5 py-1.5">Dashboard</a>
                    <a href="#section-charts" class="rounded-full text-slate-600 hover:bg-slate-100 px-3.5 py-1.5 transition">Matriks Bottleneck</a>
                    <a href="#section-escalations" class="rounded-full text-slate-600 hover:bg-slate-100 px-3.5 py-1.5 transition">Mitigasi &amp; Eskalasi</a>
                    <a href="#section-table" class="rounded-full text-slate-600 hover:bg-slate-100 px-3.5 py-1.5 transition">Daftar Tugas Kritis</a>
                </nav>
            </div>
        </div>
    </header>

    <main id="section-overview" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-6">

        {{-- Voice Query Engine Dark Navy Console --}}
        @if($canUseVoice)
            <section class="rounded-2xl bg-gradient-to-br from-[#071024] via-[#0b1736] to-[#08132b] border border-blue-950/90 text-white shadow-[0_18px_40px_rgba(7,16,36,0.22)] overflow-hidden">
                <div class="p-5 sm:p-6 space-y-5">
                    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-5">
                        <div class="flex items-start gap-4">
                            <button
                                id="voice-mic-btn"
                                type="button"
                                aria-label="Aktifkan Voice Command"
                                class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#2563eb] hover:bg-[#1d4ed8] text-white shadow-[0_0_24px_rgba(37,99,235,0.55)] border border-blue-400/30 transition cursor-pointer"
                            >
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
                                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                                    <line x1="12" y1="19" x2="12" y2="22"></line>
                                </svg>
                            </button>

                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="rounded-md bg-[#172554] border border-blue-700/60 px-2.5 py-0.5 text-[10px] font-mono font-bold tracking-wider text-blue-300 uppercase">
                                        VOICE QUERY ENGINE (WEB SPEECH API)
                                    </span>
                                    <span id="voice-status" class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-400">
                                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                        Mic Ready
                                    </span>
                                </div>

                                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-white pt-0.5">
                                    "Tampilkan task overdue minggu ini"
                                </h1>
                                <p class="text-xs font-mono text-slate-400">
                                    Native STT Engine • Automatic Pattern Extraction to Laravel REST API
                                </p>
                                <p id="voice-transcript" class="text-sm font-semibold text-sky-300 min-h-[1.25rem]"></p>
                            </div>
                        </div>

                        {{-- Right Benchmark Box --}}
                        <div class="rounded-xl bg-[#091329]/90 border border-slate-800/90 px-4 py-3 flex items-center justify-between xl:justify-end gap-5 shrink-0">
                            <div class="text-[10px] font-mono uppercase tracking-wider text-slate-500 leading-relaxed">
                                <div>AUDIO AMPLITUDE</div>
                                <div class="text-slate-400 mt-1">INTENT: <span id="voice-intent" class="text-amber-300 font-semibold">-</span></div>
                            </div>
                            <div class="h-9 w-px bg-slate-800"></div>
                            <div class="text-right font-mono leading-tight">
                                <div class="text-[10px] uppercase tracking-wider text-slate-400">EXECUTION BENCHMARK</div>
                                <div class="text-xs font-bold text-emerald-400 mt-0.5">Latency: 1.2 detik</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">Chart.js Rendered</div>
                            </div>
                        </div>
                    </div>

                    {{-- Simulasi Query Cepat --}}
                    <div class="pt-3 border-t border-slate-800/80 flex flex-wrap items-center gap-2">
                        <span class="text-xs font-mono text-slate-400 mr-1">Simulasi Query Cepat:</span>

                        <button
                            type="button"
                            data-sample-query="Tampilkan task overdue minggu ini"
                            class="voice-preset-btn inline-flex items-center gap-1.5 rounded-lg bg-[#172554] hover:bg-[#1e3a8a] border border-blue-500/40 px-3 py-1.5 text-xs font-medium text-blue-100 transition whitespace-nowrap"
                        >
                            <span>🎙️</span>
                            <span>"Task overdue minggu ini"</span>
                        </button>

                        <button
                            type="button"
                            data-sample-query="Bottleneck divisi IT bulan ini"
                            class="voice-preset-btn inline-flex items-center gap-1.5 rounded-lg bg-[#111c36] hover:bg-[#18284b] border border-slate-700/80 px-3 py-1.5 text-xs font-medium text-slate-200 transition whitespace-nowrap"
                        >
                            <span>🎙️</span>
                            <span>"Bottleneck divisi IT bulan ini"</span>
                        </button>

                        <button
                            type="button"
                            data-sample-query="Task overdue >= 3 hari"
                            class="voice-preset-btn inline-flex items-center gap-1.5 rounded-lg bg-[#2a0d19] hover:bg-[#3d1224] border border-rose-500/40 px-3 py-1.5 text-xs font-medium text-rose-200 transition whitespace-nowrap"
                        >
                            <span>🎙️</span>
                            <span>"Task overdue ≥ 3 hari"</span>
                        </button>

                        <button
                            type="button"
                            data-sample-query="Divisi Marketing"
                            class="voice-preset-btn inline-flex items-center gap-1.5 rounded-lg bg-[#111c36] hover:bg-[#18284b] border border-slate-700/80 px-3 py-1.5 text-xs font-medium text-slate-200 transition whitespace-nowrap"
                        >
                            <span>🎙️</span>
                            <span>"Divisi Marketing"</span>
                        </button>
                    </div>

                    <div id="report-result" class="text-xs sm:text-sm text-slate-200 pt-3 border-t border-slate-800/80 empty:hidden"></div>
                </div>

                {{-- Bottom Pipeline Strip --}}
                <div class="bg-[#050b18] border-t border-slate-800/90 px-5 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 text-[11px] font-mono">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                        <span class="text-sky-400">
                            <strong class="text-slate-400 font-normal">STT Browser:</strong> Speech-to-Text captured (Native, 0ms)
                        </span>
                        <span class="text-violet-300 inline-flex items-center gap-1.5">
                            <span class="text-slate-400">n8n Webhook:</span>
                            <code class="rounded bg-[#1e1b4b] border border-indigo-500/30 px-2 py-0.5 text-[10px] text-indigo-200">
                                {"intent":"get_overdue_tasks","scope":"{{ $role ?: 'all' }}"}
                            </code>
                        </span>
                    </div>
                    <div class="text-emerald-400 truncate max-w-full sm:max-w-md">
                        <span class="text-slate-400">SQL Eloquent:</span> SELECT status, count(*) FROM tasks GROUP BY status
                    </div>
                </div>
            </section>
        @endif

        {{-- 4 KPI Cards --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Active Tasks</span>
                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">{{ $rateCount }}% Done</span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-2.5">
                    <span class="text-3xl font-extrabold text-slate-900">{{ $totalTaskCount }}</span>
                    <span class="text-xs font-semibold text-emerald-600">{{ $completedPct }}% Completed</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        {{ $completedCount }} Selesai
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full bg-sky-500"></span>
                        {{ $inProgressCount }} Proses
                    </span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-amber-200/90 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Total Bottleneck / Overdue</span>
                    <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">{{ $overduePct }}% Tasks</span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-2.5">
                    <span class="text-3xl font-extrabold text-amber-600">{{ $overdueCount }}</span>
                    <span class="text-xs font-medium text-amber-700">Perlu Tindak Lanjut</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-amber-100/80 text-xs text-slate-500">
                    Pending antrean: <strong class="text-slate-700">{{ $pendingCount }}</strong> tugas
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-blue-200/90 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#0038a8]">Tier 1: Overdue 1–2 Hari</span>
                    <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-[#0038a8]">Telegram Bot</span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-2.5">
                    <span class="text-3xl font-extrabold text-[#0038a8]">{{ $tier1Count }}</span>
                    <span class="text-xs font-medium text-slate-500">Alerts Queue</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-blue-100/80 text-xs text-slate-500">
                    Notifikasi pengingat awal keterlambatan
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-rose-200/90 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Tier 2: Overdue ≥ 3 Hari</span>
                    <span class="rounded-md bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">Critical Escalation</span>
                </div>
                <div class="mt-2.5 flex items-baseline gap-2.5">
                    <span class="text-3xl font-extrabold text-rose-600">{{ $tier2Count }}</span>
                    <span class="text-xs font-medium text-rose-700">SMTP / Report</span>
                </div>
                <div class="mt-3 pt-2.5 border-t border-rose-100/80 text-xs text-slate-500">
                    Eskalasi prioritas tinggi ke manajemen
                </div>
            </div>
        </section>

        {{-- Row 1 Charts: Distribusi Per Divisi + n8n Execution Listener --}}
        <section id="section-charts" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Distribusi Hambatan Kerja Per Divisi (Overdue Tasks)</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Visualisasi Chart.js berdasarkan jumlah tugas overdue per departemen</p>
                        </div>
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 self-start sm:self-auto">
                            {{ $deptCollection->count() }} Divisi Terdeteksi
                        </span>
                    </div>

                    <div class="relative h-72 w-full">
                        <canvas id="bottleneckChart"></canvas>
                    </div>
                </div>

                @if($deptCollection->isNotEmpty())
                    <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach($deptCollection as $deptName => $deptTotal)
                            <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-3.5 py-2.5">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $deptName }}</p>
                                <p class="text-sm font-extrabold text-[#0038a8] mt-0.5">{{ $deptTotal }} Task</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Overdue aktif</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- n8n Execution Listener Card --}}
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm flex flex-col justify-between space-y-4">
                <div class="space-y-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">n8n Execution Listener</h2>
                            <p class="text-xs text-slate-500 font-mono mt-0.5">Webhook Node: /v1/voice-query</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 whitespace-nowrap">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            LIVE 24/7
                        </span>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3 text-xs space-y-1">
                        <div class="flex items-center justify-between font-mono text-[11px]">
                            <span class="font-bold text-[#0038a8]">[VOICE-ENGINE]</span>
                            <span class="text-slate-400">Ready</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">
                            Query suara &amp; filter cepat diproses ke endpoint dashboard untuk meninjau bottleneck tim.
                        </p>
                    </div>

                    <div class="rounded-xl bg-amber-50/70 border border-amber-200/80 p-3 text-xs space-y-1">
                        <div class="flex items-center justify-between font-mono text-[11px]">
                            <span class="font-bold text-amber-800">[TIER-1 DISPATCH]</span>
                            <span class="text-amber-700">1–2 Hari</span>
                        </div>
                        <p class="text-slate-700 leading-relaxed">
                            Pengingat awal untuk tugas terlambat 1–2 hari ({{ $tier1Count }} item pada antrean kritis).
                        </p>
                    </div>

                    <div class="rounded-xl bg-rose-50/70 border border-rose-200/80 p-3 text-xs space-y-1">
                        <div class="flex items-center justify-between font-mono text-[11px]">
                            <span class="font-bold text-rose-800">[TIER-2 CRITICAL]</span>
                            <span class="text-rose-700">≥ 3 Hari</span>
                        </div>
                        <p class="text-slate-700 leading-relaxed">
                            Eskalasi lanjutan untuk tugas terlambat ≥ 3 hari ({{ $tier2Count }} item pada antrean kritis).
                        </p>
                    </div>
                </div>

                <div class="rounded-xl bg-[#071024] text-slate-200 px-3.5 py-2.5 flex items-center justify-between text-[11px] font-mono">
                    <span class="text-slate-400">Escalation Scan</span>
                    <span class="text-sky-400 font-semibold">Daily 08:00 WIB</span>
                </div>
            </div>
        </section>

        {{-- Row 2 Charts: Proporsi Status (Donut) + Tren Bottleneck (Line) --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h2 class="text-base font-bold text-slate-900">Proporsi Status Tugas</h2>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                            Total {{ $totalTaskCount }} Task
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Segmentasi tugas completed, in progress, pending, dan overdue</p>
                </div>

                <div class="relative h-56 w-full flex items-center justify-center">
                    <canvas id="statusProportionChart"></canvas>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-slate-100 text-xs">
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                            Completed
                        </span>
                        <span class="font-bold text-slate-900">{{ $completedCount }} ({{ $completedPct }}%)</span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-sky-500"></span>
                            In Progress
                        </span>
                        <span class="font-bold text-slate-900">{{ $inProgressCount }} ({{ $inProgressPct }}%)</span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                            Pending
                        </span>
                        <span class="font-bold text-slate-900">{{ $pendingCount }}</span>
                    </div>
                    <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                        <span class="inline-flex items-center gap-2 text-slate-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                            Overdue
                        </span>
                        <span class="font-bold text-rose-600">{{ $overdueCount }} ({{ $overduePct }}%)</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <h2 class="text-base font-bold text-slate-900">Tren Bottleneck Mingguan</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-bold text-[#0038a8]">
                            BottleneckLog
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Akumulasi log bottleneck per minggu berdasarkan data database</p>
                </div>

                <div class="relative h-56 w-full">
                    <canvas id="bottleneckTrendChart"></canvas>
                </div>

                <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-3 flex items-center justify-between text-xs text-slate-600">
                    <span>Periode tercatat: <strong class="text-slate-800">{{ $trendCollection->count() }} minggu</strong></span>
                    <span>Overdue aktif: <strong class="text-rose-600">{{ $overdueCount }} tugas</strong></span>
                </div>
            </div>
        </section>

        {{-- Tabel Daftar Tugas Kritis --}}
        <section id="section-table" class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Tugas Kritis &amp; Bottleneck Tracking</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Menampilkan maksimal 10 tugas overdue terprioritas berdasarkan tenggat waktu (due_date).
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input
                        id="filter-task-search"
                        type="text"
                        placeholder="Cari nama tugas atau PIC..."
                        class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs text-slate-800 placeholder:text-slate-400 focus:border-[#0038a8] focus:bg-white focus:outline-none"
                    />
                    <select
                        id="filter-task-dept"
                        class="rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs text-slate-800 focus:border-[#0038a8] focus:bg-white focus:outline-none"
                    >
                        <option value="">Semua Divisi</option>
                        @foreach($deptCollection->keys() as $deptOption)
                            <option value="{{ strtolower($deptOption) }}">{{ $deptOption }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table id="critical-tasks-table" class="min-w-[860px] w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">Nama Tugas</th>
                            <th class="py-3 px-4">Penanggung Jawab (PIC)</th>
                            <th class="py-3 px-4">Divisi</th>
                            <th class="py-3 px-4">Due Date</th>
                            <th class="py-3 px-4">Keterlambatan</th>
                            <th class="py-3 px-4">Tier Eskalasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm text-slate-700">
                        @forelse($criticalList as $task)
                            @php
                                $taskTitle = $task->title ?? $task->name ?? 'Tugas #' . $task->id;
                                $picName = $task->employee?->name ?? '-';
                                $picDept = $task->employee?->department ?? 'Tidak diketahui';
                                $dueCarbon = !empty($task->due_date) ? \Carbon\Carbon::parse($task->due_date) : null;
                                $dueFormatted = $dueCarbon ? $dueCarbon->format('d M Y') : '-';
                                $lateDays = $dueCarbon ? max(0, (int) $dueCarbon->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;

                                if ($lateDays >= 3) {
                                    $tierLabel = 'Tier 2: Eskalasi Kritis';
                                    $tierClass = 'bg-rose-100 text-rose-700';
                                } elseif ($lateDays >= 1) {
                                    $tierLabel = 'Tier 1: Alert Awal';
                                    $tierClass = 'bg-amber-100 text-amber-800';
                                } else {
                                    $tierLabel = 'Overdue';
                                    $tierClass = 'bg-slate-100 text-slate-700';
                                }
                            @endphp
                            <tr
                                class="task-row hover:bg-slate-50/80 transition"
                                data-search="{{ strtolower($taskTitle . ' ' . $picName) }}"
                                data-dept="{{ strtolower($picDept) }}"
                            >
                                <td class="py-3.5 px-4 font-semibold text-slate-900">
                                    {{ $taskTitle }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    {{ $picName }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-[#0038a8]">
                                        {{ $picDept }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-slate-600">
                                    {{ $dueFormatted }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        {{ $lateDays > 0 ? $lateDays . ' Hari Overdue' : 'Overdue' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tierClass }}">
                                        {{ $tierLabel }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-500">
                                    Tidak ada tugas berstatus overdue pada cakupan akses Anda saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Escalation Channels Summary (Tier 1 & Tier 2) --}}
        <section id="section-escalations" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-amber-200/90 p-5 sm:p-6 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-700">Tier 1 • Overdue 1–2 Hari</span>
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                        {{ $tier1Count }} Item Kritis
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900">Telegram Alert Hub</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Jalur notifikasi pengingat awal untuk tugas yang melewati tenggat 1 sampai 2 hari agar PIC segera memperbarui progres pekerjaan.
                </p>
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Notifikasi Ringan Berkelanjutan</span>
                    <span class="font-semibold text-amber-700">Auto-repeat: +24 jam</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-rose-200/90 p-5 sm:p-6 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-rose-700">Tier 2 • Overdue ≥ 3 Hari</span>
                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                        {{ $tier2Count }} Item Kritis
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900">PDF Escalation via Email (SMTP)</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Jalur eskalasi tingkat lanjut untuk tugas terlambat minimal 3 hari agar mendapat perhatian langsung dari pimpinan dan departemen terkait.
                </p>
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Eskalasi Resmi Tingkat Manajemen</span>
                    <span class="font-semibold text-rose-700">Prioritas Tinggi</span>
                </div>
            </div>
        </section>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('filter-task-search');
        const deptSelect = document.getElementById('filter-task-dept');
        const taskRows = document.querySelectorAll('.task-row');

        function applyTaskFilters() {
            const q = (searchInput?.value || '').trim().toLowerCase();
            const dept = (deptSelect?.value || '').trim().toLowerCase();

            taskRows.forEach(row => {
                const rowSearch = row.getAttribute('data-search') || '';
                const rowDept = row.getAttribute('data-dept') || '';
                const matchSearch = !q || rowSearch.includes(q);
                const matchDept = !dept || rowDept === dept;
                row.style.display = (matchSearch && matchDept) ? '' : 'none';
            });
        }

        searchInput?.addEventListener('input', applyTaskFilters);
        deptSelect?.addEventListener('change', applyTaskFilters);

        if (typeof Chart === 'undefined') return;

        const deptLabels = @json($deptCollection->keys()->values());
        const deptValues = @json($deptCollection->values()->values());
        const barCanvas = document.getElementById('bottleneckChart');

        if (barCanvas) {
            new Chart(barCanvas, {
                type: 'bar',
                data: {
                    labels: deptLabels.length ? deptLabels : ['Belum Ada Data'],
                    datasets: [{
                        label: 'Overdue Tasks',
                        data: deptValues.length ? deptValues : [0],
                        backgroundColor: '#0038a8',
                        borderRadius: 8,
                        maxBarThickness: 52
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }

        const donutCanvas = document.getElementById('statusProportionChart');
        if (donutCanvas) {
            new Chart(donutCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Completed', 'In Progress', 'Pending', 'Overdue'],
                    datasets: [{
                        data: [
                            {{ $completedCount }},
                            {{ $inProgressCount }},
                            {{ $pendingCount }},
                            {{ $overdueCount }}
                        ],
                        backgroundColor: ['#10b981', '#0ea5e9', '#fbbf24', '#f43f5e'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        const trendLabels = @json($trendCollection->keys()->values());
        const trendValues = @json($trendCollection->values()->values());
        const trendCanvas = document.getElementById('bottleneckTrendChart');

        if (trendCanvas) {
            new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: trendLabels.length ? trendLabels : ['Minggu Ini'],
                    datasets: [{
                        label: 'Bottleneck Logs',
                        data: trendValues.length ? trendValues : [0],
                        borderColor: '#0038a8',
                        backgroundColor: 'rgba(0, 56, 168, 0.12)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3.5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }
    });
</script>
@endsection