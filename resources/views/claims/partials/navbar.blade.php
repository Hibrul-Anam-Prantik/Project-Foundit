<header>
    <nav class="navbar">
        <div class="nav-logo">
            <a href="{{ route('claims.index') }}">Found🔎t</a>
        </div>

        <div class="nav-links">
            @if (\Illuminate\Support\Facades\Route::has('lost-reports.index') && auth()->user()->role === 'student')
                <a href="{{ route('lost-reports.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-search"></i> Lost Reports
                </a>
            @endif

            @if (\Illuminate\Support\Facades\Route::has('found-items.index'))
                <a href="{{ route('found-items.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-box-open"></i> Found Items
                </a>
            @endif

            <a href="{{ route('claims.index') }}" class="nav-btn" style="color: var(--primary-color);">
                <i class="fas fa-clipboard-check"></i>
                {{ auth()->user()->role === 'security' ? 'Claim Review Queue' : 'My Claims' }}
            </a>

            @if (\Illuminate\Support\Facades\Route::has('bounties.index') && auth()->user()->role === 'student')
                <a href="{{ route('bounties.index') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-award"></i> Bounty Board
                </a>
            @endif

            @if (\Illuminate\Support\Facades\Route::has('profile.show') && auth()->user()->role === 'student')
                <a href="{{ route('profile.show') }}" class="nav-btn" style="color: var(--primary-color);">
                    <i class="fas fa-user"></i> Profile
                </a>
            @endif

            @if (auth()->user()->role === 'student')
                <a href="{{ route('claims.create') }}" class="nav-btn post-found">
                    <i class="fas fa-hand-paper"></i> Submit Claim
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
