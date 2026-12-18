<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'request_code',
    'task_id',
    'employee_id',
    'category',
    'root_cause',
    'estimated_delay_days',
    'proposed_due_date',
    'related_party',
    'evidence_path',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
#[Table('blocker_requests')]
class BlockerRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'proposed_due_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Daftar kategori kendala/blocker sesuai modul Proteksi SLA SmartHRIS.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'dependency' => 'Dependensi Vendor / Pihak Ke-3',
            'approval' => 'Menunggu Approval Lintas Divisi',
            'infrastructure' => 'Kendala Infrastruktur & Akses Kredensial',
            'scope_change' => 'Perubahan Scope Mendadak',
            'overload' => 'Beban Kerja Berlebih (Overload Tugas)',
            'other' => 'Kendala Teknis / Lainnya',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? $this->category;
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
