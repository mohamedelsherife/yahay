<?php

namespace App\Http\Requests;

use App\Models\CourseGroup;
use App\Models\Student;
use App\Services\EnrollmentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Enrolls students in one group of a course. Nothing is saved if any selected
 * student is already in the course, has a time conflict, or the group is full.
 */
class EnrollStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'course_group_id' => [
                'required', 'integer',
                Rule::exists('course_groups', 'id')->where('course_id', $this->integer('course_id')),
            ],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_id.required' => 'Choose a course.',
            'course_group_id.required' => 'Choose a group for this course.',
            'course_group_id.exists' => 'The chosen group does not belong to this course.',
            'student_ids.required' => 'Select at least one student.',
            'student_ids.min' => 'Select at least one student.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $group = CourseGroup::with(['course', 'lectures'])->withCount('students')->findOrFail($this->integer('course_group_id'));

                $students = Student::with(['courses', 'groups.course', 'groups.lectures'])
                    ->whereIn('id', $this->input('student_ids'))
                    ->orderBy('name')
                    ->get();

                foreach ($students as $student) {
                    $this->checkStudent($validator, $student, $group);
                }

                if ($group->capacity !== null && $group->students_count + $students->count() > $group->capacity) {
                    $seatsLeft = $group->seatsLeft($group->students_count);
                    $validator->errors()->add('student_ids', sprintf(
                        '%s has %d free seat(s) out of %d, but you selected %d student(s).',
                        $group->name, $seatsLeft, $group->capacity, $students->count(),
                    ));
                }
            },
        ];
    }

    private function checkStudent(Validator $validator, Student $student, CourseGroup $group): void
    {
        $rules = app(EnrollmentRules::class);
        $existing = $rules->existingEnrollment($student, $group);

        if ($existing['enrolled']) {
            $validator->errors()->add('student_ids', sprintf(
                '%s is already enrolled in %s%s.',
                $student->name,
                $group->course->name,
                $existing['group'] ? " ({$existing['group']->name})" : '',
            ));

            return;
        }

        if ($clash = $rules->findClash($student, $group)) {
            $validator->errors()->add('student_ids', sprintf(
                'Time conflict for %s: %s – %s is on %s, but %s is already taking %s – %s on %s.',
                $student->name,
                $group->course->name, $group->name, $clash['ours']->label,
                $student->name,
                $clash['group']->course->name, $clash['group']->name, $clash['theirs']->label,
            ));
        }
    }
}
