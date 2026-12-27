@extends('layouts.guest')

@section('title', 'Forgot Password - Blossom Clinic')

@section('content')
    {{-- Forgot password page: validates genuine registered Google Gmail before sending 6-digit code. --}}
    <main class="auth-card">
        <div class="brand-lockup is-emblem">
            <img class="blossom-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="Blossom Clinic" width="48" height="48">
            <div>
                <span class="auth-brand-name">Blossom Clinic</span>
                <h1>Reset Password</h1>
                <p class="subtitle">Enter your registered Google Gmail address</p>
            </div>
        </div>

        <a class="auth-home-link" href="{{ route('login') }}"><i data-lucide="arrow-left"></i> Back to Sign In</a>

        @if (session('status'))
            <div class="alert-toast info" style="margin-bottom:12px;">
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        <div class="alert-toast error" id="forgot-email-alert" role="alert" style="margin-bottom:12px;" @if(!$errors->has('email')) hidden @endif>
            <i data-lucide="circle-alert" aria-hidden="true"></i>
            <strong id="forgot-email-alert-text">{{ $errors->first('email') }}</strong>
        </div>

        <form class="form-stack" id="forgot-password-form" method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf
            <div class="field">
                <label for="email">Registered Gmail Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="e.g. name@gmail.com" autocomplete="email" required autofocus>
                <small class="muted">Only genuine registered Google Gmail (@gmail.com) accounts can reset password.</small>
            </div>
            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="mail-check"></i> Send Verification Code</button>
        </form>
    </main>

    <script>
        (() => {
            const form = document.getElementById('forgot-password-form');
            const emailInput = document.getElementById('email');
            const alertBox = document.getElementById('forgot-email-alert');
            const alertText = document.getElementById('forgot-email-alert-text');
            const gmailRegex = /^[A-Za-z0-9._%+\-]+@gmail\.com$/i;

            form?.addEventListener('submit', (event) => {
                const value = (emailInput?.value || '').trim().toLowerCase();
                if (!value || !gmailRegex.test(value)) {
                    event.preventDefault();
                    if (alertText) {
                        alertText.textContent = 'This email is not a valid Google Gmail address (@gmail.com) and is not registered with Blossom Clinic. Password reset cannot proceed.';
                    }
                    if (alertBox) alertBox.hidden = false;
                    emailInput?.focus();
                }
            });
        })();
    </script>
@endsection
