<?php

namespace Tests\Feature;

use App\Models\Degree;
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
}
