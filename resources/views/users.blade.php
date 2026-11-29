<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <title>Users (API)</title>
</head>
<body>
    <h1>Users List (API)</h1>

    @isset($error)
        <p style="color: red;">{{ $error }}</p>
    @endisset

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $user)
                <tr>
                    <td>{{ $user['id'] }}</td>
                    <td>{{ $user['name'] }}</td>
                    <td>{{ $user['username'] }}</td>
                    <td>{{ $user['email'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No users found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
