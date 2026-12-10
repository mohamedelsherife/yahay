<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Group – {{ $course->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('student.partials.nav')

    <div class="enrollment-form-container">
        <a class="back-link" href="{{ route('student.courses') }}">&larr; Back to My Courses</a>

        <div class="page-header">
            <div>
                <p class="eyebrow">{{ $course->code }}</p>
                <h1>Change Group</h1>
                <p class="subtitle">{{ $course->name }}</p>
            </div>
        </div>

        @if(session('error'))
            <div class="alert-error alert-list" role="alert">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> Your group was not changed.</strong>
                <div>{{ session('error') }}</div>
            </div>
        @endif
        @if($errors->any())
            <div class="alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="panel form-panel">
            <div class="step">
                <h3 class="step__title"><i class="fa-solid fa-location-dot"></i> Your current group</h3>
                @if($currentGroup)
                    <div class="current-group">
                        <strong>{{ $currentGroup->name }}</strong>
                        @if($currentGroup->instructor)<span class="muted">· {{ $currentGroup->instructor }}</span>@endif
                        <div>
                            @forelse($currentLectures as $lecture)
                                <span class="time-chip">{{ $lecture->label }}@if($lecture->room) · {{ $lecture->room }}@endif</span>
                            @empty
                                <span class="muted">No lecture times set</span>
                            @endforelse
                        </div>
                    </div>
                @else
                    <p class="muted">You are registered in this course but not in a group yet. Choose one below.</p>
                @endif
            </div>

            @if($options->isEmpty())
                <div class="empty-state">
                    <p>{{ $course->name }} has no other group to move to.</p>
                    <a class="btn btn-secondary" href="{{ route('student.courses') }}">Back to My Courses</a>
                </div>
            @else
                <form method="POST" action="{{ route('student.courses.change.submit', $course) }}" id="change-group-form">
                    @csrf
                    @method('PUT')

                    <div class="step">
                        <h3 class="step__title"><i class="fa-solid fa-right-left"></i> Move to</h3>
                        <div class="group-options">
                            @foreach($options as $option)
                                @include('student.partials.group-option', [
                                    'option' => $option,
                                    'summary' => $option['group']->name,
                                    'checked' => (string) old('course_group_id') === (string) $option['group']->id,
                                ])
                            @endforeach
                        </div>
                    </div>

                    <div class="enroll-summary" data-summary>Choose the group you want to move to.</div>

                    <div class="conflict-box" data-conflict role="alert" hidden>
                        <strong><i class="fa-solid fa-triangle-exclamation"></i> You can't move to this group</strong>
                        <p data-conflict-text></p>
                        <p class="muted">Choose another group, or drop the course it conflicts with from My Courses. You are still in your current group.</p>
                    </div>

                    <div class="form-actions">
                        <button class="btn" type="submit" data-submit disabled>
                            <i class="fa-solid fa-right-left"></i> Change Group
                        </button>
                        <a class="btn btn-secondary" href="{{ route('student.courses') }}">Cancel</a>
                    </div>
                </form>
            @endif
        </section>
    </div>

    @if($options->isNotEmpty())
        <script>
            (() => {
                const form = document.getElementById('change-group-form');
                const summary = form.querySelector('[data-summary]');
                const submit = form.querySelector('[data-submit]');
                const conflictBox = form.querySelector('[data-conflict]');
                const conflictText = form.querySelector('[data-conflict-text]');
                const current = @json($currentGroup?->name);

                function clearConflict() {
                    conflictBox.hidden = true;
                    form.querySelectorAll('.group-option.is-conflict').forEach((label) => label.classList.remove('is-conflict'));
                }

                function refresh() {
                    const chosen = form.querySelector('input[name="course_group_id"]:checked');
                    submit.disabled = !chosen;
                    summary.textContent = chosen
                        ? (current ? `You are moving from ${current} to ${chosen.dataset.summary}.` : `You are joining ${chosen.dataset.summary}.`)
                        : 'Choose the group you want to move to.';
                }

                // The conflict is shown when the student clicks "Change Group", and the form is not sent.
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

                form.addEventListener('change', (event) => {
                    if (event.target.name === 'course_group_id') {
                        clearConflict();
                        refresh();
                    }
                });

                refresh();
            })();
        </script>
    @endif
</body>
</html>
