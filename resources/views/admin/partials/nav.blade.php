@php
    $adminLinks = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'fa-gauge', 'label' => 'Dashboard'],
        ['route' => 'admin.courses.index', 'active' => 'admin.courses.*', 'icon' => 'fa-users-gear', 'label' => 'Groups & Schedules'],
        ['route' => 'courses.index', 'active' => 'courses.*', 'icon' => 'fa-book', 'label' => 'Courses'],
        ['route' => 'students.index', 'active' => 'students.*', 'icon' => 'fa-user-graduate', 'label' => 'Students'],
        ['route' => 'enrollments.index', 'active' => 'enrollments.*', 'icon' => 'fa-clipboard-list', 'label' => 'Enrollments'],
        ['route' => 'admin.results.index', 'active' => 'admin.results.*', 'icon' => 'fa-square-poll-vertical', 'label' => 'Results'],
    ];
@endphp

<nav class="admin-nav">
    <a href="{{ route('admin.dashboard') }}" class="admin-nav__brand">
        <i class="fa-solid fa-shield-halved"></i> Admin Panel
    </a>

    <input type="checkbox" id="admin-nav-toggle" class="admin-nav__toggle">
    <label for="admin-nav-toggle" class="admin-nav__burger" aria-label="Menu">
        <i class="fa-solid fa-bars"></i>
    </label>

    <div class="admin-nav__menu">
        <ul class="admin-nav__links">
            @foreach($adminLinks as $link)
                <li>
                    <a href="{{ route($link['route']) }}"
                       @class(['is-active' => request()->routeIs($link['active'])])
                       @if(request()->routeIs($link['active'])) aria-current="page" @endif>
                        <i class="fa-solid {{ $link['icon'] }}"></i> {{ $link['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="admin-nav__user">
            <span><i class="fa-solid fa-circle-user"></i> {{ session('admin_name', 'Admin') }}</span>
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
        </div>
    </div>
</nav>
