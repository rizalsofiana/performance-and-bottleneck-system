<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['task_code', 'title', 'project_name', 'description', 'employee_id', 'assigned_by', 'assigned_date', 'due_date', 'completion_date', 'status', 'priority'])]
#[Table('tasks')]
class Task extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'assigned_date' => 'date',
            'due_date' => 'date',
            'completion_date' => 'date',
        ];
    }

    /**
     * Karyawan (PIC) yang bertanggung jawab atas tugas ini.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Karyawan (biasanya atasan/PM) yang memberikan tugas ini.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_by');
    }

    /**
     * Histori eskalasi bottleneck untuk tugas ini.
     *
     * @return HasMany<BottleneckLog, $this>
     */
    public function bottleneckLogs(): HasMany
    {
        return $this->hasMany(BottleneckLog::class);
    }

    /**
     * Riwayat hambatan (blocker) yang tercatat untuk tugas ini.
     *
     * @return HasMany<TaskBlocker, $this>
     */
    public function blockers(): HasMany
    {
        return $this->hasMany(TaskBlocker::class);
    }
}
