@extends('layouts.app')

@section('title', 'Edit ' . $bin->code . ' - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bins.css') }}">
@endpush

@section('content')
<div class="bin-shell">
    @include('partials.navbar')

    <main class="bin-main bin-main-narrow">
        <a href="{{ route('bins.show', $bin) }}" class="bin-back">
            <i class="fas fa-arrow-left"></i> Back to {{ $bin->code }}
        </a>

        <div class="bin-header-row">
            <div class="bin-title-block">
                <h1>Edit Storage Bin</h1>
                <p>Rename the bin or change how many items it can hold.</p>
            </div>
        </div>

        @include('bins._form')
    </main>
</div>
@endsection
