@extends('layouts.guest')

@section('title', 'Reset Password - Blossom Clinic')

@section('content')
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Create New Password</h1>
                <p class="subtitle">Use at least 8 characters</p>
            </div>
        </div>

        <form class="form-stack" method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password">New Password</label>
                <input id="password" name="password" type="password" required>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm New Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required>
            </div>

            <button class="btn btn-primary btn-wide" type="submit">Update Password</button>
        </form>
    </main>
@endsection
