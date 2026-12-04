@extends('layouts.app')

@section('title', 'Register Found Item - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/found-items.css') }}">
@endpush

@section('content')
<div class="fi-shell">
    @include('found-items.partials.navbar')

    <main class="fi-main" style="max-width: 860px;">
        <div class="fi-header-row">
            <div class="fi-title-block">
                <h1>Register Found Item</h1>
                <p>Post an item discovered on campus so its owner can claim it.</p>
            </div>
            <a href="{{ route('found-items.index') }}" class="fi-btn fi-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Registry
            </a>
        </div>

        @if ($errors->any())
            <div class="fi-alert fi-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Please correct the highlighted fields below.</span>
            </div>
        @endif

        <div class="fi-panel">
            <form method="POST" action="{{ route('found-items.store') }}" enctype="multipart/form-data">
                @csrf

                @include('found-items.partials.form', [
                    'categories' => $categories,
                    'conditions' => $conditions,
                    'locations' => $locations,
                    'lostReports' => $lostReports,
                ])

                <div class="fi-form-footer">
                    <a href="{{ route('found-items.index') }}" class="fi-btn fi-btn-outline">Cancel</a>
                    <button type="submit" class="fi-btn fi-btn-success">
                        <i class="fas fa-check"></i> Register Found Item
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
