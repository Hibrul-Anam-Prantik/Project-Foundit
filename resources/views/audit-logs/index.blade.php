@extends('layouts.app')

@section('title', 'Audit Logs - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/audit-logs.css') }}">
@endpush

@section('content')
<div class="al-shell">
    @include('partials.navbar')
    <main class="al-main">
        <div class="al-header">
            <div>
                <h1>System Activity</h1>
                <p>Review policy, role, and claim-resolution changes.</p>
            </div>
            <a class="al-button al-button-primary" href="{{ route('audit-logs.export', request()->query()) }}">
                <i class="fas fa-file-csv"></i> Export CSV
            </a>
        </div>

        <form class="al-filters" method="GET" action="{{ route('audit-logs.index') }}">
            <label>From
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </label>
            <label>To
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </label>
            <label>Actor
                <select name="actor_id">
                    <option value="">All actors</option>
                    @foreach($actors as $actor)
                        <option value="{{ $actor->id }}" @selected((string) ($filters['actor_id'] ?? '') === (string) $actor->id)>
                            {{ $actor->name }} ({{ $actor->email }})
                        </option>
                    @endforeach
                </select>
            </label>
            <label>Event type
                <select name="event_type">
                    <option value="">All event types</option>
                    @foreach($eventTypes as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['event_type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <div class="al-filter-actions">
                <button class="al-button al-button-primary" type="submit">Apply filters</button>
                <a class="al-button al-button-outline" href="{{ route('audit-logs.index') }}">Clear</a>
            </div>
        </form>

        @if($logs->isEmpty())
            <div class="al-empty">No activity matches these filters.</div>
        @else
            <div class="al-table-wrap">
                <table class="al-table">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Actor</th>
                            <th>Event</th>
                            <th>Activity</th>
                            <th>Changes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('M d, Y h:i A') }}</td>
                                <td>
                                    {{ $log->actor?->name ?? 'Deleted user' }}
                                    @if($log->actor)<small>{{ $log->actor->email }}</small>@endif
                                </td>
                                <td><span class="al-event">{{ $eventTypes[$log->event_type] ?? $log->event_type }}</span></td>
                                <td>{{ $log->description }}</td>
                                <td>
                                    @if($log->old_values || $log->new_values)
                                        <details>
                                            <summary>View data</summary>
                                            @if($log->old_values)<strong>Before</strong><pre>{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                                            @if($log->new_values)<strong>After</strong><pre>{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>@endif
                                        </details>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="al-pagination">{{ $logs->links() }}</div>
        @endif
    </main>
</div>
@endsection
