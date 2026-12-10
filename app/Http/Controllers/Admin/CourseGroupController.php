<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCourseGroupRequest;
use App\Models\Course;
use App\Models\CourseGroup;
use App\Models\GroupLecture;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseGroupController extends Controller
{
    /** All courses with how many groups each one has. */
    public function index(Request $request): View
    {
        $courses = Course::withCount('groups')
            ->when($request->search, fn ($q, $search) => $q->where('name', 'LIKE', "%{$search}%")
                ->orWhere('code', 'LIKE', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return view('admin.courses.index', compact('courses'));
    }

    /** One course: its groups with their schedules, and a form to add a group. */
    public function show(Course $course): View
    {
        $course->load(['groups' => fn ($q) => $q->orderBy('name'), 'groups.lectures']);

        foreach ($course->groups as $group) {
            $group->setRelation('lectures', GroupLecture::sortForWeek($group->lectures));
        }

        return view('admin.courses.groups', [
            'course' => $course,
            'days' => GroupLecture::DAYS,
            'suggestedName' => 'Group '.($course->groups->count() + 1),
        ]);
    }

    public function edit(Course $course, CourseGroup $group): View
    {
        $group->setRelation('lectures', GroupLecture::sortForWeek($group->lectures));

        return view('admin.courses.group-edit', [
            'course' => $course,
            'group' => $group,
            'days' => GroupLecture::DAYS,
        ]);
    }

    public function store(SaveCourseGroupRequest $request, Course $course): RedirectResponse
    {
        DB::transaction(function () use ($request, $course): void {
            $group = $course->groups()->create($request->safe()->only(['name', 'instructor', 'capacity']));
            $group->lectures()->createMany($request->lectures());
        });

        return redirect()->route('admin.courses.show', $course)
            ->with('success', "Group \"{$request->name}\" added with ".count($request->lectures()).' lecture time(s).');
    }

    /** Saves the group's details and replaces its lecture times with the submitted ones. */
    public function update(SaveCourseGroupRequest $request, Course $course, CourseGroup $group): RedirectResponse
    {
        DB::transaction(function () use ($request, $group): void {
            $group->update($request->safe()->only(['name', 'instructor', 'capacity']));
            $group->lectures()->delete();
            $group->lectures()->createMany($request->lectures());
        });

        return redirect()->route('admin.courses.show', $course)
            ->with('success', "Group \"{$group->name}\" updated.");
    }

    public function destroy(Course $course, CourseGroup $group): RedirectResponse
    {
        $group->delete();

        return redirect()->route('admin.courses.show', $course)
            ->with('success', "Group \"{$group->name}\" deleted.");
    }
}
