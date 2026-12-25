@php
    $role = auth()->user()->role;
    $hasNoticeBoard = Route::has('notices.index');

    // R20 is demoed on its own, so its pages must not link to other modules.
    // The logo still works and points back to the shift roster.
    $onShifts = request()->routeIs('shifts.*');
    $showNoticeBoard = $hasNoticeBoard && ! $onShifts;

    $homeUrl = $onShifts
        ? route('shifts.index')
        : match ($role) {
            'student' => route('lost-reports.index'),
            'security' => route('found-items.index'),
            default => route('notices.index'),
        };
@endphp

<header>
    <nav class="navbar">
        <div class="nav-logo">
            <a href="{{ $homeUrl }}">Found🔎t</a>
        </div>

        <div class="nav-links">
            @if (in_array($role, ['student', 'security'], true))
                <a href="{{ route('found-items.index') }}" class="nav-btn">Found Items</a>
                <a href="{{ route('claims.index') }}" class="nav-btn">{{ $role === 'security' ? 'Claim Reviews' : 'My Claims' }}</a>
            @endif
            @if ($role === 'student')
                <a href="{{ route('bounties.index') }}" class="nav-btn">Bounty Board</a>
                <a href="{{ route('profile.show') }}" class="nav-btn">Profile</a>
            @endif
            @if ($role === 'admin')
                <a href="{{ route('locations.index') }}" class="nav-btn">Locations</a>
            @endif
            @if (in_array($role, ['security', 'admin'], true))
                <a href="{{ route('bins.index') }}" class="nav-btn">Storage Bins</a>
            @endif
            @if ($showNoticeBoard)
                <a href="{{ route('notices.index') }}" class="nav-btn">
                    <i class="fas fa-bullhorn"></i> Notice Board
                </a>
            @endif
            @if ($role !== 'student')
                <a href="{{ route('transfer-manifests.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-truck-moving"></i> Transfer Manifests
                </a>
            @endif
            @if (in_array($role, ['coordinator', 'admin'], true) && Route::has('sweeps.index'))
                <a href="{{ route('sweeps.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-clipboard-check"></i> Room Sweeps
                </a>
            @endif
            @if (Route::has('found-posts.index'))
                <a href="{{ route('found-posts.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-box-open"></i> Found Posts
                </a>
            @endif
            @if (in_array($role, ['coordinator', 'admin'], true) && Route::has('department-assets.index'))
                <a href="{{ route('department-assets.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-building"></i> Department Property
                </a>
            @endif
            @if ($role === 'admin' && Route::has('audit-logs.index'))
                <a href="{{ route('audit-logs.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-clipboard-list"></i> System Activity
                </a>
            @endif
            @if ($role === 'admin' && Route::has('categories.index'))
                <a href="{{ route('categories.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-tags"></i> Categories
                </a>
            @endif
            @if ($role === 'admin' && Route::has('bans.index'))
                <a href="{{ route('bans.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-user-slash"></i> User Bans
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
                    <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                    <span style="font-size:1rem; white-space:nowrap">Log out</span>
                </button>
            </form>
        </div>
    </nav>
</header>
