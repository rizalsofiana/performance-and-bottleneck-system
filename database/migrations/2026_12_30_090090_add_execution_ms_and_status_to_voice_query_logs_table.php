<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan execution_ms (latency eksekusi) dan status (berhasil/
     * gagal) pada voice_query_logs (opsional) untuk kebutuhan evaluasi
     * performa dan error perintah suara.
     */
    public function up(): void
    {
        Schema::table('voice_query_logs', function (Blueprint $table) {
            $table->unsignedInteger('execution_ms')
                ->nullable()
                ->after('result_count')
                ->comment('Durasi eksekusi permintaan (Laravel -> n8n -> response) dalam milidetik');

            $table->enum('status', ['success', 'failed'])
                ->default('success')
                ->after('execution_ms')
                ->comment('Status hasil eksekusi perintah suara');

            $table->string('error_message', 255)
                ->nullable()
                ->after('status')
                ->comment('Pesan error ringkas jika status = failed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voice_query_logs', function (Blueprint $table) {
            $table->dropColumn(['execution_ms', 'status', 'error_message']);
        });
    }
};
