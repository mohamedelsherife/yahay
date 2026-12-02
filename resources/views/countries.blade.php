<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <title>Countries (API)</title>
</head>
<body>
    <h1>Countries List (REST Countries API)</h1>

    <form method="GET" action="{{ route('countries.index') }}">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search by country name">
        <button type="submit">Search</button>
        @if($search !== '')
            <a href="{{ route('countries.index') }}">Clear</a>
        @endif
    </form>

    @isset($error)
        <p style="color: red;">{{ $error }}</p>
    @endisset

    @if($demo)
        <p style="color: orange;">{{ $demo }}</p>
    @endif

    <p>Total: {{ count($countries) }}</p>

    <table>
        <thead>
            <tr>
                <th>Flag</th>
                <th>Code</th>
                <th>Name</th>
                <th>Official Name</th>
                <th>Capital</th>
                <th>Region</th>
                <th>Population</th>
            </tr>
        </thead>
        <tbody>
            @forelse($countries as $country)
                <tr>
                    <td>
                        @if(!empty($country['flag']['url_png']))
                            <img src="{{ $country['flag']['url_png'] }}"
                                 alt="{{ $country['names']['common'] ?? '' }}" width="40">
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ ($country['codes']['alpha_2'] ?? '') ?: '-' }}</td>
                    <td>{{ $country['names']['common'] ?? '-' }}</td>
                    <td>{{ $country['names']['official'] ?? '-' }}</td>
                    <td>{{ collect($country['capitals'] ?? [])->pluck('name')->implode(', ') ?: '-' }}</td>
                    <td>{{ $country['region'] ?? '-' }}</td>
                    <td>{{ isset($country['population']) ? number_format($country['population']) : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No countries found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
