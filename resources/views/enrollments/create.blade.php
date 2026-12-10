<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll Students</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('admin.partials.nav')

    @php
        $selectedCourse = (string) old('course_id', request('course_id'));
        $selectedGroup = (string) old('course_group_id', request('course_group_id'));
        $selectedStudents = array_map('strval', old('student_ids', []));
    @endphp

    <div class="enrollment-form-container">
        <a class="back-link" href="{{ route('enrollments.index') }}">&larr; Back to Enrollments</a>

        <div class="page-header">
            <div>
                <p class="eyebrow">Course registration</p>
                <h1>Enroll Students</h1>
                <p class="subtitle">Pick a course, pick one of its groups, then tick the students to enroll.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="alert-success" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert-error" role="alert">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="alert-error alert-list" role="alert">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> Nothing was saved. Please fix the following:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel form-panel">
            <form method="POST" action="{{ route('enrollments.store') }}" id="enroll-form">
                @csrf

                {{-- Step 1: course --}}
                <div class="step">
                    <h3 class="step__title"><span class="step__num">1</span> Course</h3>
                    <select id="course_id" name="course_id" required>
                        <option value="">Select a course…</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" @selected($selectedCourse === (string) $course->id)>
                                {{ $course->code }} — {{ $course->name }} ({{ $course->groups->count() }} {{ Str::plural('group', $course->groups->count()) }})
                            </option>
                        @endforeach
                    </select>
                    @if($courses->isEmpty())
                        <p class="field-hint">No courses yet. <a href="{{ route('courses.create') }}">Add a course</a> first.</p>
                    @endif
                </div>

                {{-- Step 2: group --}}
                <div class="step">
                    <h3 class="step__title"><span class="step__num">2</span> Group</h3>
                    <p class="field-hint" data-group-hint>Choose a course first.</p>

                    @foreach($courses as $course)
                        <div class="group-options" data-course="{{ $course->id }}" hidden>
                            @forelse($course->groups as $group)
                                @php($seatsLeft = $group->seatsLeft($group->students_count))
                                <label class="group-option">
                                    <input type="radio" name="course_group_id" value="{{ $group->id }}"
                                           @checked($selectedGroup === (string) $group->id) @disabled($seatsLeft === 0)>
                                    <span class="group-option__body">
                                        <span class="group-option__name">{{ $group->name }}</span>
                                        @if($group->instructor)
                                            <span class="muted">{{ $group->instructor }}</span>
                                        @endif
                                        <span class="group-option__times">
                                            @forelse(\App\Models\GroupLecture::sortForWeek($group->lectures) as $lecture)
                                                <span class="time-chip">{{ $lecture->label }}</span>
                                            @empty
                                                <span class="muted">No lecture times set</span>
                                            @endforelse
                                        </span>
                                    </span>
                                    <span @class(['seats', 'seats--full' => $seatsLeft === 0, 'seats--low' => $seatsLeft !== null && $seatsLeft > 0 && $seatsLeft <= 5])>
                                        @if($seatsLeft === null)
                                            {{ $group->students_count }} enrolled
                                        @elseif($seatsLeft === 0)
                                            Full
                                        @else
                                            {{ $seatsLeft }} of {{ $group->capacity }} seats left
                                        @endif
                                    </span>
                                </label>
                            @empty
                                <p class="field-hint">
                                    This course has no groups yet.
                                    <a href="{{ route('admin.courses.show', $course) }}">Add groups for {{ $course->name }}</a>
                                </p>
                            @endforelse
                        </div>
                    @endforeach
                </div>

                {{-- Step 3: students --}}
                <div class="step">
                    <h3 class="step__title"><span class="step__num">3</span> Students</h3>

                    @if($students->isEmpty())
                        <p class="empty-state">No students yet. <a href="{{ route('students.create') }}">Add a student</a> first.</p>
                    @else
                        <div class="student-tools">
                            <input type="search" id="student-search" placeholder="Search by name or email…" aria-label="Search students">
                            <button type="button" class="btn-secondary" data-select-all>Select all available</button>
                            <button type="button" class="btn-secondary" data-clear>Clear</button>
                        </div>

                        <div class="enrollment-options">
                            @foreach($students as $student)
                                <label class="enrollment-option" data-student="{{ $student->id }}"
                                       data-search="{{ Str::lower($student->name.' '.$student->email) }}">
                                    <input type="checkbox" name="student_ids[]" value="{{ $student->id }}"
                                           @checked(in_array((string) $student->id, $selectedStudents, true))>
                                    <span class="enrollment-person">
                                        <span class="student-name">{{ $student->name }}</span>
                                        <span class="student-email">{{ $student->email }}</span>
                                        <span class="student-status" data-status></span>
                                    </span>
                                    <span class="student-id">#{{ $student->id }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="field-hint" data-no-match hidden>No students match your search.</p>
                    @endif
                </div>

                <div class="enroll-summary" data-summary>Select a course, a group and at least one student.</div>

                <div class="form-actions">
                    <button class="btn" type="submit" data-submit disabled>
                        <i class="fa-solid fa-user-plus"></i> <span data-submit-label>Enroll students</span>
                    </button>
                    <a class="btn btn-secondary" href="{{ route('enrollments.index') }}">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (() => {
            const data = @json($scheduleData);
            const form = document.getElementById('enroll-form');
            const courseSelect = form.querySelector('#course_id');
            const groupHint = form.querySelector('[data-group-hint]');
            const studentRows = [...form.querySelectorAll('[data-student]')];
            const search = form.querySelector('#student-search');
            const summary = form.querySelector('[data-summary]');
            const submit = form.querySelector('[data-submit]');
            const submitLabel = form.querySelector('[data-submit-label]');
            const noMatch = form.querySelector('[data-no-match]');

            const overlaps = (a, b) => a.day === b.day && a.start < b.end && a.end > b.start;
            const plural = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;

            const selectedGroupId = () => form.querySelector('input[name="course_group_id"]:checked')?.value;

            /** Why a student cannot join the chosen course/group, or null if they can. */
            function blockReason(student, courseId, group) {
                if (courseId && courseId in student.courses) {
                    const current = student.courses[courseId];
                    return { type: 'info', text: `Already in this course${current ? ` (${current})` : ''}` };
                }
                if (!group) {
                    return null;
                }
                for (const theirs of student.groups) {
                    for (const lecture of theirs.lectures) {
                        const clash = group.lectures.find((ours) => overlaps(ours, lecture));
                        if (clash) {
                            return { type: 'danger', text: `Time conflict: ${clash.label} overlaps ${theirs.label} (${lecture.label})` };
                        }
                    }
                }
                return null;
            }

            function showCourseGroups() {
                const courseId = courseSelect.value;
                form.querySelectorAll('[data-course]').forEach((box) => {
                    const visible = box.dataset.course === courseId;
                    box.hidden = !visible;
                    if (!visible) {
                        box.querySelectorAll('input').forEach((radio) => { radio.checked = false; });
                    }
                });
                groupHint.hidden = Boolean(courseId);
            }

            function refresh() {
                const courseId = courseSelect.value;
                const groupId = selectedGroupId();
                const group = groupId ? data.groups[groupId] : null;

                for (const row of studentRows) {
                    const checkbox = row.querySelector('input');
                    const status = row.querySelector('[data-status]');
                    const reason = blockReason(data.students[row.dataset.student], courseId, group);

                    checkbox.disabled = Boolean(reason);
                    if (reason) {
                        checkbox.checked = false;
                    }
                    row.classList.toggle('is-blocked', Boolean(reason));
                    row.classList.toggle('is-conflict', reason?.type === 'danger');
                    status.textContent = reason ? reason.text : '';
                }

                const selected = studentRows.filter((row) => row.querySelector('input').checked).length;
                const blocked = studentRows.filter((row) => row.classList.contains('is-conflict')).length;
                const messages = [];
                let ok = Boolean(courseId && group && selected > 0);

                if (!courseId) {
                    messages.push('Select a course.');
                } else if (!group) {
                    messages.push('Select a group.');
                } else {
                    messages.push(`${plural(selected, 'student')} selected for ${group.name}.`);
                    if (group.seatsLeft !== null && selected > group.seatsLeft) {
                        messages.push(`⚠ ${group.name} only has ${plural(group.seatsLeft, 'free seat')}.`);
                        ok = false;
                    }
                    if (blocked > 0) {
                        messages.push(`${plural(blocked, 'student')} can't join because of a time conflict (shown in red).`);
                    }
                }

                summary.textContent = messages.join(' ');
                summary.classList.toggle('is-warning', Boolean(group) && !ok && selected > 0);
                submit.disabled = !ok;
                submitLabel.textContent = selected ? `Enroll ${plural(selected, 'student')}` : 'Enroll students';
            }

            courseSelect.addEventListener('change', () => { showCourseGroups(); refresh(); });
            form.addEventListener('change', (event) => {
                if (event.target.matches('input[name="course_group_id"], input[name="student_ids[]"]')) {
                    refresh();
                }
            });

            search?.addEventListener('input', () => {
                const term = search.value.trim().toLowerCase();
                let shown = 0;
                for (const row of studentRows) {
                    row.hidden = term !== '' && !row.dataset.search.includes(term);
                    shown += row.hidden ? 0 : 1;
                }
                noMatch.hidden = shown > 0;
            });

            form.querySelector('[data-select-all]')?.addEventListener('click', () => {
                studentRows
                    .filter((row) => !row.hidden)
                    .forEach((row) => {
                        const checkbox = row.querySelector('input');
                        if (!checkbox.disabled) {
                            checkbox.checked = true;
                        }
                    });
                refresh();
            });

            form.querySelector('[data-clear]')?.addEventListener('click', () => {
                studentRows.forEach((row) => { row.querySelector('input').checked = false; });
                refresh();
            });

            showCourseGroups();
            // Keep the group from old input / the URL after a redirect.
            const preselected = @json($selectedGroup);
            const radio = preselected && form.querySelector(`input[name="course_group_id"][value="${preselected}"]`);
            if (radio) {
                radio.checked = true;
            }
            refresh();
        })();
    </script>
</body>
</html>
