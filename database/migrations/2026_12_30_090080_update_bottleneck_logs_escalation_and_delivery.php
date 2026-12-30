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
     * Menyelaraskan nilai escalation_level dengan dua jalur eskalasi n8n:
     * - telegram_warning: overdue 1-2 hari, notifikasi via Telegram
     * - email_critical  : overdue >= 3 hari, surat teguran PDF via Email
     * - resolved        : hambatan sudah ditindaklanjuti/selesai
     *
     * Juga menambahkan delivery_status, sent_at, dan error_message agar
     * status pengiriman notifikasi ke tiap kanal bisa dipantau.
     */
    public function up(): void
    {
        // Langkah 1: perluas enum sementara agar memuat nilai lama & baru
        // sekaligus, supaya data existing tidak hilang saat migrasi nilai.
        Schema::table('bottleneck_logs', function (Blueprint $table) {
            $table->enum('escalation_level', [
                'warning_sent', 'pdf_generated', 'resolved',
                'telegram_warning', 'email_critical',
            ])->comment('Jenis eskalasi/tindakan sistem')->change();
        });

        // Langkah 2: migrasikan data lama ke nilai baru yang selaras dengan
        // kanal Telegram (warning) dan Email (kritis/PDF).
        DB::table('bottleneck_logs')->where('escalation_level', 'warning_sent')->update(['escalation_level' => 'telegram_warning']);
        DB::table('bottleneck_logs')->where('escalation_level', 'pdf_generated')->update(['escalation_level' => 'email_critical']);

        // Langkah 3: persempit enum ke nilai final.
        Schema::table('bottleneck_logs', function (Blueprint $table) {
            $table->enum('escalation_level', ['telegram_warning', 'email_critical', 'resolved'])
                ->comment('Jenis eskalasi: telegram_warning (overdue 1-2 hari), email_critical (overdue >=3 hari, PDF+email), resolved')
                ->change();
        });

        // Langkah 4: tambah kolom status pengiriman notifikasi.
        Schema::table('bottleneck_logs', function (Blueprint $table) {
            $table->enum('delivery_status', ['pending', 'sent', 'failed'])
                ->default('pending')
                ->after('message_payload')
                ->comment('Status pengiriman notifikasi ke channel (Telegram/Email)');

            $table->timestamp('sent_at')->nullable()->after('delivery_status')->comment('Waktu notifikasi berhasil terkirim');
            $table->text('error_message')->nullable()->after('sent_at')->comment('Pesan error jika pengiriman gagal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bottleneck_logs', function (Blueprint $table) {
            $table->dropColumn(['delivery_status', 'sent_at', 'error_message']);
        });

        Schema::table('bottleneck_logs', function (Blueprint $table) {
            $table->enum('escalation_level', [
                'telegram_warning', 'email_critical', 'resolved',
                'warning_sent', 'pdf_generated',
            ])->comment('Jenis eskalasi/tindakan sistem')->change();
        });

        DB::table('bottleneck_logs')->where('escalation_level', 'telegram_warning')->update(['escalation_level' => 'warning_sent']);
        DB::table('bottleneck_logs')->where('escalation_level', 'email_critical')->update(['escalation_level' => 'pdf_generated']);

        Schema::table('bottleneck_logs', function (Blueprint $table) {
            $table->enum('escalation_level', ['warning_sent', 'pdf_generated', 'resolved'])
                ->comment('Jenis eskalasi/tindakan sistem')
                ->change();
        });
    }
};
