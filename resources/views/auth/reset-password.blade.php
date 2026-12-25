@extends('layouts.guest')

@section('title', 'Reset Password - Blossom Clinic')

@section('content')
    {{-- New password page: user sets a new strong password after verifying the 6-digit code. --}}
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Create New Password</h1>
                <p class="subtitle">Step 3 of 3 · Set a strong new password</p>
            </div>
        </div>

        <a class="auth-home-link" href="{{ route('login') }}"><i data-lucide="arrow-left"></i> Back to Sign In</a>

        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px;margin-bottom:10px;font-size:.66rem;font-weight:700;text-align:center;">
            <span style="padding:4px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#166534;">1. Gmail ✓</span>
            <span style="padding:4px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#166534;">2. Code ✓</span>
            <span style="padding:4px;border-radius:999px;background:#e11d74;color:#fff;">3. Password</span>
        </div>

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
