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
     * Menambahkan department_id (FK ke tabel departments) pada employees
     * sebagai standarisasi penamaan divisi, tanpa menghapus kolom string
     * department lama (dipertahankan sementara untuk backward compatibility).
     * Data department lama di-backfill otomatis menjadi baris departments.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('department_id')
                ->nullable()
                ->after('department')
                ->constrained('departments')
                ->nullOnDelete()
                ->comment('FK ke tabel departments, menggantikan string department secara bertahap');
        });

        // Backfill: standarkan nama department (trim) menjadi baris departments,
        // lalu isi department_id pada setiap employee yang cocok.
        $departmentNames = DB::table('employees')
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->pluck('department')
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique();

        foreach ($departmentNames as $name) {
            $departmentId = DB::table('departments')->where('name', $name)->value('id');

            if (! $departmentId) {
                $departmentId = DB::table('departments')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('employees')->where('department', $name)->update(['department_id' => $departmentId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
