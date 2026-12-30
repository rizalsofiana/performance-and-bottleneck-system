<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Menambahkan prioritas tugas (priority) dan karyawan pemberi tugas
     * (assigned_by), serta index tambahan untuk mempercepat query status
     * per-karyawan (dashboard staff) dan laporan completion_date (evaluasi
     * kinerja/KPI).
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])
                ->default('medium')
                ->after('status')
                ->comment('Prioritas tugas untuk membantu penentuan urgensi penanganan bottleneck');

            $table->foreignId('assigned_by')
                ->nullable()
                ->after('employee_id')
                ->constrained('employees')
                ->nullOnDelete()
                ->comment('Karyawan (biasanya atasan/PM) yang memberikan tugas ini');

            $table->index(['employee_id', 'status'], 'tasks_employee_id_status_index');
            $table->index('completion_date', 'tasks_completion_date_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex('tasks_completion_date_index');
            $table->dropIndex('tasks_employee_id_status_index');
            $table->dropConstrainedForeignId('assigned_by');
            $table->dropColumn('priority');
        });
    }
};
