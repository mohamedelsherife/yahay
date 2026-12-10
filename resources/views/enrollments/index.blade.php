<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Enrollments</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('admin.partials.nav')

    <div class="page-header">
        <div>
            <p class="eyebrow">Course registration</p>
            <h1>Course Enrollments</h1>
            <p class="subtitle">See who is enrolled in each course and in which group.</p>
        </div>
        <a class="btn" href="{{ route('enrollments.create') }}"><i class="fa-solid fa-user-plus"></i> Enroll Students</a>
    </div>

    @if(session('success'))
        <div class="alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="enrollment-course-list">
        @forelse($courses as $course)
            @php($count = $course->students->count())
            <section class="panel">
                <div class="table-heading enrollment-course-heading">
                    <div>
                        <p class="eyebrow">{{ $course->code }}</p>
                        <h2>{{ $course->name }}</h2>
                        <p class="field-hint">Semester {{ $course->course_semester }} · {{ $course->groups->count() }} {{ Str::plural('group', $course->groups->count()) }}</p>
                    </div>
                    <span class="count">
                        {{ $count }} {{ Str::plural('student', $count) }} enrolled
                    </span>
                </div>

                @if($count > 0)
                    <div class="table-scroll">
                        <table aria-label="Students enrolled in {{ $course->name }}">
                            <thead>
                                <tr>
                                    <th scope="col">Student ID</th>
                                    <th scope="col">Student Name</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Group</th>
                                    <th scope="col">Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($course->students as $student)
                                    <tr>
                                        <td class="student-id">#{{ $student->id }}</td>
                                        <td class="student-name">{{ $student->name }}</td>
                                        <td class="student-email">{{ $student->email }}</td>
                                        <td>{{ $course->groups->firstWhere('id', $student->pivot->course_group_id)?->name ?? '—' }}</td>
                                        <td>
                                            <form action="{{ route('enrollments.destroy', [$course, $student]) }}" method="POST"
                                                  onsubmit="return confirm('Remove ' + @js($student->name) + ' from ' + @js($course->name) + '?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Remove from course"><i class="fa-solid fa-user-minus"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state">
                        <p>No students enrolled.</p>
                        <a href="{{ route('enrollments.create', ['course_id' => $course->id]) }}">Enroll students &rarr;</a>
                    </div>
                @endif
            </section>
        @empty
            <section class="panel empty-state">
                <p>No courses available yet.</p>
                <a class="btn btn-secondary" href="{{ route('courses.create') }}">Add a Course</a>
            </section>
        @endforelse
    </div>
</body>
</html>
