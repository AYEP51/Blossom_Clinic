@extends('layouts.guest')

@section('title', 'Verify Password Code - Blossom Clinic')

@section('content')
    {{-- Password verification page: user enters 6-digit code before new password. --}}
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Verify Your Email</h1>
                <p class="subtitle">Enter the 6-digit code for {{ $email }}</p>
            </div>
        </div>

        @if (session('status'))
            <div class="alert-toast info" style="margin-bottom:16px;">
                <strong>{{ session('status') }}</strong>
                @if ($localCode)
                    <p class="muted">Local code for this reset: <strong>{{ $localCode }}</strong></p>
                @endif
            </div>
        @endif

        <!-- Local reset form: code is generated from SQL reset tokens and shown only in this session. -->
        <form class="form-stack" method="POST" action="{{ route('password.verify.store') }}">
            @csrf
            <div class="field">
                <label for="code">Verification Code</label>
                <input id="code" name="code" inputmode="numeric" maxlength="6" placeholder="000000" required autofocus>
                @error('code') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="shield-check"></i> Verify Code</button>
            <p class="auth-switch"><a href="{{ route('password.request') }}">Use another email</a></p>
        </form>
    </main>
@endsection
