<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseGroup;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private Course $databases;

    private Course $networks;

    private CourseGroup $dbGroup1;

    private CourseGroup $netGroup1;

    private Student $ahmed;

    private Student $sara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['admin_id' => 1]);

        $this->databases = Course::create(['name' => 'Databases', 'code' => 'CS301', 'credit_hours' => 3, 'course_semester' => 3, 'course_prereq' => false]);
        $this->networks = Course::create(['name' => 'Networks', 'code' => 'CS302', 'credit_hours' => 3, 'course_semester' => 3, 'course_prereq' => false]);

        $this->dbGroup1 = $this->databases->groups()->create(['name' => 'Group 1', 'capacity' => 2]);
        $this->dbGroup1->lectures()->create(['day' => 'sunday', 'start_time' => '09:00', 'end_time' => '10:30', 'room' => 'Hall A']);

        $this->netGroup1 = $this->networks->groups()->create(['name' => 'Group 1']);
        $this->netGroup1->lectures()->create(['day' => 'sunday', 'start_time' => '10:00', 'end_time' => '11:30']);

        $this->ahmed = Student::create(['name' => 'Ahmed', 'email' => 'ahmed@example.com']);
        $this->sara = Student::create(['name' => 'Sara', 'email' => 'sara@example.com']);
    }

    private function enroll(Course $course, CourseGroup $group, array $students): TestResponse
    {
        return $this->from(route('enrollments.create'))->post(route('enrollments.store'), [
            'course_id' => $course->id,
            'course_group_id' => $group->id,
            'student_ids' => collect($students)->pluck('id')->all(),
        ]);
    }

    public function test_create_page_lists_courses_groups_and_students(): void
    {
        $this->get(route('enrollments.create'))
            ->assertOk()
            ->assertSee('Databases')
            ->assertSee('Sunday 09:00–10:30')
            ->assertSee('2 of 2 seats left')
            ->assertSee('Ahmed');
    }

    public function test_students_are_enrolled_in_the_chosen_group(): void
    {
        $this->enroll($this->databases, $this->dbGroup1, [$this->ahmed, $this->sara])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('enrollments.create', ['course_id' => $this->databases->id, 'course_group_id' => $this->dbGroup1->id]))
            ->assertSessionHas('success', '2 student(s) enrolled in Databases – Group 1.');

        $this->assertDatabaseHas('course_student', ['student_id' => $this->ahmed->id, 'course_id' => $this->databases->id, 'course_group_id' => $this->dbGroup1->id]);
        $this->assertDatabaseHas('course_student', ['student_id' => $this->sara->id, 'course_group_id' => $this->dbGroup1->id]);

        $this->get(route('enrollments.index'))->assertSee('Group 1')->assertSee('Ahmed');
    }

    public function test_time_conflict_is_explained_and_nothing_is_saved(): void
    {
        $this->enroll($this->networks, $this->netGroup1, [$this->ahmed]);

        $this->enroll($this->databases, $this->dbGroup1, [$this->ahmed, $this->sara])
            ->assertRedirect(route('enrollments.create'))
            ->assertSessionHasErrors([
                'student_ids' => 'Time conflict for Ahmed: Databases – Group 1 is on Sunday 09:00–10:30, but Ahmed is already taking Networks – Group 1 on Sunday 10:00–11:30.',
            ]);

        $this->assertDatabaseMissing('course_student', ['course_id' => $this->databases->id]);

        $this->followingRedirects()->enroll($this->databases, $this->dbGroup1, [$this->ahmed])
            ->assertSee('Nothing was saved')
            ->assertSee('Time conflict for Ahmed');
    }

    public function test_lectures_that_only_touch_do_not_conflict(): void
    {
        $this->netGroup1->lectures()->update(['start_time' => '10:30', 'end_time' => '12:00']);
        $this->enroll($this->networks, $this->netGroup1, [$this->ahmed]);

        $this->enroll($this->databases, $this->dbGroup1, [$this->ahmed])->assertSessionHasNoErrors();
    }

    public function test_student_already_in_the_course_is_reported(): void
    {
        $this->enroll($this->databases, $this->dbGroup1, [$this->ahmed]);
        $group2 = $this->databases->groups()->create(['name' => 'Group 2']);

        $this->enroll($this->databases, $group2, [$this->ahmed])
            ->assertSessionHasErrors(['student_ids' => 'Ahmed is already enrolled in Databases (Group 1).']);
    }

    public function test_group_capacity_is_enforced(): void
    {
        $this->enroll($this->databases, $this->dbGroup1, [$this->ahmed]);
        $omar = Student::create(['name' => 'Omar', 'email' => 'omar@example.com']);

        $this->enroll($this->databases, $this->dbGroup1, [$this->sara, $omar])
            ->assertSessionHasErrors(['student_ids' => 'Group 1 has 1 free seat(s) out of 2, but you selected 2 student(s).']);
    }

    public function test_group_must_belong_to_the_course(): void
    {
        $this->enroll($this->databases, $this->netGroup1, [$this->sara])
            ->assertSessionHasErrors(['course_group_id' => 'The chosen group does not belong to this course.']);
    }

    public function test_a_student_can_be_removed_from_a_course(): void
    {
        $this->enroll($this->databases, $this->dbGroup1, [$this->ahmed]);

        $this->from(route('enrollments.index'))
            ->delete(route('enrollments.destroy', [$this->databases, $this->ahmed]))
            ->assertRedirect(route('enrollments.index'));

        $this->assertDatabaseMissing('course_student', ['student_id' => $this->ahmed->id]);
    }

    public function test_wrong_form_method_goes_back_with_a_message_instead_of_an_error_page(): void
    {
        $this->withSession(['admin_id' => 1])
            ->from(route('admin.courses.show', $this->databases))
            ->put(route('admin.courses.groups.store', $this->databases), ['name' => 'Group 9'])
            ->assertRedirect(route('admin.courses.show', $this->databases))
            ->assertSessionHas('error');
    }
}
