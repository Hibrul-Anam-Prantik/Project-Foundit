@extends('layouts.app')
@section('title', $manifest->manifest_number . ' - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/transfer-manifests.css') }}">@endpush
@section('content')
<div class="tm-shell"><main class="tm-main tm-narrow">
    @include('partials.navbar')
    @if(session('status_message'))<div class="tm-alert">{{ session('status_message') }}</div>@endif
    <div class="tm-header-row">
        <div><h1>{{ $manifest->manifest_number }}</h1><p>{{ $manifest->class_name }}</p></div>
        <span class="tm-status tm-status-{{ $manifest->status }}">{{ $manifest->statusLabel() }}</span>
    </div>
    <section class="tm-detail">
        <dl>
            <dt>Coordinator</dt><dd>{{ $manifest->coordinator->name }}</dd>
            <dt>Security Desk</dt><dd>{{ $manifest->security_desk }}</dd>
            <dt>Submitted</dt><dd>{{ $manifest->submitted_at?->format('M d, Y h:i A') ?? 'Not submitted' }}</dd>
            <dt>Received</dt><dd>{{ $manifest->received_at?->format('M d, Y h:i A') ?? 'Not received' }}</dd>
            <dt>Custody Confirmed</dt><dd>{{ $manifest->custody_confirmed_at?->format('M d, Y h:i A') ?? 'Pending' }}</dd>
            <dt>Security Staff</dt><dd>{{ $manifest->securityStaff?->name ?? 'Pending' }}</dd>
        </dl>
        @if($manifest->notes)<p><strong>Notes:</strong> {{ $manifest->notes }}</p>@endif
        <h2>Items ({{ $manifest->items->count() }})</h2>
        <ul class="tm-item-list">
            @forelse($manifest->items as $item)
                <li><strong>{{ $item->item_name }}</strong><span>{{ $item->category ?? 'Uncategorized' }}</span></li>
            @empty
                <li>No items on this manifest.</li>
            @endforelse
        </ul>
    </section>
    <div class="tm-actions">
        @if(auth()->user()->hasRole('coordinator', 'admin') && $manifest->status !== 'confirmed')
            <a class="tm-btn tm-btn-outline" href="{{ route('transfer-manifests.edit', $manifest) }}">Edit</a>
            @if($manifest->status === 'draft')
                <form method="POST" action="{{ route('transfer-manifests.submit', $manifest) }}">@csrf @method('PATCH')<button class="tm-btn tm-btn-primary">Submit</button></form>
            @endif
        @endif
        @if(auth()->user()->hasRole('security', 'admin'))
            @if(in_array($manifest->status, ['draft', 'submitted', 'received']))
                @if($manifest->status !== 'received')
                    <form method="POST" action="{{ route('transfer-manifests.receive', $manifest) }}">@csrf @method('PATCH')<button class="tm-btn tm-btn-primary">Receive Manifest</button></form>
                @else
                    <form method="POST" action="{{ route('transfer-manifests.confirm-custody', $manifest) }}">@csrf @method('PATCH')<button class="tm-btn tm-btn-accent">Confirm Custody</button></form>
                @endif
            @endif
        @endif
        @if(auth()->user()->hasRole('coordinator', 'admin') && $manifest->status !== 'confirmed')
            <form method="POST" action="{{ route('transfer-manifests.destroy', $manifest) }}" onsubmit="return confirm('Delete this manifest?')">@csrf @method('DELETE')<button class="tm-btn tm-btn-danger">Delete</button></form>
        @endif
        <a class="tm-btn tm-btn-outline" href="{{ route('transfer-manifests.index') }}">Back</a>
    </div>
</main></div>
@endsection
