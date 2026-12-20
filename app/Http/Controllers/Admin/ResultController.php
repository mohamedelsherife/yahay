<?php

namespace App\Http\Controllers\Admin;

use App\Grade;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveResultsRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResultController extends Controller
{
    /** All courses with how many students are enrolled and how many have a full grade. */
    public function index(Request $request): View
    {
        $courses = Course::withCount([
            'students',
            'students as graded_count' => fn ($q) => $q->whereNotNull('course_student.midterm')
                ->whereNotNull('course_student.final_exam'),
        ])
            ->when($request->search, fn ($q, $search) => $q->where('name', 'LIKE', "%{$search}%")
                ->orWhere('code', 'LIKE', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return view('admin.results.index', compact('courses'));
    }

    /** One course: every enrolled student with inputs for the midterm and final exam marks. */
    public function edit(Course $course): View
    {
        $students = $course->students()->orderBy('name')->get();

        return view('admin.results.edit', [
            'course' => $course,
            'students' => $students,
            'midtermMax' => Grade::MIDTERM_MAX,
            'finalMax' => Grade::FINAL_MAX,
        ]);
    }

    public function update(SaveResultsRequest $request, Course $course): RedirectResponse
    {
        DB::transaction(function () use ($request, $course): void {
            foreach ($request->marks() as $studentId => $marks) {
                $course->students()->updateExistingPivot($studentId, $marks);
            }
        });

        return redirect()->route('admin.results.edit', $course)
            ->with('success', "Results of {$course->name} saved.");
    }
}
