@extends('layouts.app')

@section('title', 'Edit Bounty Pledge - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/bounties.css') }}">
@endpush

@section('content')
<div class="bp-shell">
    @include('bounties.partials.navbar')

    <main class="bp-main" style="max-width: 780px;">
        <div class="bp-header-row">
            <div class="bp-title-block">
                <h1>Edit Bounty Pledge #{{ $pledge->id }}</h1>
                <p>Update the reward amount, note, or pledge status.</p>
            </div>
            <a href="{{ route('bounties.show', $pledge) }}" class="bp-btn bp-btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Pledge
            </a>
        </div>

        @if ($errors->any())
            <div class="bp-alert bp-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="bp-panel">
            <form method="POST" action="{{ route('bounties.update', $pledge) }}">
                @csrf
                @method('PUT')

                @include('bounties.partials.form', [
                    'pledge' => $pledge,
                    'statuses' => $statuses,
                ])

                <div class="bp-form-footer">
                    <a href="{{ route('bounties.show', $pledge) }}" class="bp-btn bp-btn-outline">Cancel</a>
                    <button type="submit" class="bp-btn bp-btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
