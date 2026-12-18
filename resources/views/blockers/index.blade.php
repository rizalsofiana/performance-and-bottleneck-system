@extends('layouts.app')

@section('title', 'Pengajuan Blocker & Proteksi SLA')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Pengajuan Blocker &amp; Proteksi SLA</h1>
        <p class="text-sm text-gray-500">
            Laporkan kendala pekerjaan beserta bukti pendukung untuk mengajukan penyesuaian deadline dan perlindungan SLA.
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

    {{-- Formulir Pengajuan Blocker (muncul jika user punya tugas aktif miliknya sendiri) --}}
    @if ($ownActiveTasks->isNotEmpty())
        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Ajukan Kendala / Blocker Baru</h2>

            <form method="POST" action="{{ route('blockers.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="task_id" class="block text-sm font-medium text-gray-700 mb-1">Tugas yang Terkendala <span class="text-red-500">*</span></label>
                        <select id="task_id" name="task_id" required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                            <option value="">-- Pilih Tugas --</option>
                            @foreach ($ownActiveTasks as $task)
                                <option value="{{ $task->id }}" @selected((string) old('task_id') === (string) $task->id)>
                                    {{ $task->task_code ?? 'TASK' }} - {{ $task->title }} (Deadline: {{ $task->due_date?->format('d M Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori Kendala <span class="text-red-500">*</span></label>
                        <select id="category" name="category" required
                                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="root_cause" class="block text-sm font-medium text-gray-700 mb-1">Detail Akar Masalah &amp; Kronologi <span class="text-red-500">*</span></label>
                    <textarea id="root_cause" name="root_cause" rows="3" required
                              placeholder="Jelaskan kendala yang dihadapi (misal: menunggu akses API vendor / beban kerja overload)..."
                              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">{{ old('root_cause') }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="estimated_delay_days" class="block text-sm font-medium text-gray-700 mb-1">Estimasi Delay (Hari) <span class="text-red-500">*</span></label>
                        <input type="number" id="estimated_delay_days" name="estimated_delay_days" min="1" max="60"
                               value="{{ old('estimated_delay_days', 2) }}" required
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="proposed_due_date" class="block text-sm font-medium text-gray-700 mb-1">Usulan Deadline Baru <span class="text-red-500">*</span></label>
                        <input type="date" id="proposed_due_date" name="proposed_due_date"
                               value="{{ old('proposed_due_date', now()->addDays(3)->toDateString()) }}" required
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="related_party" class="block text-sm font-medium text-gray-700 mb-1">Pihak Terkait (Opsional)</label>
                        <input type="text" id="related_party" name="related_party" value="{{ old('related_party') }}"
                               placeholder="Contoh: Vendor API / Tim Finance"
                               class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="evidence" class="block text-sm font-medium text-gray-700 mb-1">Lampiran Bukti (JPG, PNG, PDF - Maks. 2MB)</label>
                    <input type="file" id="evidence" name="evidence" accept=".jpg,.jpeg,.png,.pdf"
                           class="block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Kirim Pengajuan Blocker
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Filter & Daftar Riwayat / Verifikasi Blocker --}}
    <div class="bg-white rounded-lg shadow-sm p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <h2 class="text-lg font-semibold text-gray-900">
                {{ $canReview ? 'Antrean Verifikasi & Riwayat Pengajuan Blocker' : 'Riwayat Pengajuan Blocker Saya' }}
            </h2>

            <form method="GET" action="{{ route('blockers.index') }}" class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()"
                        class="rounded-md border border-gray-300 px-3 py-1.5 text-sm">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($statusFilter === 'pending')>Menunggu Verifikasi</option>
                    <option value="approved" @selected($statusFilter === 'approved')>Disetujui</option>
                    <option value="rejected" @selected($statusFilter === 'rejected')>Ditolak</option>
                </select>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($blockers as $blocker)
                @php
                    $statusBadge = match ($blocker->status) {
                        'approved' => 'bg-green-100 text-green-800',
                        'rejected' => 'bg-red-100 text-red-800',
                        default => 'bg-amber-100 text-amber-800',
                    };
                    $statusText = match ($blocker->status) {
                        'approved' => 'Disetujui (SLA Dilindungi)',
                        'rejected' => 'Ditolak',
                        default => 'Menunggu Verifikasi',
                    };
                @endphp
                <div class="border border-gray-200 rounded-lg p-4">
                    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-semibold text-blue-700">{{ $blocker->request_code }}</span>
                                <span class="font-semibold text-gray-900">{{ $blocker->task?->title ?? '-' }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusBadge }}">{{ $statusText }}</span>
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                Pelapor: <strong>{{ $blocker->employee?->name ?? '-' }}</strong> ({{ $blocker->employee?->department ?? '-' }})
                                &bull; Kategori: <strong>{{ $blocker->categoryLabel() }}</strong>
                                &bull; Estimasi Delay: +{{ $blocker->estimated_delay_days }} hari
                                &bull; Usulan Deadline: {{ $blocker->proposed_due_date?->format('d M Y') }}
                            </div>
                        </div>

                        @if ($blocker->evidence_path)
                            <a href="{{ route('blockers.evidence', $blocker) }}"
                               class="inline-flex items-center rounded border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                                Unduh Bukti
                            </a>
                        @endif
                    </div>

                    <p class="text-sm text-gray-700 mt-3">{{ $blocker->root_cause }}</p>

                    @if ($blocker->related_party)
                        <p class="text-xs text-gray-500 mt-1">Pihak terkait: {{ $blocker->related_party }}</p>
                    @endif

                    @if ($blocker->status !== 'pending')
                        <div class="mt-3 rounded bg-gray-50 p-3 text-xs text-gray-700">
                            <strong>Diverifikasi oleh {{ $blocker->reviewer?->name ?? 'Admin' }}</strong>
                            ({{ $blocker->reviewed_at?->format('d M Y H:i') }}):
                            {{ $blocker->review_note }}
                        </div>
                    @elseif ($canReview)
                        <form method="POST" action="{{ route('blockers.review', $blocker) }}"
                              class="mt-3 pt-3 border-t border-gray-100 grid grid-cols-1 md:grid-cols-4 gap-2 items-center">
                            @csrf
                            <select name="decision" required class="rounded border border-gray-300 px-2.5 py-1.5 text-xs">
                                <option value="approved">Setujui &amp; Perpanjang Deadline</option>
                                <option value="rejected">Tolak Pengajuan</option>
                            </select>
                            <input type="date" name="approved_due_date"
                                   value="{{ $blocker->proposed_due_date?->toDateString() }}"
                                   title="Deadline baru jika disetujui"
                                   class="rounded border border-gray-300 px-2.5 py-1.5 text-xs">
                            <input type="text" name="review_note" required placeholder="Catatan verifikasi..."
                                   class="rounded border border-gray-300 px-2.5 py-1.5 text-xs">
                            <button type="submit"
                                    class="rounded bg-gray-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-gray-800">
                                Simpan Keputusan
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500 text-center py-6">Belum ada pengajuan blocker.</p>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $blockers->links() }}
        </div>
    </div>
@endsection
