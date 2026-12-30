<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'warning_threshold_days',
    'critical_threshold_days',
    'cron_schedule',
    'telegram_enabled',
    'email_enabled',
    'telegram_message_template',
    'email_message_template',
    'updated_by',
])]
#[Table('escalation_settings')]
class EscalationSetting extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'telegram_enabled' => 'boolean',
            'email_enabled' => 'boolean',
        ];
    }

    /**
     * User yang terakhir mengubah pengaturan eskalasi ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ambil baris pengaturan aktif (sistem hanya mengelola satu baris
     * konfigurasi global), buat default jika belum ada.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'warning_threshold_days' => 1,
            'critical_threshold_days' => 3,
            'cron_schedule' => '0 8 * * *',
            'telegram_enabled' => true,
            'email_enabled' => true,
        ]);
    }
}
