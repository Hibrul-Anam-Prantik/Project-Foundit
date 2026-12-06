@extends('layouts.app')

@section('title', 'Transfer Manifests - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">
@endpush

@section('content')
<div class="tm-shell">
    @include('partials.navbar')
    <main class="tm-main">
        <div class="tm-header-row">
            <div>
                <h1>Transfer Manifests</h1>
                <p>Transfer found items from a class to the campus security desk.</p>
            </div>
            @if(auth()->user()->hasRole('coordinator', 'admin'))
                <a href="{{ route('transfer-manifests.create') }}" class="tm-btn tm-btn-accent"><i class="fas fa-plus"></i> New Manifest</a>
            @endif
        </div>

        @if(session('status_message'))
            <div class="tm-alert"><i class="fas fa-check-circle"></i> {{ session('status_message') }}</div>
        @endif

        <section class="tm-stats">
            <div><span>Total</span><strong>{{ $counts['total'] }}</strong></div>
            <div><span>Draft</span><strong>{{ $counts['draft'] }}</strong></div>
            <div><span>In Transit</span><strong>{{ $counts['in_transit'] }}</strong></div>
            <div><span>Confirmed</span><strong>{{ $counts['confirmed'] }}</strong></div>
        </section>

        <form class="tm-filter" method="GET">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search manifest or class">
            <select name="status">
                <option value="">All statuses</option>
                @foreach(\App\Models\TransferManifest::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="tm-btn tm-btn-primary" type="submit">Filter</button>
        </form>

        @if($manifests->isEmpty())
            <div class="tm-empty"><i class="fas fa-clipboard-list"></i><h3>No transfer manifests found</h3></div>
        @else
            <section class="tm-grid">
                @foreach($manifests as $manifest)
                    <article class="tm-card">
                        <div class="tm-card-head">
                            <strong>{{ $manifest->manifest_number }}</strong>
                            <span class="tm-status tm-status-{{ $manifest->status }}">{{ $manifest->statusLabel() }}</span>
                        </div>
                        <h2>{{ $manifest->class_name }}</h2>
                        <p><i class="fas fa-location-dot"></i> {{ $manifest->security_desk }}</p>
                        <p><i class="fas fa-boxes-stacked"></i> {{ $manifest->items->count() }} item(s)</p>
                        <p><i class="fas fa-clock"></i> {{ $manifest->created_at->format('M d, Y') }}</p>
                        <div class="tm-actions">
                            <a class="tm-btn tm-btn-outline tm-btn-sm" href="{{ route('transfer-manifests.show', $manifest) }}">View</a>
                            @if(auth()->user()->hasRole('coordinator', 'admin'))
                                <a class="tm-btn tm-btn-outline tm-btn-sm" href="{{ route('transfer-manifests.edit', $manifest) }}">Edit</a>
                                <form method="POST" action="{{ route('transfer-manifests.destroy', $manifest) }}" onsubmit="return confirm('Delete this manifest?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="tm-btn tm-btn-danger tm-btn-sm" type="submit">Delete</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
            <div class="tm-pagination">{{ $manifests->links() }}</div>
        @endif
    </main>
</div>
@endsection
