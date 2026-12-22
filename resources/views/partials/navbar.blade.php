@php
    // One navbar for the whole app. Students land on their lost reports;
    // security/admin/coordinator land on the notice board.
    $role = auth()->user()->role;
    $hasNoticeBoard = Route::has('notices.index');

    // R13, R11, and R20 are demoed on their own, so their pages must not link
    // to other modules. The logo still works and points back to that module.
    $onLocations = request()->routeIs('locations.*');
    $onBins = request()->routeIs('bins.*');
    $onShifts = request()->routeIs('shifts.*');

    $showNoticeBoard = $hasNoticeBoard && ! $onLocations && ! $onBins && ! $onShifts;
    $noticeBoardUrl = $hasNoticeBoard ? route('notices.index') : route('lost-reports.index');

    if ($onLocations) {
        $homeUrl = route('locations.index');
    } elseif ($onBins) {
        $homeUrl = route('bins.index');
    } elseif ($onShifts) {
        $homeUrl = route('shifts.index');
    } else {
        $homeUrl = $role === 'student' ? route('lost-reports.index') : $noticeBoardUrl;
    }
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
