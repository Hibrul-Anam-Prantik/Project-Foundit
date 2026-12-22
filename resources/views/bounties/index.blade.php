@extends('layouts.app')

@section('title', 'Campus Bounty Board - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bounties.css') }}">
@endpush

@section('content')
<div class="bp-shell">
    @include('bounties.partials.navbar')

    <main class="bp-main">
        <div class="bp-header-row">
            <div class="bp-title-block">
                <h1>Campus Bounty Board</h1>
                <p>Reward pledges offered by students for missing belongings (pledge only, no payment gateway).</p>
            </div>
            <a href="{{ route('bounties.create') }}" class="bp-btn bp-btn-warning">
                <i class="fas fa-plus"></i> Pledge a Reward
            </a>
        </div>

        @if (session('status_message'))
            <div class="bp-alert bp-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        <!-- Summary Cards -->
        <section class="bp-stats-grid">
            <div class="bp-stat-card">
                <div class="bp-stat-label">Total Pledges</div>
                <div class="bp-stat-value">{{ $counts['total'] }}</div>
            </div>
            <div class="bp-stat-card active">
                <div class="bp-stat-label">Active Pledges</div>
                <div class="bp-stat-value">{{ $counts['active'] }}</div>
            </div>
            <div class="bp-stat-card active">
                <div class="bp-stat-label">Active Pool (BDT)</div>
                <div class="bp-stat-value">{{ number_format($counts['active_amount'], 0) }}</div>
            </div>
            <div class="bp-stat-card fulfilled">
                <div class="bp-stat-label">Fulfilled</div>
                <div class="bp-stat-value">{{ $counts['fulfilled'] }}</div>
            </div>
        </section>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('bounties.index') }}" class="bp-filter-bar">
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search by lost item name, location, or pledge note..."
            >

            <select name="status">
                <option value="">All Statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <label style="display:inline-flex; align-items:center; gap:0.4rem; font-size:0.9rem; font-weight:600; color:#374151;">
                <input type="checkbox" name="mine" value="1" @checked(!empty($filters['mine']))>
                My Pledges Only
            </label>

            <button type="submit" class="bp-btn bp-btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>

            @if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['mine']))
                <a href="{{ route('bounties.index') }}" class="bp-btn bp-btn-outline">Reset</a>
            @endif
        </form>

        @if ($pledges->isEmpty())
            <div class="bp-empty">
                <i class="fas fa-award"></i>
                <h3>No bounty pledges found</h3>
                <p style="margin-bottom: 1rem;">Pledge a reward on one of your active lost item reports to highlight it here.</p>
                <a href="{{ route('bounties.create') }}" class="bp-btn bp-btn-warning">
                    <i class="fas fa-plus"></i> Pledge a Reward
                </a>
            </div>
        @else
            <section class="bp-grid">
                @foreach ($pledges as $pledge)
                    <article class="bp-card">
                        <div class="bp-card-top">
                            <span class="bp-amount">{{ $pledge->formattedAmount() }}</span>
                            <span class="bp-badge {{ $pledge->statusBadgeClass() }}">
                                {{ $pledge->statusLabel() }}
                            </span>
                        </div>

                        <h2 class="bp-card-title">
                            {{ $pledge->lostReport?->item_name ?? ('Lost Report #' . $pledge->lost_report_id) }}
                        </h2>

                        <p class="bp-card-msg">
                            {{ $pledge->message ?: 'No additional message provided.' }}
                        </p>

                        <div class="bp-card-meta">
                            <div><i class="fas fa-user"></i> Pledged by {{ $pledge->user->name }}</div>
                            @if ($pledge->lostReport)
                                <div><i class="fas fa-map-marker-alt"></i> {{ $pledge->lostReport->location }}</div>
                            @endif
                            <div><i class="fas fa-clock"></i> {{ $pledge->pledged_at?->format('M d, Y') ?? $pledge->created_at->format('M d, Y') }}</div>
                        </div>

                        <div class="bp-card-actions">
                            <a href="{{ route('bounties.show', $pledge) }}" class="bp-btn bp-btn-primary bp-btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>

                            @can('update', $pledge)
                                <a href="{{ route('bounties.edit', $pledge) }}" class="bp-btn bp-btn-outline bp-btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            @endcan

                            @can('delete', $pledge)
                                <form
                                    method="POST"
                                    action="{{ route('bounties.destroy', $pledge) }}"
                                    onsubmit="return confirm('Delete this bounty pledge?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="bp-btn bp-btn-danger bp-btn-sm" title="Delete bounty pledge" aria-label="Delete bounty pledge">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </section>

            <div class="bp-pagination">
                {{ $pledges->links() }}
            </div>
        @endif
    </main>
</div>
@endsection
