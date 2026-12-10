<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('student.partials.nav')

    <h1>My Courses</h1>

    @if(session('success'))
        <div class="alert-success" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert-error" role="alert"><i class="fa-solid fa-triangle-exclamation"></i> {{ session('error') }}</div>
    @endif

    <section class="group-card">
        <div class="section-head">
            <div>
                <h3><i class="fa-solid fa-list-check"></i> Registered Courses</h3>
                <span class="muted">{{ $registered->count() }} {{ Str::plural('course', $registered->count()) }} · {{ $totalCredits }} credit hours</span>
            </div>
            @if($availableCount > 0)
                <a href="{{ route('student.courses.add') }}" class="btn btn-add-course"><i class="fa-solid fa-plus"></i> Add Course</a>
            @endif
        </div>

        @if($registered->isEmpty())
            <div class="empty-state">
                <p>You have not registered any course yet.</p>
                <a href="{{ route('student.courses.add') }}" class="btn"><i class="fa-solid fa-plus"></i> Add your first course</a>
            </div>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Group</th>
                        <th>Lecture Times</th>
                        <th>Credits</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registered as $entry)
                        <tr>
                            <td><strong>{{ $entry['course']->code }}</strong> {{ $entry['course']->name }}</td>
                            <td>{{ $entry['group']?->name ?? '—' }}</td>
                            <td>
                                @forelse($entry['lectures'] as $lecture)
                                    <span class="time-chip">{{ $lecture->label }}@if($lecture->room) · {{ $lecture->room }}@endif</span>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td>{{ $entry['course']->credit_hours }}</td>
                            <td class="nowrap">
                                <a href="{{ route('student.courses.change', $entry['course']) }}" class="btn btn-edit" title="Change group">
                                    <i class="fa-solid fa-right-left"></i> {{ $entry['group'] ? 'Change Group' : 'Choose Group' }}
                                </a>
                                <form action="{{ route('student.courses.drop', $entry['course']) }}" method="POST"
                                      onsubmit="return confirm('Drop ' + @js($entry['course']->name) + '?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Drop course"><i class="fa-solid fa-xmark"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if($week)
        <section class="group-card">
            <h3><i class="fa-solid fa-calendar-week"></i> My Week</h3>
            <div class="week">
                @foreach($week as $day => $lectures)
                    <div class="week__day">
                        <div class="week__name">{{ \App\Models\GroupLecture::DAYS[$day] }}</div>
                        @foreach($lectures as $lecture)
                            <div class="week__slot">
                                <span class="week__time">{{ $lecture['start'] }}–{{ $lecture['end'] }}</span>
                                <span>{{ $lecture['course'] }}</span>
                                <span class="muted">{{ $lecture['group'] }}@if($lecture['room']) · {{ $lecture['room'] }}@endif</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</body>
</html>
