<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel performance_reviews menyimpan hasil evaluasi kinerja per
     * periode: skor keseluruhan dan catatan review dari atasan (reviewer),
     * dipakai pada menu Evaluasi Kinerja.
     */
    public function up(): void
    {
        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('cascade')
                ->comment('Karyawan yang dievaluasi');

            $table->foreignId('reviewer_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->comment('Akun atasan (director/hr_hod) yang melakukan review');

            $table->string('period_label', 20)->comment('Label periode evaluasi, contoh: 2026-Q4');
            $table->date('period_start')->comment('Tanggal mulai periode evaluasi');
            $table->date('period_end')->comment('Tanggal akhir periode evaluasi');

            $table->decimal('overall_score', 5, 2)->nullable()->comment('Skor keseluruhan hasil agregasi kpi_targets');
            $table->text('review_notes')->nullable()->comment('Catatan kualitatif dari atasan');

            $table->enum('status', ['draft', 'submitted', 'acknowledged'])
                ->default('draft')
                ->comment('Status proses review: draft, submitted (sudah diisi atasan), acknowledged (sudah dikonfirmasi karyawan)');

            $table->timestamp('reviewed_at')->nullable()->comment('Waktu review disubmit oleh atasan');

            $table->timestamps();

            $table->unique(['employee_id', 'period_label'], 'performance_reviews_employee_period_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('performance_reviews');
    }
};
