@extends('layouts.app')
@section('title', 'Department Property - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/department-assets.css') }}">@endpush
@section('content')
<div class="da-shell">
    @include('partials.navbar')
    <main class="da-main">
        <div class="da-header">
            <div><h1>Department Property</h1><p>Register university assets and track missing property for your department.</p></div>
            <a class="da-btn da-btn-primary" href="{{ route('department-assets.create') }}">Register Property</a>
        </div>
        @if(session('status_message'))<div class="da-alert">{{ session('status_message') }}</div>@endif

        @if($matches->isNotEmpty())
            <section class="da-alert-panel">
                <h2>Found item alerts</h2>
                @foreach($matches as $match)
                    <article class="da-alert-item">
                        <div>
                            <strong>{{ $match->foundPost->item_name }}</strong>
                            may match missing {{ $match->asset->department }} property
                            <strong>{{ $match->asset->item_name }}</strong>.
                            <a href="{{ route('found-posts.show', $match->foundPost) }}">View found post</a>
                        </div>
                        <form method="POST" action="{{ route('department-asset-matches.acknowledge', $match) }}">
                            @csrf @method('PATCH')
                            <button class="da-btn da-btn-outline" type="submit">Mark reviewed</button>
                        </form>
                    </article>
                @endforeach
                {{ $matches->links() }}
            </section>
        @endif

        <form class="da-filter" method="GET">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search property, asset tag, or location">
            <select name="status">
                <option value="">All statuses</option>
                @foreach(\App\Models\DepartmentAsset::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="da-btn da-btn-outline" type="submit">Filter</button>
        </form>

        @if($assets->isEmpty())
            <div class="da-empty">
                <h2>No department property registered</h2>
                <p>Register a university asset to track it and receive found-item alerts if it goes missing.</p>
                <a class="da-btn da-btn-primary" href="{{ route('department-assets.create') }}">Register the First Asset</a>
            </div>
        @else
            <section class="da-grid">
                @foreach($assets as $asset)
                    <article class="da-card">
                        <div class="da-card-head"><span>{{ $asset->department }}</span><span class="da-status da-status-{{ $asset->status }}">{{ $asset->statusLabel() }}</span></div>
                        <h2>{{ $asset->item_name }}</h2>
                        <p>{{ $asset->category }}@if($asset->asset_tag) &middot; {{ $asset->asset_tag }}@endif</p>
                        <p>{{ $asset->location ?: 'Location not set' }}</p>
                        <div class="da-actions">
                            <a class="da-btn da-btn-outline" href="{{ route('department-assets.show', $asset) }}">View</a>
                            <a class="da-btn da-btn-outline" href="{{ route('department-assets.edit', $asset) }}">Update</a>
                            @if($asset->status !== \App\Models\DepartmentAsset::STATUS_MISSING)
                                <form method="POST" action="{{ route('department-assets.flag-missing', $asset) }}">
                                    @csrf @method('PATCH')
                                    <button class="da-btn da-btn-danger" type="submit">Flag missing</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </section>
            {{ $assets->links() }}
        @endif
    </main>
</div>
@endsection
