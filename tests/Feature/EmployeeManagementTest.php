<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_access_employee_management(): void
    {
        $staffEmployee = Employee::factory()->create(['department' => 'IT']);
        $staff = User::factory()->create([
            'role' => 'staff',
            'employee_id' => $staffEmployee->id,
        ]);

        $this->actingAs($staff)->get('/employees')->assertForbidden();
        $this->actingAs($staff)->get('/employees/create')->assertForbidden();
    }

    public function test_director_can_create_employee_with_telegram_id_and_user_account(): void
    {
        $directorEmployee = Employee::factory()->create(['department' => 'Direksi']);
        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $this->actingAs($director)
            ->post('/employees', [
                'nik' => 'EMP-90001',
                'name' => 'Rina Kartika',
                'department' => 'IT',
                'position' => 'Backend Engineer',
                'email' => 'rina@kabayan.test',
                'telegram_chat_id' => '998877665',
                'status' => 'active',
                'create_user_account' => '1',
                'role' => 'staff',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect('/employees');

        $employee = Employee::query()->where('nik', 'EMP-90001')->firstOrFail();
        $this->assertSame('998877665', $employee->telegram_chat_id);
        $this->assertNotNull($employee->user);
        $this->assertSame('staff', $employee->user->role);
        $this->assertSame('rina@kabayan.test', $employee->user->email);
    }

    public function test_director_can_update_toggle_status_and_delete_employee(): void
    {
        $directorEmployee = Employee::factory()->create(['department' => 'Direksi']);
        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $employee = Employee::factory()->create([
            'nik' => 'EMP-90002',
            'name' => 'Doni Pratama',
            'department' => 'Marketing',
            'email' => 'doni@kabayan.test',
            'status' => 'active',
        ]);
        $linkedUser = User::factory()->create([
            'name' => 'Doni Pratama',
            'email' => 'doni@kabayan.test',
            'role' => 'staff',
            'employee_id' => $employee->id,
        ]);

        // Update employee + sinkronisasi email & role pada akun User
        $this->actingAs($director)
            ->put("/employees/{$employee->id}", [
                'nik' => 'EMP-90002',
                'name' => 'Doni Pratama Putra',
                'department' => 'Marketing',
                'position' => 'Lead Marketing',
                'email' => 'doni.baru@kabayan.test',
                'telegram_chat_id' => '11223344',
                'status' => 'active',
                'role' => 'hr_hod',
            ])
            ->assertRedirect('/employees');

        $employee->refresh();
        $linkedUser->refresh();
        $this->assertSame('11223344', $employee->telegram_chat_id);
        $this->assertSame('doni.baru@kabayan.test', $linkedUser->email);
        $this->assertSame('hr_hod', $linkedUser->role);

        // Toggle status active -> inactive
        $this->actingAs($director)
            ->patch("/employees/{$employee->id}/toggle-status")
            ->assertRedirect();
        $this->assertSame('inactive', $employee->fresh()->status);

        // Delete
        $this->actingAs($director)
            ->delete("/employees/{$employee->id}")
            ->assertRedirect('/employees');
        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
    }

    public function test_hr_hod_is_scoped_to_own_department_and_cannot_assign_director_role(): void
    {
        $hrEmployee = Employee::factory()->create(['department' => 'HR']);
        $itEmployee = Employee::factory()->create(['department' => 'IT']);

        $hod = User::factory()->create([
            'role' => 'hr_hod',
            'employee_id' => $hrEmployee->id,
        ]);

        // Hanya melihat departemen HR
        $this->actingAs($hod)
            ->get('/employees')
            ->assertOk()
            ->assertSee($hrEmployee->name)
            ->assertDontSee($itEmployee->name);

        // Tidak boleh edit atau hapus karyawan departemen lain
        $this->actingAs($hod)->get("/employees/{$itEmployee->id}/edit")->assertForbidden();
        $this->actingAs($hod)->delete("/employees/{$itEmployee->id}")->assertForbidden();

        // Tidak boleh membuat akun dengan role director
        $this->actingAs($hod)
            ->post('/employees', [
                'nik' => 'EMP-90003',
                'name' => 'Calon Direktur',
                'department' => 'HR',
                'position' => 'Staff HR',
                'email' => 'calon@kabayan.test',
                'status' => 'active',
                'create_user_account' => '1',
                'role' => 'director',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertSessionHasErrors('role');
    }

    public function test_user_cannot_deactivate_or_delete_own_employee_record(): void
    {
        $directorEmployee = Employee::factory()->create(['department' => 'Direksi', 'status' => 'active']);
        $director = User::factory()->create([
            'role' => 'director',
            'employee_id' => $directorEmployee->id,
        ]);

        $this->actingAs($director)
            ->patch("/employees/{$directorEmployee->id}/toggle-status")
            ->assertSessionHasErrors('status');

        $this->actingAs($director)
            ->delete("/employees/{$directorEmployee->id}")
            ->assertSessionHasErrors('employee');

        $this->assertDatabaseHas('employees', [
            'id' => $directorEmployee->id,
            'status' => 'active',
        ]);
    }
}
