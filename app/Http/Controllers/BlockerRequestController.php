<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewBlockerRequest;
use App\Http\Requests\StoreBlockerRequest;
use App\Models\BlockerRequest;
use App\Models\BottleneckLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BlockerRequestController extends Controller
{
    /**
     * Halaman Pengajuan Blocker & Verifikasi Proteksi SLA:
     * - staff: mengajukan blocker untuk tugas miliknya & melihat riwayat pengajuannya
     * - hr_hod: memverifikasi pengajuan blocker dari karyawan di divisinya
     * - director: melihat & memverifikasi seluruh pengajuan blocker lintas divisi
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = BlockerRequest::query()
            ->with(['task', 'employee', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest('created_at');

        if ($user->isStaff()) {
            $query->where('employee_id', $user->employee_id);
        } elseif ($user->isHrOrHod()) {
            $department = $user->employee?->department;
            $query->whereHas('employee', fn ($q) => $q->where('department', $department));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $blockers = $query->paginate(15)->withQueryString();

        // Daftar tugas aktif milik user sendiri yang bisa diajukan blocker
        $ownActiveTasks = $user->employee_id
            ? Task::query()
                ->where('employee_id', $user->employee_id)
                ->where('status', '!=', 'completed')
                ->orderBy('due_date')
                ->get()
            : collect();

        return view('blockers.index', [
            'blockers' => $blockers,
            'ownActiveTasks' => $ownActiveTasks,
            'categories' => BlockerRequest::categories(),
            'canReview' => $user->isDirector() || $user->isHrOrHod(),
            'statusFilter' => $request->input('status', ''),
        ]);
    }

    /**
     * Simpan pengajuan blocker baru beserta lampiran bukti (jika ada).
     */
    public function store(StoreBlockerRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $evidencePath = null;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('blocker-evidences', 'local');
        }

        $blocker = BlockerRequest::create([
            'request_code' => $this->generateRequestCode(),
            'task_id' => $validated['task_id'],
            'employee_id' => $user->employee_id,
            'category' => $validated['category'],
            'root_cause' => $validated['root_cause'],
            'estimated_delay_days' => $validated['estimated_delay_days'],
            'proposed_due_date' => $validated['proposed_due_date'],
            'related_party' => $validated['related_party'] ?? null,
            'evidence_path' => $evidencePath,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('blockers.index')
            ->with('success', "Pengajuan blocker ({$blocker->request_code}) berhasil dikirim untuk diverifikasi.");
    }

    /**
     * Verifikasi pengajuan blocker oleh HR/HoD atau Direktur.
     * Jika disetujui (approved), deadline tugas otomatis diperpanjang (Proteksi SLA)
     * dan dicatat ke bottleneck_logs.
     */
    public function review(ReviewBlockerRequest $request, BlockerRequest $blockerRequest): RedirectResponse
    {
        if ($blockerRequest->status !== 'pending') {
            return back()->withErrors(['decision' => 'Pengajuan blocker ini sudah pernah diverifikasi sebelumnya.']);
        }

        $reviewer = $request->user();
        $validated = $request->validated();
        $decision = $validated['decision'];

        DB::transaction(function () use ($blockerRequest, $reviewer, $validated, $decision) {
            $blockerRequest->update([
                'status' => $decision,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_note' => $validated['review_note'],
            ]);

            $task = $blockerRequest->task;

            if ($decision === 'approved' && $task) {
                $newDueDate = $validated['approved_due_date'] ?? $blockerRequest->proposed_due_date->toDateString();

                $taskUpdate = ['due_date' => $newDueDate];
                if ($task->status === 'overdue') {
                    $taskUpdate['status'] = 'in_progress';
                }

                $task->update($taskUpdate);

                BottleneckLog::create([
                    'task_id' => $task->id,
                    'escalation_level' => 'resolved',
                    'channel_used' => 'Blocker Approved',
                    'message_payload' => "Proteksi SLA disetujui ({$blockerRequest->request_code}) oleh {$reviewer->name}. Deadline diperbarui ke {$newDueDate}. Catatan: {$validated['review_note']}",
                    'created_at' => now(),
                ]);
            } elseif ($decision === 'rejected' && $task) {
                BottleneckLog::create([
                    'task_id' => $task->id,
                    'escalation_level' => 'warning_sent',
                    'channel_used' => 'Blocker Rejected',
                    'message_payload' => "Pengajuan blocker ({$blockerRequest->request_code}) ditolak oleh {$reviewer->name}. Catatan: {$validated['review_note']}",
                    'created_at' => now(),
                ]);
            }
        });

        $statusLabel = $decision === 'approved' ? 'disetujui & deadline diperpanjang' : 'ditolak';

        return redirect()
            ->route('blockers.index')
            ->with('success', "Pengajuan blocker {$blockerRequest->request_code} berhasil {$statusLabel}.");
    }

    /**
     * Unduh lampiran bukti blocker secara aman sesuai hak akses RBAC.
     */
    public function downloadEvidence(Request $request, BlockerRequest $blockerRequest): StreamedResponse
    {
        $this->ensureCanAccessBlocker($request->user(), $blockerRequest);

        if (! $blockerRequest->evidence_path || ! Storage::disk('local')->exists($blockerRequest->evidence_path)) {
            abort(404, 'File bukti tidak ditemukan.');
        }

        return Storage::disk('local')->download($blockerRequest->evidence_path);
    }

    private function ensureCanAccessBlocker(User $user, BlockerRequest $blockerRequest): void
    {
        if ($user->isDirector()) {
            return;
        }

        if ($user->isHrOrHod() && $blockerRequest->employee?->department === $user->employee?->department) {
            return;
        }

        if ($user->isStaff() && (int) $blockerRequest->employee_id === (int) $user->employee_id) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke lampiran bukti ini.');
    }

    private function generateRequestCode(): string
    {
        $year = now()->year;

        do {
            $code = sprintf('BLK-%d-%s', $year, Str::upper(Str::random(5)));
        } while (BlockerRequest::query()->where('request_code', $code)->exists());

        return $code;
    }
}
