@extends('layouts.app')
@section('title', 'Room Sweeps - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell">
    @include('partials.navbar')
    <main class="tm-main">
        <div class="tm-header-row">
            <div><h1>Room Sweeps</h1><p>Log items left in class and keep them in class inventory until security receives them.</p></div>
            <a class="tm-btn tm-btn-accent" href="{{ route('sweeps.create') }}">Log Room Sweep</a>
        </div>
        @if(session('status_message'))<div class="tm-alert">{{ session('status_message') }}</div>@endif
        <form class="tm-filter" method="GET">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search class or room">
            <select name="inventory">
                <option value="">All inventory</option>
                <option value="in_class" @selected(($filters['inventory'] ?? '') === 'in_class')>Held in class</option>
                <option value="transferred" @selected(($filters['inventory'] ?? '') === 'transferred')>Transferred to security</option>
            </select>
            <button class="tm-btn tm-btn-primary" type="submit">Filter</button>
        </form>
        @if($sweeps->isEmpty())
            <div class="tm-empty"><h2>No room sweeps logged</h2><p>Log a sweep to start tracking items left in class.</p><a class="tm-btn tm-btn-primary" href="{{ route('sweeps.create') }}">Log the First Sweep</a></div>
        @else
            <section class="tm-grid">
                @foreach($sweeps as $sweep)
                    <article class="tm-card">
                        <div class="tm-card-head"><strong>{{ $sweep->class_name }}</strong><span>{{ $sweep->swept_at->format('M d, Y h:i A') }}</span></div>
                        <h2>{{ $sweep->room_name }}</h2>
                        <p>{{ $sweep->found_items_count }} item(s); {{ $sweep->in_class_count }} still held in class</p>
                        <div class="tm-actions">
                            <a class="tm-btn tm-btn-outline tm-btn-sm" href="{{ route('sweeps.show', $sweep) }}">View</a>
                            <a class="tm-btn tm-btn-outline tm-btn-sm" href="{{ route('sweeps.edit', $sweep) }}">Update</a>
                        </div>
                    </article>
                @endforeach
            </section>
            <div class="tm-pagination">{{ $sweeps->links() }}</div>
        @endif
    </main>
</div>
@endsection
