<?php

namespace App\Services;

use App\Models\CourseGroup;
use App\Models\GroupLecture;
use App\Models\Student;

/**
 * The rules for putting a student in a course group, shared by the admin
 * enrollment page and the student registration page.
 *
 * Expects the student's `courses`, `groups.course` and `groups.lectures`
 * and the group's `lectures` to be loaded (they are loaded if missing).
 */
class EnrollmentRules
{
    /**
     * Whether the student is already in the group's course, and in which group.
     *
     * @return array{enrolled: bool, group: ?CourseGroup}
     */
    public function existingEnrollment(Student $student, CourseGroup $group): array
    {
        $student->loadMissing(['courses', 'groups']);
        $course = $student->courses->firstWhere('id', $group->course_id);

        return [
            'enrolled' => $course !== null,
            'group' => $course ? $student->groups->firstWhere('id', $course->pivot->course_group_id) : null,
        ];
    }

    /**
     * The first lecture of another course the student takes that overlaps this group.
     *
     * @return array{group: CourseGroup, ours: GroupLecture, theirs: GroupLecture}|null
     */
    public function findClash(Student $student, CourseGroup $group): ?array
    {
        $student->loadMissing(['groups.course', 'groups.lectures']);
        $group->loadMissing('lectures');

        foreach ($student->groups as $otherGroup) {
            if ($otherGroup->course_id === $group->course_id) {
                continue;
            }

            foreach ($otherGroup->lectures as $theirs) {
                foreach ($group->lectures as $ours) {
                    if ($ours->overlaps($theirs)) {
                        return ['group' => $otherGroup, 'ours' => $ours, 'theirs' => $theirs];
                    }
                }
            }
        }

        return null;
    }

    /** Free seats left, or null when the group has no limit. */
    public function seatsLeft(CourseGroup $group): ?int
    {
        $enrolled = $group->students_count ?? $group->students()->count();

        return $group->seatsLeft($enrolled);
    }
}
