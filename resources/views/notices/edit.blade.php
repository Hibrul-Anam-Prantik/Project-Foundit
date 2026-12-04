@extends('layouts.app')

@section('title', 'Edit Notice - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/notices.css') }}">
@endpush

@section('content')
<div class="nt-shell">
    @include('partials.navbar')

    <main class="nt-main nt-main-narrow">
        <div class="nt-header-row">
            <div class="nt-title-block">
                <h1>Edit Notice</h1>
                <p>Update the announcement shown on the campus notice board.</p>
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
            <form method="POST" action="{{ route('notices.update', $notice) }}">
                @csrf
                @method('PUT')

                @include('notices.partials.form', ['notice' => $notice])

                <div class="nt-form-footer">
                    <a href="{{ route('notices.index') }}" class="nt-btn nt-btn-outline">Cancel</a>
                    <button type="submit" class="nt-btn nt-btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
