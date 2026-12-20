<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseGroup;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private Course $programming;

    private Course $dataStructures;

    private CourseGroup $progA;

    private CourseGroup $dsClash;

    private CourseGroup $dsFree;

    protected function setUp(): void
    {
        parent::setUp();

        $this->student = Student::create(['name' => 'Omar', 'email' => 'omar@example.com', 'password' => 'secret123']);

        $this->programming = Course::create(['name' => 'Programming', 'code' => 'CS101', 'credit_hours' => 3, 'course_semester' => 1, 'course_prereq' => false]);
        $this->dataStructures = Course::create(['name' => 'Data Structures', 'code' => 'CS221', 'credit_hours' => 4, 'course_semester' => 4, 'course_prereq' => false]);

        $this->progA = $this->programming->groups()->create(['name' => 'Group A', 'capacity' => 30]);
        $this->progA->lectures()->create(['day' => 'tuesday', 'start_time' => '10:30', 'end_time' => '12:00']);

        $this->dsClash = $this->dataStructures->groups()->create(['name' => 'Group 1']);
        $this->dsClash->lectures()->create(['day' => 'tuesday', 'start_time' => '11:00', 'end_time' => '12:30']);

        $this->dsFree = $this->dataStructures->groups()->create(['name' => 'Group 2', 'capacity' => 1]);
        $this->dsFree->lectures()->create(['day' => 'tuesday', 'start_time' => '12:00', 'end_time' => '13:30', 'room' => 'Lab 1']);
    }

    private function asStudent(): static
    {
        return $this->withSession(['student_id' => $this->student->id, 'student_name' => $this->student->name]);
    }

    public function test_password_is_stored_hashed_and_hidden(): void
    {
        $this->assertNotSame('secret123', $this->student->fresh()->password);
        $this->assertArrayNotHasKey('password', $this->student->toArray());
    }

    public function test_student_can_log_in_and_out(): void
    {
        $this->post(route('student.login.submit'), ['email' => 'omar@example.com', 'password' => 'secret123'])
            ->assertRedirect(route('student.courses'))
            ->assertSessionHas('student_id', $this->student->id);

        $this->post(route('student.logout'))
            ->assertRedirect(route('student.login'))
            ->assertSessionMissing('student_id');
    }

    public function test_wrong_password_or_missing_password_is_rejected(): void
    {
        $this->from(route('student.login'))
            ->post(route('student.login.submit'), ['email' => 'omar@example.com', 'password' => 'nope'])
            ->assertRedirect(route('student.login'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('student_id');

        Student::create(['name' => 'No Password', 'email' => 'nopass@example.com']);

        $this->post(route('student.login.submit'), ['email' => 'nopass@example.com', 'password' => 'anything'])
            ->assertSessionHasErrors('email');
    }

    public function test_guests_cannot_open_the_registration_page(): void
    {
        $this->get(route('student.courses'))->assertRedirect(route('student.login'));
        $this->post(route('student.courses.register'), ['course_group_id' => $this->progA->id])->assertRedirect(route('student.login'));

        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_student_registers_a_course_group(): void
    {
        $this->asStudent()->from(route('student.courses.add'))
            ->post(route('student.courses.register'), ['course_group_id' => $this->progA->id])
            ->assertRedirect(route('student.courses'))
            ->assertSessionHas('success', 'You are registered in Programming – Group A.');

        $this->assertDatabaseHas('course_student', [
            'student_id' => $this->student->id,
            'course_id' => $this->programming->id,
            'course_group_id' => $this->progA->id,
        ]);

        $this->asStudent()->get(route('student.courses'))
            ->assertOk()
            ->assertSee('My Week')
            ->assertSee('Tuesday 10:30–12:00')
            ->assertSee('3 credit hours');
    }

    public function test_registration_page_shows_why_a_group_is_blocked(): void
    {
        $this->student->courses()->attach($this->programming->id, ['course_group_id' => $this->progA->id]);

        $this->asStudent()->get(route('student.courses.add'))
            ->assertOk()
            ->assertSee('Data Structures')
            ->assertDontSee('<option value="'.$this->programming->id.'"', false)
            ->assertSee('Time conflict: Group 1 (Tuesday 11:00–12:30) overlaps your Programming – Group A lecture (Tuesday 10:30–12:00).')
            ->assertSee('1 seat left');
    }

    public function test_clashing_group_is_refused_with_a_message(): void
    {
        $this->student->courses()->attach($this->programming->id, ['course_group_id' => $this->progA->id]);

        $this->asStudent()->from(route('student.courses.add'))
            ->post(route('student.courses.register'), ['course_group_id' => $this->dsClash->id])
            ->assertRedirect(route('student.courses.add'))
            ->assertSessionHas('error', 'Time conflict: Group 1 (Tuesday 11:00–12:30) overlaps your Programming – Group A lecture (Tuesday 10:30–12:00).');

        $this->assertDatabaseMissing('course_student', ['course_id' => $this->dataStructures->id]);

        // Back-to-back is fine.
        $this->asStudent()->post(route('student.courses.register'), ['course_group_id' => $this->dsFree->id])
            ->assertSessionHas('success');
    }

    public function test_full_group_and_second_group_of_same_course_are_refused(): void
    {
        $other = Student::create(['name' => 'Sara', 'email' => 'sara@example.com']);
        $other->courses()->attach($this->dataStructures->id, ['course_group_id' => $this->dsFree->id]);

        $this->asStudent()->post(route('student.courses.register'), ['course_group_id' => $this->dsFree->id])
            ->assertSessionHas('error', 'Group 2 is full.');

        $this->asStudent()->post(route('student.courses.register'), ['course_group_id' => $this->progA->id]);
        $progB = $this->programming->groups()->create(['name' => 'Group B']);

        $this->asStudent()->post(route('student.courses.register'), ['course_group_id' => $progB->id])
            ->assertSessionHas('error', 'You are already registered in Programming (Group A).');
    }

    public function test_conflicting_groups_stay_selectable_and_carry_the_reason_for_the_add_button(): void
    {
        $this->student->courses()->attach($this->programming->id, ['course_group_id' => $this->progA->id]);
        $this->dsFree->students()->attach(Student::create(['name' => 'Sara', 'email' => 'sara@example.com'])->id, ['course_id' => $this->dataStructures->id]);

        $html = $this->asStudent()->get(route('student.courses.add'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/value="'.$this->dsClash->id.'"\s+data-summary="[^"]*"\s+data-blocked="Time conflict: Group 1/', $html);
        $this->assertMatchesRegularExpression('/value="'.$this->dsFree->id.'"\s+data-summary="[^"]*"\s+data-blocked="Group 2 is full."/', $html);
        $this->assertStringNotContainsString('disabled', substr($html, strpos($html, 'name="course_group_id"'), 400));
        $this->assertStringContainsString('data-conflict', $html);
    }

    public function test_my_courses_page_links_to_add_course(): void
    {
        $this->asStudent()->get(route('student.courses'))
            ->assertOk()
            ->assertSee(route('student.courses.add'), false)
            ->assertSee('Add your first course');
    }

    public function test_student_can_change_to_another_group_without_conflict(): void
    {
        $this->student->courses()->attach($this->dataStructures->id, ['course_group_id' => $this->dsClash->id]);

        $this->asStudent()->get(route('student.courses'))
            ->assertSee(route('student.courses.change', $this->dataStructures), false);

        $this->asStudent()->put(route('student.courses.change.submit', $this->dataStructures), ['course_group_id' => $this->dsFree->id])
            ->assertRedirect(route('student.courses'))
            ->assertSessionHas('success', 'Data Structures: you moved from Group 1 to Group 2.');

        $this->assertDatabaseHas('course_student', [
            'student_id' => $this->student->id,
            'course_id' => $this->dataStructures->id,
            'course_group_id' => $this->dsFree->id,
        ]);
    }

    public function test_changing_to_a_group_that_clashes_with_another_course_is_refused(): void
    {
        $this->student->courses()->attach($this->programming->id, ['course_group_id' => $this->progA->id]);
        $this->student->courses()->attach($this->dataStructures->id, ['course_group_id' => $this->dsFree->id]);

        $this->asStudent()->get(route('student.courses.change', $this->dataStructures))
            ->assertOk()
            ->assertSee('Your current group')
            ->assertSee('data-blocked="Time conflict: Group 1 (Tuesday 11:00–12:30) overlaps your Programming – Group A lecture (Tuesday 10:30–12:00)."', false);

        $this->asStudent()->put(route('student.courses.change.submit', $this->dataStructures), ['course_group_id' => $this->dsClash->id])
            ->assertRedirect(route('student.courses.change', $this->dataStructures))
            ->assertSessionHas('error', 'Time conflict: Group 1 (Tuesday 11:00–12:30) overlaps your Programming – Group A lecture (Tuesday 10:30–12:00).');

        // Still in the old group.
        $this->assertDatabaseHas('course_student', ['course_id' => $this->dataStructures->id, 'course_group_id' => $this->dsFree->id]);
    }

    public function test_overlap_with_the_group_being_left_is_not_a_conflict(): void
    {
        $this->student->courses()->attach($this->programming->id, ['course_group_id' => $this->progA->id]);
        $progB = $this->programming->groups()->create(['name' => 'Group B']);
        $progB->lectures()->create(['day' => 'tuesday', 'start_time' => '11:00', 'end_time' => '12:00']);

        $this->asStudent()->put(route('student.courses.change.submit', $this->programming), ['course_group_id' => $progB->id])
            ->assertSessionHas('success', 'Programming: you moved from Group A to Group B.');
    }

    public function test_changing_to_a_full_group_or_a_group_of_another_course_is_refused(): void
    {
        $this->student->courses()->attach($this->dataStructures->id, ['course_group_id' => $this->dsClash->id]);
        Student::create(['name' => 'Sara', 'email' => 'sara@example.com'])
            ->courses()->attach($this->dataStructures->id, ['course_group_id' => $this->dsFree->id]);

        $this->asStudent()->put(route('student.courses.change.submit', $this->dataStructures), ['course_group_id' => $this->dsFree->id])
            ->assertSessionHas('error', 'Group 2 is full.');

        $this->asStudent()->put(route('student.courses.change.submit', $this->dataStructures), ['course_group_id' => $this->progA->id])
            ->assertSessionHasErrors(['course_group_id' => 'That group does not belong to this course.']);

        $this->assertDatabaseHas('course_student', ['course_id' => $this->dataStructures->id, 'student_id' => $this->student->id, 'course_group_id' => $this->dsClash->id]);
    }

    public function test_cannot_change_group_of_a_course_not_registered(): void
    {
        $this->asStudent()->get(route('student.courses.change', $this->programming))
            ->assertRedirect(route('student.courses'))
            ->assertSessionHas('error', 'You are not registered in Programming.');

        $this->asStudent()->put(route('student.courses.change.submit', $this->programming), ['course_group_id' => $this->progA->id])
            ->assertRedirect(route('student.courses'));

        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_student_can_drop_a_course(): void
    {
        $this->student->courses()->attach($this->programming->id, ['course_group_id' => $this->progA->id]);

        $this->asStudent()->delete(route('student.courses.drop', $this->programming))
            ->assertSessionHas('success', 'You dropped Programming.');

        $this->assertDatabaseCount('course_student', 0);
    }

    public function test_admin_can_set_a_student_password(): void
    {
        $this->withSession(['admin_id' => 1])->put(route('students.update', $this->student->id), [
            'name' => 'Omar',
            'email' => 'omar@example.com',
            'password' => 'newpass123',
        ])->assertRedirect(route('students.index'));

        $this->post(route('student.login.submit'), ['email' => 'omar@example.com', 'password' => 'newpass123'])
            ->assertRedirect(route('student.courses'));

        // Leaving it empty keeps the password.
        $this->put(route('students.update', $this->student->id), ['name' => 'Omar', 'email' => 'omar@example.com', 'password' => '']);
        $this->assertTrue(password_verify('newpass123', $this->student->fresh()->password));
    }
}
