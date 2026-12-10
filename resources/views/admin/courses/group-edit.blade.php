<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit {{ $group->name }} – {{ $course->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('admin.partials.nav')

    <h1>Edit {{ $group->name }} <small class="muted">– {{ $course->name }} ({{ $course->code }})</small></h1>

    <a href="{{ route('admin.courses.show', $course) }}" class="btn btn-secondary btn-add">
        <i class="fa-solid fa-arrow-left"></i> Back to {{ $course->name }} groups
    </a>

    @if(session('error'))
        <div class="alert-error" role="alert">{{ session('error') }}</div>
    @endif

    <section class="group-card">
        @include('admin.courses.partials.group-form', [
            'action' => route('admin.courses.groups.update', [$course, $group]),
            'submitLabel' => 'Save Changes',
        ])
    </section>
</body>
</html>
