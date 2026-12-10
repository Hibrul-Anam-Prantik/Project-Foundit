@extends('layouts.app')

@section('title', 'Storage Bins - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bins.css') }}">
@endpush

@section('content')
<div class="bin-shell">
    @include('partials.navbar')

    <main class="bin-main">
        <div class="bin-header-row">
            <div class="bin-title-block">
                <h1>Storage Bins</h1>
                <p>Bins at the security desk.</p>
            </div>

            {{-- Only security staff and admins reach this page, but the check
                 keeps the button hidden if the route rules ever change. --}}
            @if (auth()->user()->hasRole('security', 'admin'))
                <a href="{{ route('bins.create') }}" class="bin-btn bin-btn-accent">
                    <i class="fas fa-plus"></i> Add Bin
                </a>
            @endif
        </div>

        @if (session('status_message'))
            <div class="bin-alert bin-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bin-alert bin-alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Quick summary before the table --}}
        <section class="bin-stats-grid" aria-label="Storage summary">
            <div class="bin-stat-card">
                <div class="bin-stat-label">Bins</div>
                <div class="bin-stat-value">{{ $counts['bins'] }}</div>
            </div>
            <div class="bin-stat-card">
                <div class="bin-stat-label">Total Capacity</div>
                <div class="bin-stat-value">{{ $counts['capacity'] }}</div>
            </div>
            <div class="bin-stat-card">
                <div class="bin-stat-label">Items Stored</div>
                <div class="bin-stat-value">{{ $counts['items'] }}</div>
            </div>
            <div class="bin-stat-card">
                <div class="bin-stat-label">Full Bins</div>
                <div class="bin-stat-value">{{ $counts['full'] }}</div>
            </div>
        </section>

        @if ($bins->isEmpty())
            <div class="bin-empty">
                <i class="fas fa-box-open"></i>
                <p>No storage bins yet. Add the first bin to start storing found items.</p>
            </div>
        @else
            <div class="bin-card">
                <div class="bin-card-head">
                    <h2>All Bins</h2>
                </div>

                <div class="bin-table-wrap">
                    <table class="bin-table">
                        <thead>
                            <tr>
                                <th>Bin</th>
                                <th>Note</th>
                                <th>Occupancy</th>
                                <th>Free Space</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bins as $bin)
                                @php
                                    // items_count comes from withCount() in the controller.
                                    $percent = $bin->capacity > 0
                                        ? min(100, (int) round($bin->items_count / $bin->capacity * 100))
                                        : 0;
                                    $free = max(0, $bin->capacity - $bin->items_count);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="bin-code">{{ $bin->code }}</span>
                                        @if ($bin->items_count >= $bin->capacity)
                                            <span class="bin-badge">Full</span>
                                        @endif
                                    </td>
                                    <td class="bin-note">{{ $bin->note ?: '—' }}</td>
                                    <td>
                                        <div class="bin-meter">
                                            <div class="bin-meter-bar">
                                                <div class="bin-meter-fill {{ $percent >= 100 ? 'is-full' : ($percent >= 75 ? 'is-tight' : '') }}"
                                                     style="width: {{ $percent }}%"></div>
                                            </div>
                                            <span class="bin-meter-text">
                                                {{ $bin->items_count }} / {{ $bin->capacity }} items
                                            </span>
                                        </div>
                                    </td>
                                    <td>{{ $free }} slot{{ $free === 1 ? '' : 's' }}</td>
                                    <td>
                                        <div class="bin-actions">
                                            <a href="{{ route('bins.show', $bin) }}" class="bin-btn bin-btn-sm bin-btn-primary">
                                                <i class="fas fa-eye"></i> Open
                                            </a>
                                            <a href="{{ route('bins.edit', $bin) }}" class="bin-btn bin-btn-sm bin-btn-outline">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>

                                            <form method="POST" action="{{ route('bins.destroy', $bin) }}"
                                                  onsubmit="return confirm('Delete bin {{ $bin->code }} and its {{ $bin->items_count }} stored item(s)? This cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="bin-btn bin-btn-sm bin-btn-danger">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </main>
</div>
@endsection
