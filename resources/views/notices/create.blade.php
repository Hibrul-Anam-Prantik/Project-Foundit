@extends('layouts.app')

@section('title', 'Post Notice - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/notices.css') }}">
@endpush

@section('content')
<div class="nt-shell">
    @include('partials.navbar')

    <main class="nt-main nt-main-narrow">
        <div class="nt-header-row">
            <div class="nt-title-block">
                <h1>Post a Notice</h1>
                <p>Publish an urgent update to the campus notice board.</p>
            </div>
            <a href="{{ route('notices.index') }}" class="nt-btn nt-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Board
            </a>
        </div>

        @if ($errors->any())
            <div class="nt-alert nt-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Please correct the highlighted fields below.</span>
            </div>
        @endif

        <div class="nt-panel">
            <form method="POST" action="{{ route('notices.store') }}">
                @csrf

                @include('notices.partials.form')

                <div class="nt-form-footer">
                    <a href="{{ route('notices.index') }}" class="nt-btn nt-btn-outline">Cancel</a>
                    <button type="submit" class="nt-btn nt-btn-accent">
                        <i class="fas fa-bullhorn"></i> Publish Notice
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
