<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('admin.partials.nav')

    <h1>Results</h1>

    <form action="{{ route('admin.results.index') }}" method="GET">
        <input type="text" name="search" placeholder="Search by course name or code..." value="{{ request('search') }}">
        <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        <a href="{{ route('admin.results.index') }}">Reset</a>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Name</th>
                    <th>Students</th>
                    <th>Graded</th>
                    <th>Manage</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courses as $course)
                    <tr>
                        <td>{{ $course->code }}</td>
                        <td>{{ $course->name }}</td>
                        <td>{{ $course->students_count }}</td>
                        <td>{{ $course->graded_count }} / {{ $course->students_count }}</td>
                        <td>
                            <a href="{{ route('admin.results.edit', $course) }}" class="btn">
                                <i class="fa-solid fa-pen-to-square"></i> Enter Marks
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No courses found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
