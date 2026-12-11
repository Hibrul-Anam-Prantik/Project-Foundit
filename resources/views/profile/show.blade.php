@extends('layouts.app')

@section('title', 'My Profile - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/profile.css') }}">
@endpush

@section('content')
<div class="pr-shell">
    @include('profile.partials.navbar')

    <main class="pr-main">
        <div class="pr-header-row">
            <div class="pr-title-block">
                <h1>Student Profile &amp; Contact Details</h1>
                <p>Keep your contact information up to date for item recovery and security verification.</p>
            </div>
        </div>

        <nav class="pr-tabs" aria-label="Profile sections">
            <a href="{{ route('profile.show') }}" class="pr-tab is-active">
                <i class="fas fa-user"></i> Contact Details
            </a>
            <a href="{{ route('profile.history') }}" class="pr-tab">
                <i class="fas fa-history"></i> Lost &amp; Found History
            </a>
            <a href="{{ route('profile.notifications') }}" class="pr-tab">
                <i class="fas fa-bell"></i> Notification Preferences
            </a>
        </nav>

        @if (session('status_message'))
            <div class="pr-alert pr-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('status_message') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="pr-alert pr-alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <div class="pr-panel">
            <h2>Account &amp; Contact Information</h2>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                <div class="pr-form-grid">
                    <div class="pr-field">
                        <label for="name">Full Name <span style="color:#dc2626;">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="150">
                        @error('name') <div class="pr-field-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="pr-field">
                        <label for="email">University Email</label>
                        <input type="email" id="email" value="{{ $user->email }}" disabled>
                    </div>

                    <div class="pr-field">
                        <label for="student_id">Student ID</label>
                        <input type="text" id="student_id" name="student_id" value="{{ old('student_id', $user->student_id) }}" maxlength="30" placeholder="e.g., 22101042">
                        @error('student_id') <div class="pr-field-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="pr-field">
                        <label for="department">Department</label>
                        <input type="text" id="department" name="department" value="{{ old('department', $user->department) }}" maxlength="100" placeholder="e.g., CSE">
                        @error('department') <div class="pr-field-error">{{ $message }}</div> @enderror
                    </div>

                    <div class="pr-field pr-field-full">
                        <label for="phone">Phone Number</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" placeholder="e.g., 017XXXXXXXX">
                        @error('phone') <div class="pr-field-error">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div style="margin-top:1.5rem; display:flex; justify-content:flex-end;">
                    <button type="submit" class="pr-btn pr-btn-primary">
                        <i class="fas fa-save"></i> Save Contact Details
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection
