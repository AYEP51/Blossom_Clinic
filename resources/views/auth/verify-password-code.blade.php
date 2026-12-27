@extends('layouts.guest')

@section('title', 'Verify Password Code - Blossom Clinic')

@section('content')
    {{-- Password verification page: user enters 6-digit code before setting a new password. --}}
    <main class="auth-card">
        <div class="brand-lockup is-emblem">
            <img class="blossom-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="Blossom Clinic" width="48" height="48">
            <div>
                <span class="auth-brand-name">Blossom Clinic</span>
                <h1>Verify Your Email</h1>
                <p class="subtitle">Enter the 6-digit code sent to {{ $email }}</p>
            </div>
        </div>

        <a class="auth-home-link" href="{{ route('login') }}"><i data-lucide="arrow-left"></i> Back to Sign In</a>

        @if (session('status'))
            <div class="alert-toast info" style="margin-bottom:12px;">
                <strong>{{ session('status') }}</strong>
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
