@extends('layouts.app')

@section('title', 'Lost & Found History - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/profile.css') }}">
@endpush

@section('content')
<div class="pr-shell">
    @include('profile.partials.navbar')

    <main class="pr-main">
        <div class="pr-header-row">
            <div class="pr-title-block">
                <h1>My Lost &amp; Found History</h1>
                <p>Summary of your lost reports, found items posted, and ownership claims.</p>
            </div>
        </div>

        <nav class="pr-tabs" aria-label="Profile sections">
            <a href="{{ route('profile.show') }}" class="pr-tab">
                <i class="fas fa-user"></i> Contact Details
            </a>
            <a href="{{ route('profile.history') }}" class="pr-tab is-active">
                <i class="fas fa-history"></i> Lost &amp; Found History
            </a>
            <a href="{{ route('profile.notifications') }}" class="pr-tab">
                <i class="fas fa-bell"></i> Notification Preferences
            </a>
        </nav>

        <!-- Lost Reports History -->
        <div class="pr-panel">
            <h2>My Lost Item Reports ({{ $lostReports->count() }})</h2>
            @if ($lostReports->isEmpty())
                <p style="color:#6b7280;">No lost item reports filed yet.</p>
            @else
                <div class="pr-table-wrap">
                    <table class="pr-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Location</th>
                                <th>Date Lost</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lostReports as $report)
                                <tr>
                                    <td><strong>{{ $report->item_name }}</strong></td>
                                    <td>{{ $report->location }}</td>
                                    <td>{{ $report->lost_date->format('M d, Y') }}</td>
                                    <td>{{ $report->statusLabel() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Found Items Posted History -->
        <div class="pr-panel">
            <h2>Found Items I Registered ({{ $foundItems->count() }})</h2>
            @if ($foundItems->isEmpty())
                <p style="color:#6b7280;">No found items registered yet.</p>
            @else
                <div class="pr-table-wrap">
                    <table class="pr-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Location Found</th>
                                <th>Date Found</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($foundItems as $item)
                                <tr>
                                    <td><strong>{{ $item->item_name }}</strong></td>
                                    <td>{{ $item->location }}</td>
                                    <td>{{ $item->found_date->format('M d, Y') }}</td>
                                    <td>{{ $item->statusLabel() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Claim Requests History -->
        <div class="pr-panel">
            <h2>My Ownership Claims ({{ $claims->count() }})</h2>
            @if ($claims->isEmpty())
                <p style="color:#6b7280;">No claim requests submitted yet.</p>
            @else
                <div class="pr-table-wrap">
                    <table class="pr-table">
                        <thead>
                            <tr>
                                <th>Claim #</th>
                                <th>Found Item</th>
                                <th>Submitted</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($claims as $claim)
                                <tr>
                                    <td>#{{ $claim->id }}</td>
                                    <td><strong>{{ $claim->foundItem?->item_name ?? 'Item #' . $claim->found_item_id }}</strong></td>
                                    <td>{{ $claim->created_at->format('M d, Y') }}</td>
                                    <td>{{ $claim->statusLabel() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </main>
</div>
@endsection
