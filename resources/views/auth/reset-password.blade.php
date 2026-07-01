@extends('layouts.guest')

@section('title', 'Reset Password - Blossom Clinic')

@section('content')
    {{-- New password page: user saves a new strong password after verification. --}}
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Create New Password</h1>
                <p class="subtitle">Use at least 8 characters</p>
            </div>
        </div>

        @if (session('status'))
            <div class="alert-toast success" style="margin-bottom:16px;">
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        <form class="form-stack" method="POST" action="{{ route('password.update') }}">
            @csrf

            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" type="email" value="{{ $email }}" disabled>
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

            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="key-round"></i> Update Password</button>
        </form>
    </main>
@endsection
