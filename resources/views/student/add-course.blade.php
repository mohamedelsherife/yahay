<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('student.partials.nav')

    @php
        // Re-select what the student picked after a refused submit, or ?course= from a link.
        $oldGroupId = (string) old('course_group_id');
        $selectedCourseId = (string) request('course');
        foreach ($available as $entry) {
            if ($oldGroupId !== '' && $entry['course']->groups->contains('id', (int) $oldGroupId)) {
                $selectedCourseId = (string) $entry['course']->id;
            }
        }
    @endphp

    <div class="enrollment-form-container">
        <a class="back-link" href="{{ route('student.courses') }}">&larr; Back to My Courses</a>

        <div class="page-header">
            <div>
                <h1>Add Course</h1>
                <p class="subtitle">Choose the course, then choose one of its groups.</p>
            </div>
        </div>

        @if(session('error'))
            <div class="alert-error alert-list" role="alert">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> The course was not added.</strong>
                <div>{{ session('error') }}</div>
            </div>
        @endif
        @if($errors->any())
            <div class="alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        @if($available->isEmpty())
            <section class="panel empty-state">
                <p>You are already registered in every available course.</p>
                <a class="btn btn-secondary" href="{{ route('student.courses') }}">Back to My Courses</a>
            </section>
        @else
            <section class="panel form-panel">
                <form method="POST" action="{{ route('student.courses.register') }}" id="add-course-form">
                    @csrf

                    {{-- Step 1: course --}}
                    <div class="step">
                        <h3 class="step__title"><span class="step__num">1</span> Course</h3>
                        <select id="course" aria-label="Course" required>
                            <option value="">Select a course…</option>
                            @foreach($available as $entry)
                                @php($course = $entry['course'])
                                <option value="{{ $course->id }}" @selected($selectedCourseId === (string) $course->id)>
                                    {{ $course->code }} — {{ $course->name }}
                                    (Semester {{ $course->course_semester }} · {{ $course->credit_hours }} cr)
                                    @if($course->groups->isEmpty())
                                        — no groups yet
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Step 2: group --}}
                    <div class="step">
                        <h3 class="step__title"><span class="step__num">2</span> Group</h3>
                        <p class="field-hint" data-group-hint>Choose a course first.</p>

                        @foreach($available as $entry)
                            <div class="group-options" data-course="{{ $entry['course']->id }}" hidden>
                                @if($entry['course']->groups->isEmpty())
                                    <div class="alert-error">This course has no groups yet, so it cannot be added now.</div>
                                @endif

                                @foreach($entry['groups'] as $option)
                                    @include('student.partials.group-option', [
                                        'option' => $option,
                                        'summary' => $entry['course']->code.' '.$entry['course']->name.' – '.$option['group']->name,
                                        'checked' => $oldGroupId === (string) $option['group']->id,
                                    ])
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <div class="enroll-summary" data-summary>Select a course and a group.</div>

                    <div class="conflict-box" data-conflict role="alert" hidden>
                        <strong><i class="fa-solid fa-triangle-exclamation"></i> This course can't be added</strong>
                        <p data-conflict-text></p>
                        <p class="muted">Choose another group, or drop the course it conflicts with from My Courses.</p>
                    </div>

                    <div class="form-actions">
                        <button class="btn" type="submit" data-submit disabled>
                            <i class="fa-solid fa-plus"></i> Add Course
                        </button>
                        <a class="btn btn-secondary" href="{{ route('student.courses') }}">Cancel</a>
                    </div>
                </form>
            </section>
        @endif
    </div>

    @if($available->isNotEmpty())
        <script>
            (() => {
                const form = document.getElementById('add-course-form');
                const courseSelect = form.querySelector('#course');
                const hint = form.querySelector('[data-group-hint]');
                const summary = form.querySelector('[data-summary]');
                const submit = form.querySelector('[data-submit]');
                const conflictBox = form.querySelector('[data-conflict]');
                const conflictText = form.querySelector('[data-conflict-text]');

                function clearConflict() {
                    conflictBox.hidden = true;
                    form.querySelectorAll('.group-option.is-conflict').forEach((label) => label.classList.remove('is-conflict'));
                }

                // The conflict is shown when the student clicks "Add Course", and the form is not sent.
                form.addEventListener('submit', (event) => {
                    const chosen = form.querySelector('input[name="course_group_id"]:checked');
                    if (chosen && chosen.dataset.blocked) {
                        event.preventDefault();
                        clearConflict();
                        conflictText.textContent = chosen.dataset.blocked;
                        chosen.closest('.group-option').classList.add('is-conflict');
                        conflictBox.hidden = false;
                        conflictBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });

                function showGroups() {
                    form.querySelectorAll('[data-course]').forEach((box) => {
                        const visible = box.dataset.course === courseSelect.value;
                        box.hidden = !visible;
                        if (!visible) {
                            box.querySelectorAll('input').forEach((radio) => { radio.checked = false; });
                        }
                    });
                    hint.hidden = Boolean(courseSelect.value);
                }

                function refresh() {
                    const chosen = form.querySelector('input[name="course_group_id"]:checked');
                    submit.disabled = !chosen;

                    if (!courseSelect.value) {
                        summary.textContent = 'Select a course and a group.';
                    } else if (!chosen) {
                        summary.textContent = 'Now choose a group.';
                    } else {
                        summary.textContent = `You are adding ${chosen.dataset.summary}.`;
                    }
                }

                courseSelect.addEventListener('change', () => { clearConflict(); showGroups(); refresh(); });
                form.addEventListener('change', (event) => {
                    if (event.target.name === 'course_group_id') {
                        clearConflict();
                        refresh();
                    }
                });

                showGroups();
                refresh();
            })();
        </script>
    @endif
</body>
</html>
