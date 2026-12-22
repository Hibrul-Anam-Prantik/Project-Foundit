@extends('layouts.app')
@section('title', 'Room Sweep - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell"><main class="tm-main tm-narrow">
    @include('partials.navbar')
    @if(session('status_message'))<div class="tm-alert">{{ session('status_message') }}</div>@endif
    <div class="tm-header-row"><div><h1>{{ $sweep->class_name }} &middot; {{ $sweep->room_name }}</h1><p>Swept {{ $sweep->swept_at->format('M d, Y h:i A') }}</p></div></div>
    @if($sweep->notes)<p>{{ $sweep->notes }}</p>@endif
    <section class="tm-detail">
        <h2>Items recorded ({{ $sweep->foundItems->count() }})</h2>
        <ul class="tm-item-list">
            @forelse($sweep->foundItems as $item)
                <li><span><strong>{{ $item->item_name }}</strong> · {{ $item->category ?: 'Uncategorized' }}</span><span>{{ \App\Models\SweepItem::STATUSES[$item->status] }}</span></li>
            @empty
                <li>No items were recorded in this sweep.</li>
            @endforelse
        </ul>
    </section>
    <div class="tm-actions"><a class="tm-btn tm-btn-outline" href="{{ route('sweeps.edit', $sweep) }}">Update Sweep</a><a class="tm-btn tm-btn-outline" href="{{ route('sweeps.index') }}">Back to Sweeps</a></div>
</main></div>
@endsection
