@extends('layouts.app')

@section('title', 'Found Items - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/found-items.css') }}">
@endpush

@section('content')
<div class="fi-shell">
    @include('found-items.partials.navbar')

    <main class="fi-main">
        <div class="fi-header-row">
            <div class="fi-title-block">
                <h1>Found Items Registry</h1>
                <p>Browse items discovered on campus or register a newly found item.</p>
            </div>
            <a href="{{ route('found-items.create') }}" class="fi-btn fi-btn-success">
                <i class="fas fa-plus"></i> Register Found Item
            </a>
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

        <!-- Status Summary Cards -->
        <section class="fi-stats-grid" aria-label="Found items summary">
            <div class="fi-stat-card">
                <div class="fi-stat-label">Total Logged</div>
                <div class="fi-stat-value">{{ $counts['total'] }}</div>
            </div>
            <div class="fi-stat-card available">
                <div class="fi-stat-label">Available for Claim</div>
                <div class="fi-stat-value">{{ $counts[\App\Models\FoundItem::STATUS_AVAILABLE] }}</div>
            </div>
            <div class="fi-stat-card claimed">
                <div class="fi-stat-label">Claimed</div>
                <div class="fi-stat-value">{{ $counts[\App\Models\FoundItem::STATUS_CLAIMED] }}</div>
            </div>
            <div class="fi-stat-card handed-over">
                <div class="fi-stat-label">Handed Over</div>
                <div class="fi-stat-value">{{ $counts[\App\Models\FoundItem::STATUS_HANDED_OVER] }}</div>
            </div>
        </section>

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('found-items.index') }}" class="fi-filter-bar">
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search found items by name, description, or location..."
            >

            <select name="category">
                <option value="all">All Categories</option>
                @foreach ($categories as $slug => $label)
                    <option value="{{ $slug }}" @selected(($filters['category'] ?? '') === $slug)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <select name="condition">
                <option value="">All Conditions</option>
                @foreach ($conditions as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['condition'] ?? '') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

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
                My Posts Only
            </label>

            <button type="submit" class="fi-btn fi-btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>

            @if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['condition']) || !empty($filters['mine']) || (!empty($filters['category']) && $filters['category'] !== 'all'))
                <a href="{{ route('found-items.index') }}" class="fi-btn fi-btn-outline">Reset</a>
            @endif
        </form>

        <!-- Items Grid -->
        @if ($items->isEmpty())
            <div class="fi-empty">
                <i class="fas fa-box-open"></i>
                <h3>No found items match your filters</h3>
                <p style="margin-bottom: 1rem;">Try adjusting your filters or register a newly discovered item.</p>
                <a href="{{ route('found-items.create') }}" class="fi-btn fi-btn-success">
                    <i class="fas fa-plus"></i> Register Found Item
                </a>
            </div>
        @else
            <section class="fi-grid">
                @foreach ($items as $item)
                    <article class="fi-card">
                        <div class="fi-card-media">
                            @if ($item->photo_url)
                                <img src="{{ $item->photo_url }}" alt="{{ $item->item_name }}">
                            @else
                                <div class="fi-card-placeholder">
                                    <i class="fas fa-image"></i>
                                    <span>No Photo Attached</span>
                                </div>
                            @endif
                        </div>

                        <div class="fi-card-body">
                            <div class="fi-card-meta-top">
                                <span class="fi-category-tag">{{ $item->categoryLabel() }}</span>
                                <span class="fi-badge {{ $item->statusBadgeClass() }}">
                                    {{ $item->statusLabel() }}
                                </span>
                            </div>

                            <h2 class="fi-card-title">{{ $item->item_name }}</h2>
                            <p class="fi-card-desc">{{ $item->description }}</p>

                            <div class="fi-card-details">
                                <div><i class="fas fa-map-marker-alt"></i> {{ $item->location }}</div>
                                <div><i class="fas fa-calendar-alt"></i> Found on {{ $item->found_date->format('M d, Y') }}</div>
                                <div><i class="fas fa-shield-alt"></i> Condition: {{ $item->conditionLabel() }}</div>
                            </div>

                            <div class="fi-card-actions">
                                <a href="{{ route('found-items.show', $item) }}" class="fi-btn fi-btn-primary fi-btn-sm">
                                    <i class="fas fa-eye"></i> View
                                </a>

                                @if (auth()->user()->role === 'student' && $item->isAvailableForClaim() && \Illuminate\Support\Facades\Route::has('claims.create'))
                                    <a href="{{ route('claims.create', ['found_item_id' => $item->id]) }}" class="fi-btn fi-btn-success fi-btn-sm">
                                        <i class="fas fa-hand-paper"></i> Claim
                                    </a>
                                @endif

                                @can('update', $item)
                                    <a href="{{ route('found-items.edit', $item) }}" class="fi-btn fi-btn-outline fi-btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                @endcan

                                @can('delete', $item)
                                    <form
                                        method="POST"
                                        action="{{ route('found-items.destroy', $item) }}"
                                        onsubmit="return confirm('Delete this found item record?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="fi-btn fi-btn-danger fi-btn-sm">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>

            <div class="fi-pagination">
                {{ $items->links() }}
            </div>
        @endif
    </main>
</div>
@endsection
