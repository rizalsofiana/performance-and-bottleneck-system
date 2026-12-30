<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel escalation_settings menyimpan konfigurasi eskalasi bottleneck
     * (ambang hari peringatan/kritis, jadwal cron n8n, status kanal
     * Telegram/Email, dan template pesan) agar bisa diubah dari menu
     * Pengaturan tanpa mengubah kode. Baris default (id=1) langsung
     * di-seed agar menu Pengaturan punya nilai awal yang bisa diedit.
     */
    public function up(): void
    {
        Schema::create('escalation_settings', function (Blueprint $table) {
            $table->id();

            $table->unsignedTinyInteger('warning_threshold_days')
                ->default(1)
                ->comment('Jumlah hari overdue minimum untuk memicu peringatan via Telegram');

            $table->unsignedTinyInteger('critical_threshold_days')
                ->default(3)
                ->comment('Jumlah hari overdue minimum untuk memicu eskalasi kritis (surat PDF via Email)');

            $table->string('cron_schedule', 50)
                ->default('0 8 * * *')
                ->comment('Ekspresi cron jadwal scan otomatis n8n (format standar cron 5 field)');

            $table->boolean('telegram_enabled')->default(true)->comment('Aktif/nonaktifkan notifikasi Telegram');
            $table->boolean('email_enabled')->default(true)->comment('Aktif/nonaktifkan notifikasi Email/PDF');

            $table->text('telegram_message_template')
                ->nullable()
                ->comment('Template pesan Telegram, mendukung placeholder {{employee_name}}, {{task_title}}, {{days_late}}');

            $table->text('email_message_template')
                ->nullable()
                ->comment('Template isi surat teguran Email/PDF, mendukung placeholder {{employee_name}}, {{task_title}}, {{days_late}}');

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->comment('User (biasanya director/hr_hod) yang terakhir mengubah pengaturan ini');

            $table->timestamps();
        });

        DB::table('escalation_settings')->insert([
            'warning_threshold_days' => 1,
            'critical_threshold_days' => 3,
            'cron_schedule' => '0 8 * * *',
            'telegram_enabled' => true,
            'email_enabled' => true,
            'telegram_message_template' => 'Halo {{employee_name}}, tugas "{{task_title}}" sudah melewati deadline {{days_late}} hari. Mohon segera ditindaklanjuti.',
            'email_message_template' => "Kepada Yth. {{employee_name}},\n\nTugas \"{{task_title}}\" telah melewati batas waktu selama {{days_late}} hari. Surat teguran ini dikirimkan sebagai bagian dari prosedur eskalasi bottleneck.",
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('escalation_settings');
    }
};
