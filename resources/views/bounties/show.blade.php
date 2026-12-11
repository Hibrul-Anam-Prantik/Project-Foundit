@extends('layouts.app')

@section('title', 'Bounty Pledge #' . $pledge->id . ' - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bounties.css') }}">
@endpush

@section('content')
<div class="bp-shell">
    @include('bounties.partials.navbar')

    <main class="bp-main" style="max-width: 900px;">
        <div class="bp-header-row">
            <div class="bp-title-block">
                <h1>Bounty Pledge #{{ $pledge->id }} &mdash; {{ $pledge->formattedAmount() }}</h1>
                <p>Offered by {{ $pledge->user->name }} on {{ $pledge->pledged_at?->format('M d, Y') ?? $pledge->created_at->format('M d, Y') }}</p>
            </div>
            <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                <a href="{{ route('bounties.index') }}" class="bp-btn bp-btn-outline">
                    <i class="fas fa-arrow-left"></i> Bounty Board
                </a>
                @can('update', $pledge)
                    <a href="{{ route('bounties.edit', $pledge) }}" class="bp-btn bp-btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    @if ($pledge->isActive())
                        <form method="POST" action="{{ route('bounties.withdraw', $pledge) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="bp-btn bp-btn-outline">
                                <i class="fas fa-undo"></i> Withdraw
                            </button>
                        </form>
                    @endif
                @endcan
                @can('delete', $pledge)
                    <form
                        method="POST"
                        action="{{ route('bounties.destroy', $pledge) }}"
                        onsubmit="return confirm('Delete this bounty pledge permanently?');"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="bp-btn bp-btn-danger">
                            <i class="fas fa-trash-alt"></i> Delete
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @if (session('status_message'))
            <div class="bp-alert bp-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        <div class="bp-panel">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                <span class="bp-amount">{{ $pledge->formattedAmount() }}</span>
                <span class="bp-badge {{ $pledge->statusBadgeClass() }}">{{ $pledge->statusLabel() }}</span>
            </div>

            <h2 style="font-size:1.15rem; margin-bottom:0.4rem; color:#111827;">
                Item: {{ $pledge->lostReport?->item_name ?? ('Lost Report #' . $pledge->lost_report_id) }}
            </h2>

            @if ($pledge->lostReport)
                <p style="color:#4b5563; margin-bottom:0.85rem;">
                    <strong>Last Seen:</strong> {{ $pledge->lostReport->location }} &bull;
                    <strong>Date Lost:</strong> {{ $pledge->lostReport->lost_date->format('M d, Y') }} &bull;
                    <strong>Report Status:</strong> {{ $pledge->lostReport->statusLabel() }}
                </p>
            @endif

            <p style="color:#374151; line-height:1.6;">
                {{ $pledge->message ?: 'No extra note provided.' }}
            </p>
        </div>
    </main>
</div>
@endsection
