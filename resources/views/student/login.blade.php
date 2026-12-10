<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <div class="auth-card__icon"><i class="fa-solid fa-user-graduate"></i></div>
        <h1>Student Login</h1>
        <p class="muted auth-card__subtitle">Log in to register your courses.</p>

        @if(session('success'))
            <div class="alert-success" role="status">{{ session('success') }}</div>
        @endif

        <form action="{{ route('student.login.submit') }}" method="POST">
            @csrf

            @if($errors->any())
                <div class="alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>

            <button type="submit"><i class="fa-solid fa-right-to-bracket"></i> Log in</button>
        </form>
    </div>
</body>
</html>
