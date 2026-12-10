<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <title>Dashboard</title>
</head>
<body>
    @include('admin.partials.nav')

    <h1>Welcome, {{ session('admin_name') }}</h1>

    <div class="group-card">
        <h3>Admin Information</h3>
        <p>Admin ID: {{ session('admin_id') }}</p>
        <p>Email: {{ session('admin_email') }}</p>
    </div>
</body>
</html>
