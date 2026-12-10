<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCourseGroupTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::create([
            'name' => 'Databases',
            'code' => 'CS301',
            'credit_hours' => 3,
            'course_semester' => 3,
            'course_prereq' => false,
        ]);
    }

    private function asAdmin(): static
    {
        return $this->withSession(['admin_id' => 1]);
    }

    /**
     * @return array<string, mixed>
     */
    private function groupPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Group 1',
            'instructor' => 'Dr. Ali',
            'capacity' => 40,
            'lectures' => [
                ['day' => 'sunday', 'start_time' => '09:00', 'end_time' => '10:30', 'room' => 'Hall A'],
                ['day' => 'tuesday', 'start_time' => '09:00', 'end_time' => '10:30', 'room' => 'Hall A'],
            ],
        ], $overrides);
    }

    public function test_guests_are_redirected_to_admin_login(): void
    {
        $this->get(route('admin.courses.show', $this->course))
            ->assertRedirect(route('admin.login'));

        $this->post(route('admin.courses.groups.store', $this->course), $this->groupPayload())
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('course_groups', 0);
    }

    public function test_admin_can_add_a_group_with_all_its_lecture_times_in_one_submit(): void
    {
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.courses.show', $this->course));

        $group = $this->course->groups()->sole();
        $this->assertSame('Dr. Ali', $group->instructor);
        $this->assertSame(['sunday', 'tuesday'], $group->lectures()->orderBy('id')->pluck('day')->all());

        $this->asAdmin()->get(route('admin.courses.show', $this->course))
            ->assertOk()
            ->assertSee('Group 1')
            ->assertSee('Sunday')
            ->assertSee('09:00–10:30')
            ->assertSee('Hall A');
    }

    public function test_add_group_form_posts_a_new_group_even_when_groups_exist(): void
    {
        $existing = $this->course->groups()->create(['name' => 'Group 1']);

        $response = $this->asAdmin()->get(route('admin.courses.show', $this->course))->assertOk();
        $html = $response->getContent();
        $addForm = substr($html, strpos($html, 'id="add-group"'));

        $this->assertStringNotContainsString('name="_method" value="PUT"', $addForm);
        $this->assertStringContainsString('value="Group 2"', $addForm);
        $this->assertStringNotContainsString(route('admin.courses.groups.update', [$this->course, $existing]), $addForm);
    }

    public function test_admin_can_add_multiple_groups_to_one_course(): void
    {
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload());
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload(['name' => 'Group 2']));

        $this->assertSame(2, $this->course->groups()->count());
    }

    public function test_a_group_can_be_saved_without_lecture_times(): void
    {
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload(['lectures' => []]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('course_groups', 1);
        $this->assertDatabaseCount('group_lectures', 0);
    }

    public function test_group_name_must_be_unique_within_a_course(): void
    {
        $this->course->groups()->create(['name' => 'Group 1']);

        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload())
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('group_lectures', 0);
    }

    public function test_lecture_end_time_must_be_after_start_time(): void
    {
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload([
            'lectures' => [['day' => 'sunday', 'start_time' => '11:00', 'end_time' => '10:00']],
        ]))->assertSessionHasErrors('lectures.0.end_time');

        $this->assertDatabaseCount('course_groups', 0);
    }

    public function test_overlapping_lecture_times_in_the_same_form_are_rejected(): void
    {
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload([
            'lectures' => [
                ['day' => 'monday', 'start_time' => '09:00', 'end_time' => '11:00'],
                ['day' => 'monday', 'start_time' => '10:00', 'end_time' => '12:00'],
            ],
        ]))->assertSessionHasErrors('lectures');

        $this->assertDatabaseCount('course_groups', 0);

        // Back-to-back lectures are fine.
        $this->asAdmin()->post(route('admin.courses.groups.store', $this->course), $this->groupPayload([
            'lectures' => [
                ['day' => 'monday', 'start_time' => '09:00', 'end_time' => '11:00'],
                ['day' => 'monday', 'start_time' => '11:00', 'end_time' => '12:00'],
            ],
        ]))->assertSessionHasNoErrors();
    }

    public function test_edit_page_is_prefilled_and_update_replaces_lecture_times(): void
    {
        $group = $this->course->groups()->create(['name' => 'Group 1']);
        $group->lectures()->create(['day' => 'monday', 'start_time' => '09:00', 'end_time' => '11:00', 'room' => 'Old Hall']);

        $this->asAdmin()->get(route('admin.courses.groups.edit', [$this->course, $group]))
            ->assertOk()
            ->assertSee('value="Group 1"', false)
            ->assertSee('value="09:00"', false)
            ->assertSee('Old Hall');

        $this->asAdmin()->put(route('admin.courses.groups.update', [$this->course, $group]), $this->groupPayload([
            'name' => 'Group 1',
            'lectures' => [['day' => 'wednesday', 'start_time' => '12:00', 'end_time' => '13:30', 'room' => 'Lab 2']],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.courses.show', $this->course));

        $this->assertDatabaseMissing('group_lectures', ['room' => 'Old Hall']);
        $this->assertDatabaseHas('group_lectures', ['course_group_id' => $group->id, 'day' => 'wednesday', 'room' => 'Lab 2']);
        $this->assertSame(1, $group->lectures()->count());
    }

    public function test_deleting_a_group_deletes_its_lectures(): void
    {
        $group = $this->course->groups()->create(['name' => 'Group 1']);
        $group->lectures()->create(['day' => 'monday', 'start_time' => '09:00', 'end_time' => '11:00']);

        $this->asAdmin()->delete(route('admin.courses.groups.destroy', [$this->course, $group]))
            ->assertRedirect(route('admin.courses.show', $this->course));

        $this->assertDatabaseCount('course_groups', 0);
        $this->assertDatabaseCount('group_lectures', 0);
    }

    public function test_admin_pages_show_the_nav_bar_with_the_current_page_highlighted(): void
    {
        $this->withSession(['admin_id' => 1, 'admin_name' => 'System Administrator'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('admin-nav', false)
            ->assertSee('System Administrator')
            ->assertSee(route('admin.courses.index'), false)
            ->assertSee('aria-current="page"', false);

        $this->asAdmin()->get(route('admin.courses.show', $this->course))
            ->assertOk()
            ->assertSee('admin-nav', false)
            ->assertSee(route('admin.logout'), false);
    }

    public function test_group_from_another_course_cannot_be_modified_through_this_course(): void
    {
        $otherCourse = Course::create([
            'name' => 'Networks',
            'code' => 'CS302',
            'credit_hours' => 3,
            'course_semester' => 4,
            'course_prereq' => false,
        ]);
        $otherGroup = CourseGroup::create(['course_id' => $otherCourse->id, 'name' => 'Group 1']);

        $this->asAdmin()->delete(route('admin.courses.groups.destroy', [$this->course, $otherGroup]))
            ->assertNotFound();

        $this->asAdmin()->get(route('admin.courses.groups.edit', [$this->course, $otherGroup]))
            ->assertNotFound();

        $this->assertDatabaseHas('course_groups', ['id' => $otherGroup->id]);
    }
}
