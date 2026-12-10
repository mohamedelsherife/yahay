<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollStudentsRequest;
use App\Models\Course;
use App\Models\CourseGroup;
use App\Models\GroupLecture;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function create(): View
    {
        $courses = Course::with(['groups' => fn ($q) => $q->orderBy('name')->withCount('students'), 'groups.lectures'])
            ->orderBy('name')
            ->get();

        $students = Student::with(['courses', 'groups.course', 'groups.lectures'])
            ->orderBy('name')
            ->get();

        return view('enrollments.create', [
            'courses' => $courses,
            'students' => $students,
            'scheduleData' => [
                'groups' => $courses->flatMap->groups->mapWithKeys(fn (CourseGroup $group) => [
                    $group->id => [
                        'courseId' => $group->course_id,
                        'name' => $group->name,
                        'seatsLeft' => $group->seatsLeft($group->students_count),
                        'lectures' => $this->lecturesForJs($group),
                    ],
                ]),
                'students' => $students->mapWithKeys(fn (Student $student) => [
                    $student->id => [
                        'name' => $student->name,
                        'courses' => $student->courses->mapWithKeys(fn (Course $course) => [
                            $course->id => optional($student->groups->firstWhere('id', $course->pivot->course_group_id))->name,
                        ]),
                        'groups' => $student->groups->map(fn (CourseGroup $group) => [
                            'label' => "{$group->course->name} – {$group->name}",
                            'lectures' => $this->lecturesForJs($group),
                        ])->values(),
                    ],
                ]),
            ],
        ]);
    }

    public function store(EnrollStudentsRequest $request): RedirectResponse
    {
        $course = Course::findOrFail($request->integer('course_id'));
        $group = $course->groups()->findOrFail($request->integer('course_group_id'));
        $studentIds = $request->validated('student_ids');

        $course->students()->attach(array_fill_keys($studentIds, ['course_group_id' => $group->id]));

        return redirect()
            ->route('enrollments.create', ['course_id' => $course->id, 'course_group_id' => $group->id])
            ->with('success', sprintf('%d student(s) enrolled in %s – %s.', count($studentIds), $course->name, $group->name));
    }

    public function index(): View
    {
        $courses = Course::with(['students' => fn ($q) => $q->orderBy('name'), 'groups'])
            ->orderBy('name')
            ->get();

        return view('enrollments.index', compact('courses'));
    }

    public function destroy(Course $course, Student $student): RedirectResponse
    {
        $course->students()->detach($student->id);

        return back()->with('success', "{$student->name} was removed from {$course->name}.");
    }

    /**
     * @return array<int, array{day: string, start: string, end: string, label: string}>
     */
    private function lecturesForJs(CourseGroup $group): array
    {
        return GroupLecture::sortForWeek($group->lectures)
            ->map(fn (GroupLecture $lecture) => [
                'day' => $lecture->day,
                'start' => $lecture->start,
                'end' => $lecture->end,
                'label' => $lecture->label,
            ])
            ->all();
    }
}
