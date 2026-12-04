@extends('layouts.app')

@section('title', 'Campus Notice Board - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/notices.css') }}">
@endpush

@section('content')
<div class="nt-shell">
    @include('partials.navbar')

    <main class="nt-main">
        <div class="nt-header-row">
            <div class="nt-title-block">
                <h1>Campus Notice Board</h1>
                <p>Urgent updates and announcements from campus security.</p>
            </div>

            {{-- Only security staff and admins may publish notices. --}}
            @if (auth()->user()->hasRole('security', 'admin'))
                <a href="{{ route('notices.create') }}" class="nt-btn nt-btn-accent">
                    <i class="fas fa-plus"></i> Post Notice
                </a>
            @endif
        </div>

        @if (session('status_message'))
            <div class="nt-alert nt-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        <!-- Summary Cards -->
        <section class="nt-stats-grid" aria-label="Notice summary">
            <div class="nt-stat-card">
                <div class="nt-stat-label">Total Notices</div>
                <div class="nt-stat-value">{{ $counts['total'] }}</div>
            </div>
            <div class="nt-stat-card pinned">
                <div class="nt-stat-label">Pinned</div>
                <div class="nt-stat-value">{{ $counts['pinned'] }}</div>
            </div>
            <div class="nt-stat-card recent">
                <div class="nt-stat-label">Last 7 Days</div>
                <div class="nt-stat-value">{{ $counts['recent'] }}</div>
            </div>
        </section>

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('notices.index') }}" class="nt-filter-bar">
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search notices by title or text..."
            >

            <select name="filter">
                <option value="">All Notices</option>
                <option value="pinned" @selected(($filters['filter'] ?? '') === 'pinned')>Pinned Only</option>
            </select>

            <button type="submit" class="nt-btn nt-btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>

            @if (!empty($filters['search']) || (($filters['filter'] ?? '') === 'pinned'))
                <a href="{{ route('notices.index') }}" class="nt-btn nt-btn-outline">Reset</a>
            @endif
        </form>

        <!-- Notice Grid -->
        @if ($notices->isEmpty())
            <div class="nt-empty">
                <i class="fas fa-bullhorn"></i>
                <h3>No notices found</h3>
                <p>
                    @if (!empty($filters['search']) || (($filters['filter'] ?? '') === 'pinned'))
                        Try clearing the filter or searching for different keywords.
                    @else
                        There are no announcements on the board right now.
                    @endif
                </p>

                @if (auth()->user()->hasRole('security', 'admin'))
                    <a href="{{ route('notices.create') }}" class="nt-btn nt-btn-primary">
                        <i class="fas fa-plus"></i> Post the First Notice
                    </a>
                @endif
            </div>
        @else
            <section class="nt-grid">
                @foreach ($notices as $notice)
                    <article class="nt-card {{ $notice->is_pinned ? 'is-pinned' : '' }}">
                        <div class="nt-card-top">
                            <span class="nt-card-icon">
                                <i class="fas fa-bullhorn"></i>
                            </span>

                            @if ($notice->is_pinned)
                                <span class="nt-pin-badge">
                                    <i class="fas fa-thumbtack"></i> Pinned
                                </span>
                            @endif
                        </div>

                        <div class="nt-card-body">
                            <h2 class="nt-card-title">{{ $notice->title }}</h2>

                            {{-- nl2br keeps the line breaks the author typed; e() escapes the text first. --}}
                            <p class="nt-card-desc">{!! nl2br(e($notice->body)) !!}</p>

                            <div class="nt-card-meta">
                                <div>
                                    <i class="fas fa-user-shield"></i>
                                    {{ $notice->postedBy?->name ?? 'Campus Security' }}
                                </div>
                                <div>
                                    <i class="fas fa-clock"></i>
                                    {{ $notice->posted_at?->format('M d, Y h:i A') }}
                                </div>
                            </div>

                            @if (auth()->user()->hasRole('security', 'admin'))
                                <div class="nt-card-actions">
                                    <a href="{{ route('notices.edit', $notice) }}" class="nt-btn nt-btn-outline nt-btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>

                                    <form method="POST" action="{{ route('notices.pin', $notice) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="nt-btn nt-btn-outline nt-btn-sm">
                                            <i class="fas fa-thumbtack"></i>
                                            {{ $notice->is_pinned ? 'Unpin' : 'Pin' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('notices.destroy', $notice) }}"
                                        onsubmit="return confirm('Delete this notice? This cannot be undone.');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="nt-btn nt-btn-danger nt-btn-sm">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>

            <div class="nt-pagination">
                {{ $notices->links() }}
            </div>
        @endif
    </main>
</div>
@endsection
