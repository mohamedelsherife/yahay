<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->name }} Results</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('admin.partials.nav')

    <h1>{{ $course->name }} <small class="muted">({{ $course->code }})</small></h1>

    <a href="{{ route('admin.results.index') }}" class="btn btn-secondary btn-add">
        <i class="fa-solid fa-arrow-left"></i> All Courses
    </a>

    @if(session('success'))
        <div class="alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert-error" role="alert">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="group-card">
        <h3>Student Marks</h3>
        <p class="muted">
            Midterm out of {{ $midtermMax }}, final exam out of {{ $finalMax }}, total out of {{ $midtermMax + $finalMax }}.
            Grades: A 90+, B 80+, C 70+, D 60+, F below 60.
        </p>

        @if($students->isEmpty())
            <p class="muted">No students are enrolled in this course yet.</p>
        @else
            <form action="{{ route('admin.results.update', $course) }}" method="POST">
                @csrf
                @method('PUT')

                <table class="results-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Midterm (/{{ $midtermMax }})</th>
                            <th>Final (/{{ $finalMax }})</th>
                            <th>Total</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $midterm = old("results.{$student->id}.midterm", $student->pivot->midterm);
                                $finalExam = old("results.{$student->id}.final_exam", $student->pivot->final_exam);
                                $savedTotal = \App\Grade::total($student->pivot->midterm, $student->pivot->final_exam);
                                $savedGrade = \App\Grade::fromMarks($student->pivot->midterm, $student->pivot->final_exam);
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $student->name }}</strong>
                                    <div class="muted">{{ $student->email }}</div>
                                </td>
                                <td>
                                    <input type="number" name="results[{{ $student->id }}][midterm]"
                                           value="{{ $midterm !== null ? (float) $midterm : '' }}"
                                           min="0" max="{{ $midtermMax }}" step="0.25"
                                           aria-label="Midterm mark of {{ $student->name }}"
                                           @class(['is-invalid' => $errors->has("results.{$student->id}.midterm")])>
                                </td>
                                <td>
                                    <input type="number" name="results[{{ $student->id }}][final_exam]"
                                           value="{{ $finalExam !== null ? (float) $finalExam : '' }}"
                                           min="0" max="{{ $finalMax }}" step="0.25"
                                           aria-label="Final exam mark of {{ $student->name }}"
                                           @class(['is-invalid' => $errors->has("results.{$student->id}.final_exam")])>
                                </td>
                                <td>{{ $savedTotal !== null ? (float) $savedTotal : '—' }}</td>
                                <td>
                                    @if($savedGrade)
                                        <span class="grade {{ $savedGrade->cssClass() }}">{{ $savedGrade->value }}</span>
                                    @else
                                        <span class="muted">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Results</button>
            </form>
        @endif
    </section>
</body>
</html>
