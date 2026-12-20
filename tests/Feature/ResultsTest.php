<?php

namespace Tests\Feature;

use App\Grade;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResultsTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private Student $omar;

    private Student $sara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::create(['name' => 'Databases', 'code' => 'CS301', 'credit_hours' => 3, 'course_semester' => 3, 'course_prereq' => false]);
        $group = $this->course->groups()->create(['name' => 'Group 1']);

        $this->omar = Student::create(['name' => 'Omar', 'email' => 'omar@example.com', 'password' => 'secret123']);
        $this->sara = Student::create(['name' => 'Sara', 'email' => 'sara@example.com']);

        $this->course->students()->attach([
            $this->omar->id => ['course_group_id' => $group->id],
            $this->sara->id => ['course_group_id' => $group->id],
        ]);
    }

    private function asAdmin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    private function asOmar(): static
    {
        return $this->withSession(['student_id' => $this->omar->id, 'student_name' => $this->omar->name]);
    }

    /**
     * @return array<string, array{0: float, 1: Grade}>
     */
    public static function totalsAndGrades(): array
    {
        return [
            '100 is A' => [100, Grade::A],
            '90 is A' => [90, Grade::A],
            '89.75 is B' => [89.75, Grade::B],
            '80 is B' => [80, Grade::B],
            '70 is C' => [70, Grade::C],
            '60 is D' => [60, Grade::D],
            '59.5 is F' => [59.5, Grade::F],
            '0 is F' => [0, Grade::F],
        ];
    }

    #[DataProvider('totalsAndGrades')]
    public function test_the_total_decides_the_letter_grade(float $total, Grade $expected): void
    {
        $this->assertSame($expected, Grade::fromTotal($total));
    }

    public function test_there_is_no_grade_until_both_marks_are_entered(): void
    {
        $this->assertNull(Grade::fromMarks(30, null));
        $this->assertNull(Grade::fromMarks(null, 50));
        $this->assertSame(30.0, Grade::total(30, null));
        $this->assertNull(Grade::total(null, null));
        $this->assertSame(Grade::B, Grade::fromMarks('35.00', '50.00'));
    }

    public function test_admin_enters_marks_and_sees_the_total_and_grade(): void
    {
        $this->asAdmin()->put(route('admin.results.update', $this->course), [
            'results' => [
                $this->omar->id => ['midterm' => 35, 'final_exam' => 57],
                $this->sara->id => ['midterm' => 20, 'final_exam' => ''],
            ],
        ])->assertRedirect(route('admin.results.edit', $this->course));

        $this->assertDatabaseHas('course_student', ['student_id' => $this->omar->id, 'midterm' => 35, 'final_exam' => 57]);
        $this->assertDatabaseHas('course_student', ['student_id' => $this->sara->id, 'midterm' => 20, 'final_exam' => null]);

        $this->asAdmin()->get(route('admin.results.edit', $this->course))
            ->assertOk()
            ->assertSeeInOrder(['Omar', '92', 'A'])
            ->assertSeeInOrder(['Sara', 'Pending']);
    }

    public function test_marks_above_the_maximum_are_rejected(): void
    {
        $this->asAdmin()->from(route('admin.results.edit', $this->course))->put(route('admin.results.update', $this->course), [
            'results' => [$this->omar->id => ['midterm' => Grade::MIDTERM_MAX + 1, 'final_exam' => Grade::FINAL_MAX + 1]],
        ])
            ->assertRedirect(route('admin.results.edit', $this->course))
            ->assertSessionHasErrors(["results.{$this->omar->id}.midterm", "results.{$this->omar->id}.final_exam"]);

        $this->assertDatabaseHas('course_student', ['student_id' => $this->omar->id, 'midterm' => null]);
    }

    public function test_marks_for_a_student_outside_the_course_are_rejected(): void
    {
        $stranger = Student::create(['name' => 'Ali', 'email' => 'ali@example.com']);

        $this->asAdmin()->put(route('admin.results.update', $this->course), [
            'results' => [$stranger->id => ['midterm' => 30, 'final_exam' => 50]],
        ])->assertSessionHasErrors('results');

        $this->assertDatabaseMissing('course_student', ['student_id' => $stranger->id]);
    }

    public function test_the_results_list_counts_graded_students(): void
    {
        $this->course->students()->updateExistingPivot($this->omar->id, ['midterm' => 30, 'final_exam' => 40]);

        $this->asAdmin()->get(route('admin.results.index'))
            ->assertOk()
            ->assertSee('Databases')
            ->assertSee('1 / 2');
    }

    public function test_the_student_sees_their_marks_total_and_grade(): void
    {
        $this->course->students()->updateExistingPivot($this->omar->id, ['midterm' => 25.5, 'final_exam' => 40]);
        $this->course->students()->updateExistingPivot($this->sara->id, ['midterm' => 40, 'final_exam' => 60]);

        $this->asOmar()->get(route('student.results'))
            ->assertOk()
            ->assertSeeInOrder(['Databases', '25.5', '40', '65.5', 'D']);
    }

    public function test_the_grade_shows_pending_until_both_marks_are_in(): void
    {
        $this->course->students()->updateExistingPivot($this->omar->id, ['midterm' => 30]);

        $this->asOmar()->get(route('student.results'))
            ->assertOk()
            ->assertSee('Pending');
    }

    public function test_a_student_cannot_drop_a_course_that_has_marks(): void
    {
        $this->course->students()->updateExistingPivot($this->omar->id, ['midterm' => 30]);

        $this->asOmar()->delete(route('student.courses.drop', $this->course))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('course_student', ['student_id' => $this->omar->id, 'course_id' => $this->course->id]);
    }

    public function test_only_admins_can_open_the_results_pages(): void
    {
        $this->get(route('student.results'))->assertRedirect(route('student.login'));
        $this->get(route('admin.results.index'))->assertRedirect(route('admin.login'));
        $this->asOmar()->put(route('admin.results.update', $this->course), ['results' => []])->assertRedirect(route('admin.login'));
    }
}
