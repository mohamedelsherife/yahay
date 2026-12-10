<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $course->name }} Groups</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('admin.partials.nav')

    <h1>{{ $course->name }} <small class="muted">({{ $course->code }})</small></h1>

    <a href="{{ route('admin.courses.index') }}" class="btn btn-secondary btn-add">
        <i class="fa-solid fa-arrow-left"></i> All Courses
    </a>

    @if(session('error'))
        <div class="alert-error" role="alert">{{ session('error') }}</div>
    @endif

    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    <section class="group-card">
        <h3>Groups ({{ $course->groups->count() }})</h3>

        @if($course->groups->isEmpty())
            <p class="muted">This course has no groups yet. Add the first one below.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Group</th>
                        <th>Instructor</th>
                        <th>Capacity</th>
                        <th>Lecture Times</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($course->groups as $group)
                        <tr>
                            <td><strong>{{ $group->name }}</strong></td>
                            <td>{{ $group->instructor ?? '—' }}</td>
                            <td>{{ $group->capacity ?? '—' }}</td>
                            <td>
                                @forelse($group->lectures as $lecture)
                                    <span class="time-chip">
                                        {{ $lecture->day_label }}
                                        {{ substr($lecture->start_time, 0, 5) }}–{{ substr($lecture->end_time, 0, 5) }}
                                        @if($lecture->room)<span class="muted">· {{ $lecture->room }}</span>@endif
                                    </span>
                                @empty
                                    <span class="muted">No times yet</span>
                                @endforelse
                            </td>
                            <td class="nowrap">
                                <a href="{{ route('admin.courses.groups.edit', [$course, $group]) }}" class="btn btn-edit" title="Edit">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </a>
                                <form action="{{ route('admin.courses.groups.destroy', [$course, $group]) }}" method="POST"
                                      onsubmit="return confirm('Delete ' + @js($group->name) + ' and all of its lecture times?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="group-card" id="add-group">
        <h3>Add Group</h3>
        @include('admin.courses.partials.group-form', [
            'action' => route('admin.courses.groups.store', $course),
            'group' => null,
            'submitLabel' => 'Save Group',
        ])
    </section>
</body>
</html>
