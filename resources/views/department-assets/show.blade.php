@extends('layouts.app')
@section('title', $asset->item_name . ' - Department Property')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/department-assets.css') }}">@endpush
@section('content')
<div class="da-shell">
    @include('partials.navbar')
    <main class="da-main da-narrow">
        @if(session('status_message'))<div class="da-alert">{{ session('status_message') }}</div>@endif
        <div class="da-header">
            <div><h1>{{ $asset->item_name }}</h1><p>{{ $asset->department }} department</p></div>
            <span class="da-status da-status-{{ $asset->status }}">{{ $asset->statusLabel() }}</span>
        </div>
        <section class="da-detail">
            <dl>
                <dt>Category</dt><dd>{{ $asset->category }}</dd>
                <dt>Asset tag</dt><dd>{{ $asset->asset_tag ?: 'Not provided' }}</dd>
                <dt>Location</dt><dd>{{ $asset->location ?: 'Not provided' }}</dd>
                <dt>Registered by</dt><dd>{{ $asset->registeredBy->name }}</dd>
                <dt>Description</dt><dd>{{ $asset->description ?: 'No description' }}</dd>
            </dl>
        </section>
        @if($asset->matches->isNotEmpty())
            <section class="da-alert-panel">
                <h2>Matching found posts</h2>
                @foreach($asset->matches as $match)
                    <p><a href="{{ route('found-posts.show', $match->foundPost) }}">{{ $match->foundPost->item_name }}</a> found at {{ $match->foundPost->location }} on {{ $match->foundPost->found_date->format('M d, Y') }}.</p>
                @endforeach
            </section>
        @endif
        <div class="da-actions">
            <a class="da-btn da-btn-outline" href="{{ route('department-assets.edit', $asset) }}">Update Property</a>
            @if($asset->status !== \App\Models\DepartmentAsset::STATUS_MISSING)
                <form method="POST" action="{{ route('department-assets.flag-missing', $asset) }}">@csrf @method('PATCH')<button class="da-btn da-btn-danger" type="submit">Flag Missing</button></form>
            @endif
            <a class="da-btn da-btn-outline" href="{{ route('department-assets.index') }}">Back to Property</a>
        </div>
    </main>
</div>
@endsection
