@extends('layouts.guest')

@section('title', 'Reset Password - Blossom Clinic')

@section('content')
    {{-- New password page: user sets a new strong password after verifying the 6-digit code. --}}
    <main class="auth-card">
        <div class="brand-lockup is-emblem">
            <img class="blossom-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="Blossom Clinic" width="48" height="48">
            <div>
                <span class="auth-brand-name">Blossom Clinic</span>
                <h1>Create New Password</h1>
                <p class="subtitle">Set a strong new password for your account</p>
            </div>
        </div>

        <a class="auth-home-link" href="{{ route('login') }}"><i data-lucide="arrow-left"></i> Back to Sign In</a>

        @if (session('status'))
            <div class="alert-toast success" style="margin-bottom:12px;">
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        <form class="form-stack" method="POST" action="{{ route('password.update') }}">
            @csrf

            <div class="field">
                <label for="email">Verified Gmail Address</label>
                <input id="email" type="email" value="{{ $email }}" disabled>
            </div>

            <div class="field">
                <label for="password">New Password</label>
                <input id="password" name="password" type="password" placeholder="e.g. Blossom@123" required autofocus>
                <small class="muted">Min 8 characters · letters, number &amp; symbol</small>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm New Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Re-enter new password" required>
            </div>

            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="key-round"></i> Update Password</button>
        </form>
    </main>
@endsection
