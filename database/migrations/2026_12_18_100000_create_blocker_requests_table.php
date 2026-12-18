<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('blocker_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 30)->unique()->comment('Kode unik pengajuan blocker, contoh: BLK-2026-A1B2C');

            $table->foreignId('task_id')
                ->constrained('tasks')
                ->onDelete('cascade')
                ->comment('Tugas yang mengalami kendala/blocker');

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('cascade')
                ->comment('Karyawan (PIC) yang mengajukan blocker');

            $table->enum('category', [
                'dependency',
                'approval',
                'infrastructure',
                'scope_change',
                'overload',
                'other',
            ])->comment('Kategori kendala / bottleneck');

            $table->text('root_cause')->comment('Detail akar masalah dan kronologi kendala');
            $table->unsignedSmallInteger('estimated_delay_days')->comment('Estimasi keterlambatan dalam hari');
            $table->date('proposed_due_date')->comment('Usulan tanggal deadline baru untuk proteksi SLA');
            $table->string('related_party', 120)->nullable()->comment('Pihak/vendor/divisi terkait jika ada');
            $table->string('evidence_path', 255)->nullable()->comment('Path file lampiran bukti (screenshot/PDF)');

            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->comment('User HR/HoD atau Direktur yang memverifikasi');
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable()->comment('Catatan persetujuan atau penolakan verifikator');

            $table->timestamps();

            $table->index(['status', 'created_at'], 'blocker_requests_status_created_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blocker_requests');
    }
};
