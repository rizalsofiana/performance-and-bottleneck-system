<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['nik', 'name', 'department', 'department_id', 'position', 'email', 'telegram_chat_id', 'status'])]
#[Table('employees')]
class Employee extends Model
{
    use HasFactory;

    /**
     * Sinkronkan department_id setiap kali kolom department (string) diisi
     * atau diubah, agar penamaan divisi tetap standar melalui tabel
     * departments tanpa mengharuskan seluruh kode lama (factory, seeder,
     * test) langsung diubah untuk mengisi department_id secara manual.
     */
    protected static function booted(): void
    {
        static::saving(function (Employee $employee) {
            if (! $employee->isDirty('department')) {
                return;
            }

            $name = trim((string) $employee->department);

            if ($name === '') {
                return;
            }

            $employee->department_id = Department::firstOrCreate(['name' => $name])->id;
        });
    }

    /**
     * Tugas-tugas yang diberikan kepada karyawan ini.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Akun login (RBAC) yang terhubung ke data karyawan ini.
     *
     * @return HasOne<User, $this>
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * Divisi/departemen karyawan ini yang sudah distandarkan (menggantikan
     * kolom string department secara bertahap).
     *
     * @return BelongsTo<Department, $this>
     */
    public function departmentRecord(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /**
     * Divisi yang dikepalai oleh karyawan ini (jika ia seorang manager divisi).
     *
     * @return HasOne<Department, $this>
     */
    public function managedDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'manager_employee_id');
    }
}
