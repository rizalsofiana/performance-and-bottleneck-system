<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['task_id', 'reported_by', 'blocker_category', 'reason', 'action_plan', 'status', 'resolved_at'])]
#[Table('task_blockers')]
class TaskBlocker extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Tugas yang mengalami hambatan ini.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Karyawan yang melaporkan hambatan ini.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reported_by');
    }

    /**
     * Tandai hambatan ini sebagai sudah resolved.
     */
    public function markResolved(): static
    {
        $this->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        return $this;
    }
}
