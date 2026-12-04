@extends('layouts.app')

@section('title', 'Submit Claim - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/claims.css') }}">
@endpush

@section('content')
<div class="cl-shell">
    @include('claims.partials.navbar')

    <main class="cl-main" style="max-width: 820px;">
        <div class="cl-header-row">
            <div class="cl-title-block">
                <h1>Submit Ownership Claim</h1>
                <p>Provide detailed proof of ownership so campus security can verify your claim.</p>
            </div>
            <a href="{{ route('claims.index') }}" class="cl-btn cl-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Claims
            </a>
        </div>

        @if ($errors->any())
            <div class="cl-alert cl-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @if ($availableItems->isEmpty())
            <div class="cl-empty">
                <i class="fas fa-box-open"></i>
                <h3>No found items are currently available to claim</h3>
                <p style="margin-bottom:1rem;">Check back later or submit a Lost Item Report if you haven't already.</p>
                <a href="{{ route('found-items.index') }}" class="cl-btn cl-btn-primary">Browse Found Items</a>
            </div>
        @else
            <div class="cl-panel">
                <form method="POST" action="{{ route('claims.store') }}" enctype="multipart/form-data">
                    @csrf

                    @include('claims.partials.form', [
                        'selectedItem' => $selectedItem,
                        'availableItems' => $availableItems,
                    ])

                    <div class="cl-form-footer">
                        <a href="{{ route('claims.index') }}" class="cl-btn cl-btn-outline">Cancel</a>
                        <button type="submit" class="cl-btn cl-btn-success">
                            <i class="fas fa-paper-plane"></i> Submit Claim Request
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </main>
</div>
@endsection
