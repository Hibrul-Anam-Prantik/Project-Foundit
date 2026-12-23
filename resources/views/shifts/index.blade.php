@extends('layouts.app')

@section('title', 'Shift Roster - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/shifts.css') }}">
@endpush

@section('content')
<div class="sh-shell">
    @include('partials.navbar')

    <main class="sh-main">
        <div class="sh-header-row">
            <div class="sh-title-block">
                <h1>Shift Roster</h1>
                <p>Class coordinator shifts for end-of-day sweeps.</p>
            </div>

            <a href="{{ route('shifts.create') }}" class="sh-btn sh-btn-accent">
                <i class="fas fa-plus"></i> Add Shift
            </a>
        </div>

        @if (session('status_message'))
            <div class="sh-alert sh-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="sh-alert sh-alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="sh-stats-grid" aria-label="Roster summary">
            <div class="sh-stat-card">
                <div class="sh-stat-label">Total Shifts</div>
                <div class="sh-stat-value">{{ $counts['total'] }}</div>
            </div>
            <div class="sh-stat-card">
                <div class="sh-stat-label">Today</div>
                <div class="sh-stat-value">{{ $counts['today'] }}</div>
            </div>
            <div class="sh-stat-card">
                <div class="sh-stat-label">Upcoming</div>
                <div class="sh-stat-value">{{ $counts['upcoming'] }}</div>
            </div>
        </section>

        @if ($shifts->isEmpty())
            <div class="sh-empty">
                <i class="fas fa-calendar-days"></i>
                <p>No shifts scheduled yet.</p>
            </div>
        @else
            <div class="sh-card">
                <div class="sh-card-head">
                    <h2>{{ $isAdmin ? 'Scheduled Shifts' : 'My Shifts' }}</h2>
                </div>

                <div class="sh-table-wrap">
                    <table class="sh-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                @if ($isAdmin)
                                    <th>Coordinator</th>
                                @endif
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shifts as $shift)
                                <tr>
                                    <td class="sh-date">{{ $shift->shift_date->format('D, d M Y') }}</td>
                                    <td class="sh-time">{{ $shift->startLabel() }} &ndash; {{ $shift->endLabel() }}</td>
                                    @if ($isAdmin)
                                        <td>ID {{ $shift->coordinator->id }} - {{ $shift->coordinator->department ?: '—' }}</td>
                                    @endif
                                    <td>
                                        <div class="sh-actions">
                                            <a href="{{ route('shifts.edit', $shift) }}" class="sh-btn sh-btn-sm sh-btn-outline">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>

                                            <form method="POST" action="{{ route('shifts.destroy', $shift) }}"
                                                  onsubmit="return confirm('Remove this shift from the roster?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="sh-btn sh-btn-sm sh-btn-danger">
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
