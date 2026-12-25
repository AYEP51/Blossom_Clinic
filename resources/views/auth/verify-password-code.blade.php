@extends('layouts.guest')

@section('title', 'Verify Password Code - Blossom Clinic')

@section('content')
    {{-- Password verification page: user enters 6-digit code before setting a new password. --}}
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Verify Your Email</h1>
                <p class="subtitle">Step 2 of 3 · Enter the 6-digit code for {{ $email }}</p>
            </div>
        </div>

        <a class="auth-home-link" href="{{ route('login') }}"><i data-lucide="arrow-left"></i> Back to Sign In</a>

        <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px;margin-bottom:10px;font-size:.66rem;font-weight:700;text-align:center;">
            <span style="padding:4px;border-radius:999px;background:#ecfdf5;border:1px solid #86efac;color:#166534;">1. Gmail ✓</span>
            <span style="padding:4px;border-radius:999px;background:#e11d74;color:#fff;">2. Code</span>
            <span style="padding:4px;border-radius:999px;background:#fff4f9;border:1px solid #efd5e2;color:#7c5669;">3. Password</span>
        </div>

        @if (session('status'))
            <div class="alert-toast info" style="margin-bottom:12px;">
                <div>
                    <strong>{{ session('status') }}</strong>
                    @if ($localCode)
                        <p class="muted" style="margin:4px 0 0;">Verification code: <strong style="letter-spacing:.12em;color:#7a214b;">{{ $localCode }}</strong></p>
                    @endif
                </div>
            </div>
        @endif

        <form class="form-stack" method="POST" action="{{ route('password.verify.store') }}">
            @csrf
            <div class="field">
                <label for="code">6-Digit Verification Code</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" style="text-align:center;letter-spacing:.26em;font-weight:800;" required autofocus>
                @error('code') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="shield-check"></i> Verify Code</button>
        </form>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:10px;font-size:.76rem;">
            <form method="POST" action="{{ route('password.resend') }}" style="margin:0;">
                @csrf
                <button class="btn btn-secondary btn-compact" type="submit"><i data-lucide="rotate-cw" aria-hidden="true"></i> Resend Code</button>
            </form>
            <a class="text-link" href="{{ route('password.request') }}">Use another Gmail</a>
        </div>
    </main>
@endsection
