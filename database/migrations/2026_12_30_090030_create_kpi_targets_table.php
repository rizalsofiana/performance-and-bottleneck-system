<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel kpi_targets menyimpan target KPI per periode evaluasi untuk
     * setiap karyawan: bobot (weight), target, capaian aktual, dan skor
     * yang dipakai pada menu Evaluasi Kinerja.
     */
    public function up(): void
    {
        Schema::create('kpi_targets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('cascade')
                ->comment('Karyawan pemilik target KPI');

            $table->string('period_label', 20)->comment('Label periode evaluasi, contoh: 2026-Q4');
            $table->date('period_start')->comment('Tanggal mulai periode evaluasi');
            $table->date('period_end')->comment('Tanggal akhir periode evaluasi');

            $table->string('kpi_name', 150)->comment('Nama indikator KPI, contoh: Ketepatan waktu penyelesaian tugas');
            $table->decimal('weight', 5, 2)->default(0)->comment('Bobot KPI dalam persen, total seluruh KPI karyawan idealnya 100%');
            $table->decimal('target_value', 10, 2)->nullable()->comment('Nilai target yang ditetapkan');
            $table->decimal('achieved_value', 10, 2)->nullable()->comment('Nilai capaian aktual karyawan');
            $table->decimal('score', 5, 2)->nullable()->comment('Skor hasil perhitungan (capaian/target) * bobot');

            $table->timestamps();

            $table->unique(['employee_id', 'period_label', 'kpi_name'], 'kpi_targets_employee_period_kpi_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_targets');
    }
};
