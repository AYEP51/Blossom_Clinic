@extends('layouts.guest')

@section('title', 'Verify Gmail - Blossom Clinic')

@section('content')
<main class="auth-card compact">
    <div class="brand-lockup">
        <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
        <div><h1>Verify your Gmail</h1><p class="subtitle">Enter the six-digit code sent to <strong>{{ $email }}</strong>. Your account has not been created yet.</p></div>
    </div>
    @if (session('status')) <p class="alert-toast success" role="status">{{ session('status') }}</p> @endif
    @error('code') <p class="field-error" role="alert">{{ $message }}</p> @enderror
    <form class="form-stack" method="POST" action="{{ route('register.verify.store') }}">
        @csrf
        <div class="field"><label for="code">Verification code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div>
        <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="shield-check" aria-hidden="true"></i> Verify and create account</button>
    </form>
    <form method="POST" action="{{ route('register.verify.resend') }}">@csrf<button class="btn btn-secondary" type="submit"><i data-lucide="send" aria-hidden="true"></i> Send a new code</button></form>
    <a class="auth-home-link" href="{{ route('register') }}">Change registration details</a>
</main>
@endsection
