<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel report_exports (opsional) mencatat riwayat ekspor laporan
     * (CSV/Excel/PDF) beserta filter yang dipakai dan pengguna yang
     * melakukan ekspor, untuk kebutuhan audit trail.
     */
    public function up(): void
    {
        Schema::create('report_exports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->comment('User yang melakukan ekspor laporan');

            $table->enum('export_type', ['csv', 'excel', 'pdf'])
                ->comment('Format file hasil ekspor');

            $table->json('filters')->nullable()->comment('Filter yang dipakai saat ekspor (periode, divisi, status, dll)');
            $table->string('file_path', 255)->nullable()->comment('Lokasi penyimpanan file hasil ekspor di storage');

            $table->timestamp('exported_at')->useCurrent()->comment('Waktu ekspor dilakukan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};
