@php
    $studentLinks = [
        ['route' => 'student.courses', 'icon' => 'fa-list-check', 'label' => 'My Courses'],
        ['route' => 'student.courses.add', 'icon' => 'fa-plus', 'label' => 'Add Course'],
        ['route' => 'student.results', 'icon' => 'fa-square-poll-vertical', 'label' => 'My Results'],
    ];
@endphp

<nav class="admin-nav">
    <a href="{{ route('student.courses') }}" class="admin-nav__brand"><i class="fa-solid fa-user-graduate"></i> Student Portal</a>

    <input type="checkbox" id="student-nav-toggle" class="admin-nav__toggle">
    <label for="student-nav-toggle" class="admin-nav__burger" aria-label="Menu"><i class="fa-solid fa-bars"></i></label>

    <div class="admin-nav__menu">
        <ul class="admin-nav__links">
            @foreach($studentLinks as $link)
                <li>
                    <a href="{{ route($link['route']) }}"
                       @class(['is-active' => request()->routeIs($link['route'])])
                       @if(request()->routeIs($link['route'])) aria-current="page" @endif>
                        <i class="fa-solid {{ $link['icon'] }}"></i> {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="admin-nav__user">
            <span><i class="fa-solid fa-circle-user"></i> {{ session('student_name') }}</span>
            <form action="{{ route('student.logout') }}" method="POST">
                @csrf
                <button type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
        </div>
    </div>
</nav>
