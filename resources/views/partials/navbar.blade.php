@php
    // One navbar for the whole app. Students land on their lost reports;
    // security/admin/coordinator land on the notice board.
    $role = auth()->user()->role;
    $hasNoticeBoard = Route::has('notices.index');
    $noticeBoardUrl = $hasNoticeBoard ? route('notices.index') : route('lost-reports.index');
    $homeUrl = $role === 'student' ? route('lost-reports.index') : $noticeBoardUrl;
@endphp

<header>
    <nav class="navbar">
        <div class="nav-logo">
            <a href="{{ $homeUrl }}">Found🔎t</a>
        </div>

        <div class="nav-links">
            @if ($hasNoticeBoard)
                <a href="{{ route('notices.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-bullhorn"></i> Notice Board
                </a>
            @endif
            @if (Route::has('transfer-manifests.index'))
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
                    <i class="fas fa-box-open"></i> Found Items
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
                <a href="{{ route('lost-reports.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-list-ul"></i> My Lost Reports
                </a>
                <a href="{{ route('lost-reports.create') }}" class="nav-btn post-lost">
                    <i class="fas fa-plus-circle"></i> Report Lost Item
                </a>
            @endif
        </div>

        <div class="nav-user">
            <div id="user-info" style="font-size:0.9rem; color:#555; display:flex; flex-direction:column; align-items:flex-end;">
                <span class="email">{{ auth()->user()->name }}</span>
                <span class="role">{{ ucfirst(auth()->user()->role) }} &bull; {{ auth()->user()->student_id ?? auth()->user()->email }}</span>
            </div>

            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="nav-icon" title="Logout" style="background:none; border:none; cursor:pointer;">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
        </div>
    </nav>
</header>
