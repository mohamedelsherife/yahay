<?php

namespace App\Http\Controllers;

use App\Grade;
use App\Models\Course;
use App\Models\CourseGroup;
use App\Models\GroupLecture;
use App\Models\Student;
use App\Services\EnrollmentRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentPortalController extends Controller
{
    public function __construct(private EnrollmentRules $rules) {}

    public function loginForm(): View
    {
        return view('student.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $student = Student::where('email', $credentials['email'])->first();

        if (! $student || ! $student->password || ! Hash::check($credentials['password'], $student->password)) {
            return back()
                ->withErrors(['email' => 'Wrong email or password. If you have no password yet, ask the administrator to set one.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put([
            'student_id' => $student->id,
            'student_name' => $student->name,
        ]);

        return redirect()->route('student.courses');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['student_id', 'student_name']);
        $request->session()->regenerateToken();

        return redirect()->route('student.login')->with('success', 'You have been logged out.');
    }

    /** The student's registered courses and weekly schedule. */
    public function courses(Request $request): View
    {
        $student = $this->currentStudent($request);

        $registered = $student->courses->sortBy('name')->map(function (Course $course) use ($student) {
            $group = $student->groups->firstWhere('id', $course->pivot->course_group_id);

            return [
                'course' => $course,
                'group' => $group,
                'lectures' => $group ? GroupLecture::sortForWeek($group->lectures) : collect(),
            ];
        })->values();

        return view('student.courses', [
            'student' => $student,
            'registered' => $registered,
            'week' => $this->weeklySchedule($registered),
            'totalCredits' => $student->courses->sum('credit_hours'),
            'availableCount' => Course::whereNotIn('id', $student->courses->pluck('id'))->count(),
        ]);
    }

    /** Add Course: pick a course, then one of its groups; a conflict is shown on submit. */
    public function addForm(Request $request): View
    {
        $student = $this->currentStudent($request);

        $available = Course::with([
            'groups' => fn ($q) => $q->orderBy('name')->withCount('students'),
            'groups.lectures',
        ])
            ->whereNotIn('id', $student->courses->pluck('id'))
            ->orderBy('course_semester')
            ->orderBy('name')
            ->get()
            ->map(function (Course $course) use ($student) {
                return [
                    'course' => $course,
                    'groups' => $course->groups->map(fn (CourseGroup $group) => [
                        'group' => $group->setRelation('course', $course),
                        'lectures' => GroupLecture::sortForWeek($group->lectures),
                        'seatsLeft' => $this->rules->seatsLeft($group),
                        // Shown to the student when they click "Add Course" with this group.
                        'blocked' => $this->blockReason($student, $group),
                    ]),
                ];
            });

        return view('student.add-course', [
            'student' => $student,
            'available' => $available,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_group_id' => ['required', 'integer', 'exists:course_groups,id'],
        ]);

        $student = $this->currentStudent($request);

        $error = DB::transaction(function () use ($student, $data): ?string {
            // Lock the group so two students cannot take the last seat at the same time.
            $group = CourseGroup::with(['course', 'lectures'])->lockForUpdate()->findOrFail($data['course_group_id']);

            if ($reason = $this->blockReason($student, $group)) {
                return $reason;
            }

            $student->courses()->attach($group->course_id, ['course_group_id' => $group->id]);

            return null;
        });

        if ($error) {
            return redirect()->route('student.courses.add')->withInput()->with('error', $error);
        }

        $group = CourseGroup::with('course')->find($data['course_group_id']);

        return redirect()->route('student.courses')
            ->with('success', "You are registered in {$group->course->name} – {$group->name}.");
    }

    /** Change Group: pick another group of a course the student already registered. */
    public function changeGroupForm(Request $request, Course $course): View|RedirectResponse
    {
        $student = $this->currentStudent($request);
        $registered = $student->courses->firstWhere('id', $course->id);

        if (! $registered) {
            return redirect()->route('student.courses')->with('error', "You are not registered in {$course->name}.");
        }

        $course->load(['groups' => fn ($q) => $q->orderBy('name')->withCount('students'), 'groups.lectures']);
        $currentGroupId = $registered->pivot->course_group_id;
        $currentGroup = $course->groups->firstWhere('id', $currentGroupId);

        return view('student.change-group', [
            'student' => $student,
            'course' => $course,
            'currentGroup' => $currentGroup,
            'currentLectures' => $currentGroup ? GroupLecture::sortForWeek($currentGroup->lectures) : collect(),
            'options' => $course->groups
                ->reject(fn (CourseGroup $group) => $group->id === $currentGroupId)
                ->map(fn (CourseGroup $group) => [
                    'group' => $group->setRelation('course', $course),
                    'lectures' => GroupLecture::sortForWeek($group->lectures),
                    'seatsLeft' => $this->rules->seatsLeft($group),
                    'blocked' => $this->blockReason($student, $group, switching: true),
                ])
                ->values(),
        ]);
    }

    public function changeGroup(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'course_group_id' => [
                'required', 'integer',
                Rule::exists('course_groups', 'id')->where('course_id', $course->id),
            ],
        ], [
            'course_group_id.required' => 'Choose the group you want to move to.',
            'course_group_id.exists' => 'That group does not belong to this course.',
        ]);

        $student = $this->currentStudent($request);
        $registered = $student->courses->firstWhere('id', $course->id);

        if (! $registered) {
            return redirect()->route('student.courses')->with('error', "You are not registered in {$course->name}.");
        }

        $oldGroup = $student->groups->firstWhere('id', $registered->pivot->course_group_id);

        $error = DB::transaction(function () use ($student, $course, $data, $oldGroup): ?string {
            // Lock the new group so its last seat can't be taken twice.
            $group = CourseGroup::with(['course', 'lectures'])->lockForUpdate()->findOrFail($data['course_group_id']);

            if ($oldGroup && $oldGroup->id === $group->id) {
                return "You are already in {$group->name}.";
            }

            if ($reason = $this->blockReason($student, $group, switching: true)) {
                return $reason;
            }

            $student->courses()->updateExistingPivot($course->id, ['course_group_id' => $group->id]);

            return null;
        });

        if ($error) {
            return redirect()->route('student.courses.change', $course)->withInput()->with('error', $error);
        }

        $newGroup = $course->groups()->find($data['course_group_id']);

        return redirect()->route('student.courses')->with('success', $oldGroup
            ? "{$course->name}: you moved from {$oldGroup->name} to {$newGroup->name}."
            : "{$course->name}: you are now in {$newGroup->name}.");
    }

    public function drop(Request $request, Course $course): RedirectResponse
    {
        $student = $this->currentStudent($request);

        if (! $student->courses->contains('id', $course->id)) {
            return back()->with('error', "You are not registered in {$course->name}.");
        }

        $registered = $student->courses->firstWhere('id', $course->id);

        if ($registered->pivot->midterm !== null || $registered->pivot->final_exam !== null) {
            return back()->with('error', "You cannot drop {$course->name} because your marks have already been entered.");
        }

        $student->courses()->detach($course->id);

        return back()->with('success', "You dropped {$course->name}.");
    }

    /** The student's midterm, final exam, total and letter grade in every registered course. */
    public function results(Request $request): View
    {
        $student = $this->currentStudent($request);

        $results = $student->courses->sortBy('name')->map(fn (Course $course): array => [
            'course' => $course,
            'midterm' => $course->pivot->midterm,
            'finalExam' => $course->pivot->final_exam,
            'total' => Grade::total($course->pivot->midterm, $course->pivot->final_exam),
            'grade' => Grade::fromMarks($course->pivot->midterm, $course->pivot->final_exam),
        ])->values();

        return view('student.results', [
            'student' => $student,
            'results' => $results,
            'midtermMax' => Grade::MIDTERM_MAX,
            'finalMax' => Grade::FINAL_MAX,
        ]);
    }

    private function currentStudent(Request $request): Student
    {
        return Student::with(['courses', 'groups.course', 'groups.lectures'])
            ->findOrFail($request->session()->get('student_id'));
    }

    /**
     * Why the student cannot join this group, or null if they can.
     * When switching groups inside a course they already take, being in that
     * course is expected, and their current group there is ignored for clashes.
     */
    private function blockReason(Student $student, CourseGroup $group, bool $switching = false): ?string
    {
        $existing = $this->rules->existingEnrollment($student, $group);
        if ($existing['enrolled'] && ! $switching) {
            return "You are already registered in {$group->course->name}"
                .($existing['group'] ? " ({$existing['group']->name})." : '.');
        }

        if ($clash = $this->rules->findClash($student, $group)) {
            return sprintf(
                'Time conflict: %s (%s) overlaps your %s – %s lecture (%s).',
                $group->name, $clash['ours']->label,
                $clash['group']->course->name, $clash['group']->name, $clash['theirs']->label,
            );
        }

        if ($this->rules->seatsLeft($group) === 0) {
            return "{$group->name} is full.";
        }

        return null;
    }

    /**
     * The student's lectures grouped by week day.
     *
     * @param  Collection<int, array{course: Course, group: ?CourseGroup, lectures: Collection<int, GroupLecture>}>  $registered
     * @return array<string, array<int, array{start: string, end: string, course: string, group: string, room: ?string}>>
     */
    private function weeklySchedule(Collection $registered): array
    {
        $week = [];

        foreach ($registered as $entry) {
            foreach ($entry['lectures'] as $lecture) {
                $week[$lecture->day][] = [
                    'start' => $lecture->start,
                    'end' => $lecture->end,
                    'course' => $entry['course']->name,
                    'group' => $entry['group']->name,
                    'room' => $lecture->room,
                ];
            }
        }

        $ordered = [];
        foreach (array_keys(GroupLecture::DAYS) as $day) {
            if (isset($week[$day])) {
                usort($week[$day], fn ($a, $b) => strcmp($a['start'], $b['start']));
                $ordered[$day] = $week[$day];
            }
        }

        return $ordered;
    }
}
