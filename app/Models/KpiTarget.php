<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['employee_id', 'period_label', 'period_start', 'period_end', 'kpi_name', 'weight', 'target_value', 'achieved_value', 'score'])]
#[Table('kpi_targets')]
class KpiTarget extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'weight' => 'decimal:2',
            'target_value' => 'decimal:2',
            'achieved_value' => 'decimal:2',
            'score' => 'decimal:2',
        ];
    }

    /**
     * Karyawan pemilik target KPI ini.
     *
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Hitung ulang skor = (capaian / target) * bobot, dibatasi maksimum 100%.
     */
    public function recalculateScore(): static
    {
        if ($this->target_value && (float) $this->target_value > 0) {
            $achievementRatio = min((float) $this->achieved_value / (float) $this->target_value, 1);
            $this->score = round($achievementRatio * (float) $this->weight, 2);
        }

        return $this;
    }
}
