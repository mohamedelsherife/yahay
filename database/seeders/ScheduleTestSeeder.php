<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseGroup;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Test data for the enrollment page: course groups whose lecture times
 * deliberately clash (or just touch), a full group, and students already
 * enrolled so the clashes show up.
 *
 * Safe to run more than once: php artisan db:seed --class=ScheduleTestSeeder
 */
class ScheduleTestSeeder extends Seeder
{
    /** Student portal password for the test students. */
    private const PASSWORD = 'password123';

    /**
     * course code => [group name => [capacity, [[day, start, end, room], ...]]]
     *
     * @var array<string, array<string, array{0: ?int, 1: array<int, array{0: string, 1: string, 2: string, 3: string}>}>>
     */
    private const GROUPS = [
        'CS101' => [
            'Group A' => [50, [['tuesday', '10:30', '12:00', 'Hall 1']]],
            'Group B' => [40, [['wednesday', '11:00', '13:00', 'Hall 2']]],
        ],
        'CS221' => [
            // Overlaps CS101 Group A (Tuesday 10:30–12:00).
            'Group 1' => [30, [['tuesday', '11:00', '12:30', 'Lab 1']]],
            // Starts exactly when CS101 Group A ends: NOT a conflict.
            'Group 2' => [30, [['tuesday', '12:00', '13:30', 'Lab 1']]],
        ],
        'MATH101' => [
            // Overlaps CS101 Group B (Wednesday 11:00–13:00).
            'Group 1' => [60, [['wednesday', '12:00', '13:30', 'Hall 3']]],
            'Group 2' => [60, [['sunday', '09:00', '10:30', 'Hall 3']]],
        ],
        'CS102' => [
            // Overlaps MATH101 Group 2 (Sunday 09:00–10:30). Only 2 seats.
            'Group 1' => [2, [['sunday', '10:00', '11:30', 'Hall 4']]],
        ],
        'CS301' => [
            // No conflict with anything.
            'Group 1' => [35, [['monday', '09:00', '10:30', 'Lab 2'], ['thursday', '09:00', '10:30', 'Lab 2']]],
        ],
        'ENG101' => [
            // One seat, already taken by Sara Test: shows as "Full".
            'Group 1' => [1, [['thursday', '13:00', '14:00', 'Room 12']]],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $groups = [];

            foreach (self::GROUPS as $code => $courseGroups) {
                $course = Course::where('code', $code)->firstOrFail();

                foreach ($courseGroups as $name => [$capacity, $lectures]) {
                    $group = CourseGroup::updateOrCreate(
                        ['course_id' => $course->id, 'name' => $name],
                        ['capacity' => $capacity],
                    );

                    $group->lectures()->delete();
                    $group->lectures()->createMany(array_map(fn (array $lecture) => [
                        'day' => $lecture[0],
                        'start_time' => $lecture[1],
                        'end_time' => $lecture[2],
                        'room' => $lecture[3],
                    ], $lectures));

                    $groups["{$code} {$name}"] = $group;
                }
            }

            $omar = Student::updateOrCreate(['email' => 'omar.test@example.com'], ['name' => 'Omar Test', 'password' => self::PASSWORD]);
            $sara = Student::updateOrCreate(['email' => 'sara.test@example.com'], ['name' => 'Sara Test', 'password' => self::PASSWORD]);
            Student::updateOrCreate(['email' => 'nour.test@example.com'], ['name' => 'Nour Test', 'password' => self::PASSWORD]);

            $this->enroll($omar, $groups['CS101 Group A']);
            $this->enroll($omar, $groups['MATH101 Group 2']);
            $this->enroll($sara, $groups['CS101 Group B']);
            $this->enroll($sara, $groups['ENG101 Group 1']);
        });
    }

    private function enroll(Student $student, CourseGroup $group): void
    {
        $student->courses()->syncWithoutDetaching([
            $group->course_id => ['course_group_id' => $group->id],
        ]);
    }
}
