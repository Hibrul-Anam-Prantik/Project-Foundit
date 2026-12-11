@extends('layouts.app')

@section('title', 'Notification Preferences - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/profile.css') }}">
@endpush

@section('content')
<div class="pr-shell">
    @include('profile.partials.navbar')

    <main class="pr-main">
        <div class="pr-header-row">
            <div class="pr-title-block">
                <h1>Notification Preferences</h1>
                <p>Choose which email alerts FoundIT sends to <strong>{{ $user->email }}</strong>.</p>
            </div>
        </div>

        <nav class="pr-tabs" aria-label="Profile sections">
            <a href="{{ route('profile.show') }}" class="pr-tab">
                <i class="fas fa-user"></i> Contact Details
            </a>
            <a href="{{ route('profile.history') }}" class="pr-tab">
                <i class="fas fa-history"></i> Lost &amp; Found History
            </a>
            <a href="{{ route('profile.notifications') }}" class="pr-tab is-active">
                <i class="fas fa-bell"></i> Notification Preferences
            </a>
        </nav>

        @if (session('status_message'))
            <div class="pr-alert pr-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        <div class="pr-panel">
            <h2>Email Alert Settings</h2>
            <form method="POST" action="{{ route('profile.notifications.update') }}">
                @csrf
                @method('PUT')

                <label class="pr-toggle-card">
                    <input
                        type="checkbox"
                        name="email_on_match"
                        value="1"
                        @checked(old('email_on_match', $preferences->email_on_match))
                    >
                    <div>
                        <strong style="display:block; color:#111827;">Email me when a potential match is found</strong>
                        <span style="font-size:0.88rem; color:#6b7280;">
                            Receive an instant email alert when a found item matches one of your lost reports.
                        </span>
                    </div>
                </label>

                <label class="pr-toggle-card">
                    <input
                        type="checkbox"
                        name="email_on_claim_update"
                        value="1"
                        @checked(old('email_on_claim_update', $preferences->email_on_claim_update))
                    >
                    <div>
                        <strong style="display:block; color:#111827;">Email me on claim status updates</strong>
                        <span style="font-size:0.88rem; color:#6b7280;">
                            Receive an email whenever campus security approves or rejects your ownership claim.
                        </span>
                    </div>
                </label>

                <div style="margin-top:1.5rem; display:flex; justify-content:flex-end;">
                    <button type="submit" class="pr-btn pr-btn-primary">
                        <i class="fas fa-save"></i> Save Preferences
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
