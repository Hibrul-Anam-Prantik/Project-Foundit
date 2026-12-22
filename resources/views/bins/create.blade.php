@extends('layouts.app')

@section('title', 'New Storage Bin - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bins.css') }}">
@endpush

@section('content')
<div class="bin-shell">
    @include('partials.navbar')

    <main class="bin-main bin-main-narrow">
        <a href="{{ route('bins.index') }}" class="bin-back">
            <i class="fas fa-arrow-left"></i> Back to Storage Bins
        </a>

        <div class="bin-header-row">
            <div class="bin-title-block">
                <h1>Add Storage Bin</h1>
                <p>Create a new bin at the security desk.</p>
            </div>
        </div>

        @include('bins._form')
    </main>
</div>
@endsection
