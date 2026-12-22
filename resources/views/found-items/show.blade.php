@extends('layouts.app')

@section('title', $item->item_name . ' - Found Item - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/found-items.css') }}">
@endpush

@section('content')
<div class="fi-shell">
    @include('found-items.partials.navbar')

    <main class="fi-main" style="max-width: 1050px;">
        <div class="fi-header-row">
            <div class="fi-title-block">
                <h1>{{ $item->item_name }}</h1>
                <p>Found Item #{{ $item->id }} &bull; Posted {{ $item->created_at->diffForHumans() }}</p>
            </div>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <a href="{{ route('found-items.index') }}" class="fi-btn fi-btn-outline">
                    <i class="fas fa-arrow-left"></i> All Found Items
                </a>

                @can('update', $item)
                    <a href="{{ route('found-items.edit', $item) }}" class="fi-btn fi-btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                @endcan

                @can('delete', $item)
                    <form
                        method="POST"
                        action="{{ route('found-items.destroy', $item) }}"
                        onsubmit="return confirm('Delete this found item record permanently?');"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="fi-btn fi-btn-danger">
                            <i class="fas fa-trash-alt"></i> Delete
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @if (session('status_message'))
            <div class="fi-alert fi-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if (session('error_message'))
            <div class="fi-alert fi-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ session('error_message') }}</span>
            </div>
        @endif

        <div class="fi-panel">
            <div class="fi-detail-grid">
                <div class="fi-detail-photo">
                    @if ($item->photo_url)
                        <img src="{{ $item->photo_url }}" alt="{{ $item->item_name }}">
                    @else
                        <div class="fi-card-placeholder">
                            <i class="fas fa-image"></i>
                            <span>No photo uploaded</span>
                        </div>
                    @endif
                </div>

                <div>
                    <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:0.85rem; flex-wrap:wrap;">
                        <span class="fi-category-tag">{{ $item->categoryLabel() }}</span>
                        <span class="fi-badge {{ $item->statusBadgeClass() }}">
                            {{ $item->statusLabel() }}
                        </span>
                    </div>

                    <h2 style="font-size:1.25rem; margin-bottom:0.5rem; color:#111827;">Description</h2>
                    <p style="color:#374151; line-height:1.6; white-space:pre-line;">{{ $item->description }}</p>

                    <div class="fi-meta-list">
                        <div class="fi-meta-item">
                            <span>Date Found</span>
                            <strong>{{ $item->found_date->format('F d, Y') }}</strong>
                        </div>
                        <div class="fi-meta-item">
                            <span>Location Found</span>
                            <strong>{{ $item->location }}</strong>
                        </div>
                        <div class="fi-meta-item">
                            <span>Condition</span>
                            <strong>{{ $item->conditionLabel() }}</strong>
                        </div>
                        <div class="fi-meta-item">
                            <span>Registered By</span>
                            <strong>{{ $item->reporter->name }} ({{ ucfirst($item->reporter->role) }})</strong>
                        </div>
                    </div>

                    @if ($item->lostReport)
                        <div style="padding:0.85rem 1rem; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; margin-bottom:1.25rem; font-size:0.9rem;">
                            <i class="fas fa-link" style="color:var(--primary-color);"></i>
                            Linked to Lost Report <strong>#{{ $item->lostReport->id }} ({{ $item->lostReport->item_name }})</strong>
                            — Status: <strong>{{ ucfirst($item->lostReport->status) }}</strong>
                        </div>
                    @endif

                    @if (auth()->user()->role === 'student')
                        @if ($existingPendingClaim)
                            <a href="{{ route('claims.show', $existingPendingClaim) }}" class="fi-btn fi-btn-primary">
                                <i class="fas fa-clock"></i> View Your Pending Claim
                            </a>
                        @elseif ($item->isAvailableForClaim() && \Illuminate\Support\Facades\Route::has('claims.create'))
                            <a href="{{ route('claims.create', ['found_item_id' => $item->id]) }}" class="fi-btn fi-btn-success">
                                <i class="fas fa-hand-paper"></i> Submit Claim for This Item
                            </a>
                        @elseif (! $item->isAvailableForClaim())
                            <p style="color:#6b7280; font-size:0.9rem;">
                                This item is currently <strong>{{ $item->statusLabel() }}</strong> and is not accepting new claims.
                            </p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </main>
</div>
@endsection
