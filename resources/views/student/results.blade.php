<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('student.partials.nav')

    <h1>My Results</h1>

    <section class="group-card">
        <h3><i class="fa-solid fa-square-poll-vertical"></i> Course Results</h3>
        <p class="muted">
            Midterm out of {{ $midtermMax }}, final exam out of {{ $finalMax }}, total out of {{ $midtermMax + $finalMax }}.
        </p>

        @if($results->isEmpty())
            <div class="empty-state">
                <p>You have not registered any course yet.</p>
            </div>
        @else
            <table class="results-table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Midterm</th>
                        <th>Final</th>
                        <th>Total</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($results as $result)
                        <tr>
                            <td><strong>{{ $result['course']->code }}</strong> {{ $result['course']->name }}</td>
                            <td>{{ $result['midterm'] !== null ? (float) $result['midterm'] : '—' }}</td>
                            <td>{{ $result['finalExam'] !== null ? (float) $result['finalExam'] : '—' }}</td>
                            <td>{{ $result['total'] !== null ? (float) $result['total'] : '—' }}</td>
                            <td>
                                @if($result['grade'])
                                    <span class="grade {{ $result['grade']->cssClass() }}">{{ $result['grade']->value }}</span>
                                @else
                                    <span class="muted">Pending</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</body>
</html>
