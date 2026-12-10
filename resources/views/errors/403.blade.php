@extends('layouts.app')

@section('title', 'Access Denied - FoundIT')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/errors.css') }}">
@endpush

@section('content')
<div class="err-shell">
    <div class="err-card">
        <div class="err-icon">
            <i class="fas fa-lock"></i>
        </div>

        <h1>Access denied</h1>
        <p>{{ $exception->getMessage() ?: 'You do not have permission to open this page.' }}</p>

        @auth
            <p class="err-user">
                Signed in as <strong>{{ auth()->user()->name }}</strong>
                ({{ ucfirst(auth()->user()->role) }})
            </p>

            <div class="err-actions">
                <a href="{{ url('/') }}" class="err-btn err-btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Home
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="err-btn err-btn-outline">
                        <i class="fas fa-sign-out-alt"></i> Log out
                    </button>
                </form>
            </div>
        @else
            <div class="err-actions">
                <a href="{{ route('login') }}" class="err-btn err-btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Go to Login
                </a>
            </div>
        @endauth
    </div>
</div>
@endsection
