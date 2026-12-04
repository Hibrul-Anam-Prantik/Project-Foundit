@extends('layouts.app')

@section('title', ($isSecurity ? 'Claim Review Queue' : 'My Claims') . ' - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/claims.css') }}">
@endpush

@section('content')
<div class="cl-shell">
    @include('claims.partials.navbar')

    <main class="cl-main">
        <div class="cl-header-row">
            <div class="cl-title-block">
                <h1>{{ $isSecurity ? 'Claim Verification Queue' : 'My Claim Requests' }}</h1>
                <p>
                    {{ $isSecurity
                        ? 'Review student ownership proofs and approve or reject pending claims.'
                        : 'Track the verification status of your ownership claims.' }}
                </p>
            </div>
            @if (! $isSecurity)
                <a href="{{ route('claims.create') }}" class="cl-btn cl-btn-success">
                    <i class="fas fa-hand-paper"></i> Submit New Claim
                </a>
            @endif
        </div>

        @if (session('status_message'))
            <div class="cl-alert cl-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if (session('error_message'))
            <div class="cl-alert cl-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ session('error_message') }}</span>
            </div>
        @endif

        <!-- Summary Cards -->
        <section class="cl-stats-grid">
            <div class="cl-stat-card">
                <div class="cl-stat-label">Total Claims</div>
                <div class="cl-stat-value">{{ $counts['total'] }}</div>
            </div>
            <div class="cl-stat-card pending">
                <div class="cl-stat-label">Pending</div>
                <div class="cl-stat-value">{{ $counts[\App\Models\ClaimRequest::STATUS_PENDING] }}</div>
            </div>
            <div class="cl-stat-card approved">
                <div class="cl-stat-label">Approved</div>
                <div class="cl-stat-value">{{ $counts[\App\Models\ClaimRequest::STATUS_APPROVED] }}</div>
            </div>
            <div class="cl-stat-card rejected">
                <div class="cl-stat-label">Rejected</div>
                <div class="cl-stat-value">{{ $counts[\App\Models\ClaimRequest::STATUS_REJECTED] }}</div>
            </div>
            <div class="cl-stat-card cancelled">
                <div class="cl-stat-label">Cancelled</div>
                <div class="cl-stat-value">{{ $counts[\App\Models\ClaimRequest::STATUS_CANCELLED] }}</div>
            </div>
        </section>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('claims.index') }}" class="cl-filter-bar">
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="{{ $isSecurity ? 'Search by item, claimant name, student ID, or proof...' : 'Search by item name or proof...' }}"
            >

            <select name="status">
                <option value="">All Statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="cl-btn cl-btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>

            @if (!empty($filters['search']) || !empty($filters['status']))
                <a href="{{ route('claims.index') }}" class="cl-btn cl-btn-outline">Reset</a>
            @endif
        </form>

        <!-- Claims Table -->
        @if ($claims->isEmpty())
            <div class="cl-empty">
                <i class="fas fa-clipboard-list"></i>
                <h3>No claim requests found</h3>
                <p style="margin-bottom: 1rem;">
                    {{ $isSecurity
                        ? 'There are currently no claims matching your filters.'
                        : 'Browse Found Items to submit a claim for a missing belonging.' }}
                </p>
                @if (! $isSecurity)
                    <a href="{{ route('found-items.index') }}" class="cl-btn cl-btn-primary">
                        <i class="fas fa-box-open"></i> Browse Found Items
                    </a>
                @endif
            </div>
        @else
            <div class="cl-panel">
                <div class="cl-table-wrap">
                    <table class="cl-table">
                        <thead>
                            <tr>
                                <th>Claim #</th>
                                <th>Found Item</th>
                                @if ($isSecurity)
                                    <th>Claimant</th>
                                @endif
                                <th>Submitted</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($claims as $claim)
                                <tr>
                                    <td><strong>#{{ $claim->id }}</strong></td>
                                    <td>
                                        <div style="font-weight:600; color:#111827;">{{ $claim->foundItem->item_name }}</div>
                                        <div style="font-size:0.82rem; color:#6b7280;">{{ $claim->foundItem->location }}</div>
                                    </td>
                                    @if ($isSecurity)
                                        <td>
                                            <div style="font-weight:600;">{{ $claim->claimant->name }}</div>
                                            <div style="font-size:0.82rem; color:#6b7280;">
                                                {{ $claim->claimant->student_id ?? $claim->claimant->email }}
                                            </div>
                                        </td>
                                    @endif
                                    <td>{{ $claim->created_at->format('M d, Y') }}</td>
                                    <td>
                                        <span class="cl-badge {{ $claim->statusBadgeClass() }}">
                                            {{ $claim->statusLabel() }}
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display:flex; gap:0.4rem; flex-wrap:wrap;">
                                            <a href="{{ route('claims.show', $claim) }}" class="cl-btn cl-btn-primary cl-btn-sm">
                                                <i class="fas fa-eye"></i> {{ $isSecurity && $claim->isPending() ? 'Review' : 'View' }}
                                            </a>
                                            @can('update', $claim)
                                                <a href="{{ route('claims.edit', $claim) }}" class="cl-btn cl-btn-outline cl-btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="cl-pagination">
                    {{ $claims->links() }}
                </div>
            </div>
        @endif
    </main>
</div>
@endsection
