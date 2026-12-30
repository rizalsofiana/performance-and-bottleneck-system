<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel task_blockers mencatat detail hambatan suatu tugas secara
     * terpisah dari riwayat notifikasi (bottleneck_logs): alasan, kategori
     * blocker, rencana tindak lanjut (action plan), status resolusi, dan
     * waktu resolusi (resolved_at).
     */
    public function up(): void
    {
        Schema::create('task_blockers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')
                ->constrained('tasks')
                ->onDelete('cascade')
                ->comment('Tugas yang mengalami hambatan');

            $table->foreignId('reported_by')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete()
                ->comment('Karyawan yang melaporkan hambatan ini');

            $table->enum('blocker_category', ['resource', 'dependency', 'technical', 'approval', 'external', 'other'])
                ->default('other')
                ->comment('Kategori hambatan kerja');

            $table->text('reason')->comment('Alasan/detail hambatan yang dialami');
            $table->text('action_plan')->nullable()->comment('Rencana tindak lanjut untuk mengatasi hambatan');

            $table->enum('status', ['open', 'in_progress', 'resolved'])
                ->default('open')
                ->comment('Status resolusi hambatan');

            $table->timestamp('resolved_at')->nullable()->comment('Waktu hambatan dinyatakan selesai/resolved');

            $table->timestamps();

            $table->index(['task_id', 'status'], 'task_blockers_task_id_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_blockers');
    }
};
