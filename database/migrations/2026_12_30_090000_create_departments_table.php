<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel departments menstandarkan penamaan divisi (sebelumnya berupa
     * string bebas pada employees.department) sekaligus menyimpan manager
     * divisi, agar dropdown departemen dan struktur manajerial konsisten.
     */
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique()->comment('Nama divisi/departemen yang sudah distandarkan, contoh: IT, HR, Marketing');

            $table->foreignId('manager_employee_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete()
                ->comment('Karyawan yang menjabat sebagai manager/kepala divisi ini');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
