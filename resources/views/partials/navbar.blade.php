@php
    // One navbar for the whole app. Students land on their lost reports;
    // security/admin/coordinator land on the notice board.
    $role = auth()->user()->role;
    $hasNoticeBoard = Route::has('notices.index');

    // R13 is demoed on its own, so its pages must not link to other modules.
    $onLocations = request()->routeIs('locations.*');

    $showNoticeBoard = $hasNoticeBoard && ! $onLocations;
    $noticeBoardUrl = $hasNoticeBoard ? route('notices.index') : route('lost-reports.index');
    $homeUrl = $onLocations
        ? route('locations.index')
        : ($role === 'student' ? route('lost-reports.index') : $noticeBoardUrl);
@endphp

<header>
    <nav class="navbar">
        <div class="nav-logo">
            <a href="{{ $homeUrl }}">Found🔎t</a>
        </div>

        <div class="nav-links">
            @if ($showNoticeBoard)
                <a href="{{ route('notices.index') }}" class="nav-btn">
                    <i class="fas fa-bullhorn"></i> Notice Board
                </a>
            @endif

            @if ($role === 'student')
                <a href="{{ route('lost-reports.index') }}" class="nav-btn">
                    <i class="fas fa-list-ul"></i> My Lost Reports
                </a>
                <a href="{{ route('lost-reports.create') }}" class="nav-btn post-lost">
                    <i class="fas fa-plus-circle"></i> Report Lost Item
                </a>
            @endif
        </div>

        <div class="nav-user">
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="nav-icon" title="Logout" style="background:none; border:none; cursor:pointer;">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
        </div>
    </nav>
</header>
