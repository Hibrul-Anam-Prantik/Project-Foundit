@extends('layouts.app')

@section('title', 'Sign up | FoundIT')

@section('content')
<div id="login-page">
    <div class="login-container">
        <div class="login-logo"><h1>Found🔎t</h1></div>
        <h2>Create a student account</h2>
        <p>Use your university email to sign up.</p>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="input-group">
                <label for="name">Full name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="150" required autofocus>
                @error('name') <small role="alert" style="color:#991b1b">{{ $message }}</small> @enderror
            </div>
            <div class="input-group">
                <label for="email">University email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
                @error('email') <small role="alert" style="color:#991b1b">{{ $message }}</small> @enderror
            </div>
            <div class="input-group">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="At least 8 characters" required>
                @error('password') <small role="alert" style="color:#991b1b">{{ $message }}</small> @enderror
            </div>
            <div class="input-group">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button class="submit-btn" style="width:100%; margin-bottom:1.5rem" type="submit">Create account</button>
        </form>
        Already have an account? <a href="{{ route('login') }}">Log in</a>
    </div>
</div>
@endsection
