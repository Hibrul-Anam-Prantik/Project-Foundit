@extends('layouts.app')
@section('title', 'Found Items - FoundIT')
@push('styles')<link rel="stylesheet" href="{{ asset('css/modules/department-assets.css') }}">@endpush
@section('content')
<div class="da-shell">
    @include('partials.navbar')
    <main class="da-main">
        <div class="da-header">
            <div><h1>Found Items</h1><p>Post found property. Matching missing university assets alert their department directly.</p></div>
            <a class="da-btn da-btn-primary" href="{{ route('found-posts.create') }}">Post Found Item</a>
        </div>
        @if($posts->isEmpty())
            <div class="da-empty"><h2>No found items posted</h2></div>
        @else
            <section class="da-grid">
                @foreach($posts as $post)
                    <article class="da-card">
                        <div class="da-card-head"><span>{{ $post->category }}</span><span class="da-status da-status-{{ $post->status }}">{{ $post->status === 'department_alerted' ? 'Department alerted' : 'Open' }}</span></div>
                        <h2>{{ $post->item_name }}</h2>
                        <p>Found at {{ $post->location }} on {{ $post->found_date->format('M d, Y') }}</p>
                        <p>{{ $post->department_matches_count }} department match(es)</p>
                        <a class="da-btn da-btn-outline" href="{{ route('found-posts.show', $post) }}">View post</a>
                    </article>
                @endforeach
            </section>
            {{ $posts->links() }}
        @endif
    </main>
</div>
@endsection
