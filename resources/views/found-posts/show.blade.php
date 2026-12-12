@extends('layouts.app')
@section('title', $post->item_name . ' - Found Items')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/department-assets.css') }}">@endpush
@section('content')
<div class="da-shell">
    @include('partials.navbar')
    <main class="da-main da-narrow">
        @if(session('status_message'))<div class="da-alert">{{ session('status_message') }}</div>@endif
        <div class="da-header"><div><h1>{{ $post->item_name }}</h1><p>{{ $post->category }} &middot; Found at {{ $post->location }}</p></div></div>
        <section class="da-detail">
            <dl>
                <dt>Found date</dt><dd>{{ $post->found_date->format('M d, Y') }}</dd>
                <dt>Description</dt><dd>{{ $post->description }}</dd>
                <dt>Posted by</dt><dd>{{ $post->postedBy->name }}</dd>
                <dt>Post status</dt><dd>{{ $post->status === 'department_alerted' ? 'Matching department(s) alerted' : 'No department match' }}</dd>
            </dl>
        </section>
        @if($post->status === \App\Models\FoundPost::STATUS_DEPARTMENT_ALERTED)
            <section class="da-alert-panel">
                <h2>Department alert sent</h2>
                <p>A department has been alerted about a possible match. Coordinators can review the alert in Department Property.</p>
            </section>
        @endif
        <div class="da-actions"><a class="da-btn da-btn-outline" href="{{ route('found-posts.index') }}">Back to Found Items</a></div>
    </main>
</div>
@endsection
