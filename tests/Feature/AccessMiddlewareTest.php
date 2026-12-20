<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function adminPages(): array
    {
        return [
            'home' => ['GET', '/'],
            'dashboard' => ['GET', '/admin/dashboard'],
            'students list' => ['GET', '/students'],
            'create student' => ['POST', '/students'],
            'courses list' => ['GET', '/courses'],
            'enrollments list' => ['GET', '/enrollments'],
            'enroll students' => ['POST', '/enrollments'],
            'admin logout' => ['POST', '/admin/logout'],
        ];
    }

    #[DataProvider('adminPages')]
    public function test_guests_are_sent_to_the_admin_login_from_admin_pages(string $method, string $uri): void
    {
        $this->call($method, $uri)->assertRedirect(route('admin.login'));
    }

    public function test_a_logged_in_student_cannot_open_admin_pages(): void
    {
        $student = Student::create(['name' => 'Omar', 'email' => 'omar@example.com']);

        $this->withSession(['student_id' => $student->id])
            ->get(route('students.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_an_admin_can_open_admin_pages(): void
    {
        $this->withSession(['admin_id' => 1, 'admin_name' => 'Admin'])
            ->get(route('students.index'))
            ->assertOk();
    }

    public function test_a_logged_in_admin_is_sent_from_the_login_page_to_the_dashboard(): void
    {
        $this->withSession(['admin_id' => 1])
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_logged_in_student_is_sent_from_the_login_page_to_their_courses(): void
    {
        $student = Student::create(['name' => 'Omar', 'email' => 'omar@example.com']);

        $this->withSession(['student_id' => $student->id])
            ->get(route('student.login'))
            ->assertRedirect(route('student.courses'));
    }

    public function test_guests_can_open_both_login_pages(): void
    {
        $this->get(route('admin.login'))->assertOk();
        $this->get(route('student.login'))->assertOk();
    }
}
