<?php

namespace Tests\Feature;

use App\Models\Degree;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRecordsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_list_students_with_ajax(): void
    {
        $degree = Degree::create(['degree_title' => 'Bachelor of Science in Information Technology']);

        $response = $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->post('/students', [
                'student_id' => '2026-1001',
                'first_name' => 'Ana',
                'last_name' => 'Reyes',
                'address' => 'Manila',
                'contact_number' => '09123456789',
                'email' => 'ana@example.com',
                'degree_id' => $degree->id,
                'username' => 'ana.reyes',
                'password' => 'password123',
            ]);

        $response->assertCreated()->assertJson([
            'message' => 'Student added successfully.',
        ]);

        $this->assertDatabaseHas('students', [
            'student_id' => '2026-1001',
            'email' => 'ana@example.com',
        ]);

        $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->getJson('/students/ajax/list')
            ->assertOk()
            ->assertJsonPath('students.0.student_id', '2026-1001');

        $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->get('/students')
            ->assertOk()
            ->assertSee('2026-1001')
            ->assertSee('Ana');
    }

    public function test_admin_can_create_and_list_teachers(): void
    {
        $response = $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->post('/teachers', [
                'username' => 'teacher.reyes',
                'email' => 'teacher.reyes@example.com',
                'password' => 'password123',
            ]);

        $response->assertRedirect(route('teachers.index'));

        $this->assertDatabaseHas('user_accounts', [
            'username' => 'teacher.reyes',
            'email' => 'teacher.reyes@example.com',
            'role' => 'teacher',
        ]);

        $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->get('/teachers')
            ->assertOk()
            ->assertSee('teacher.reyes');
    }

    public function test_admin_can_delete_students_and_their_login_accounts(): void
    {
        $degree = Degree::create(['degree_title' => 'Bachelor of Science in Computer Science']);
        $account = UserAccount::create([
            'username' => 'delete.student',
            'email' => 'delete.student@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $student = $account->students()->create([
            'student_id' => '2026-DEL',
            'first_name' => 'Delete',
            'last_name' => 'Student',
            'address' => 'Manila',
            'contact_number' => '09123456789',
            'email' => 'delete.student@example.com',
            'degree_id' => $degree->id,
        ]);

        $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->deleteJson("/students/{$student->id}")
            ->assertOk()
            ->assertJson([
                'message' => 'Student deleted successfully.',
            ]);

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('user_accounts', ['id' => $account->id]);
    }

    public function test_admin_can_delete_teachers(): void
    {
        $teacher = UserAccount::create([
            'username' => 'delete.teacher',
            'email' => 'delete.teacher@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $this
            ->withSession(['user_account_id' => 1, 'user_role' => 'admin'])
            ->delete(route('teachers.destroy', $teacher))
            ->assertRedirect(route('teachers.index'));

        $this->assertDatabaseMissing('user_accounts', ['id' => $teacher->id]);
    }
}
