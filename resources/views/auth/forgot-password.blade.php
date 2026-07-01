@extends('layouts.guest')

@section('title', 'Forgot Password - Blossom Clinic')

@section('content')
    {{-- Forgot password page: user submits registered Gmail to receive reset code. --}}
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Reset Password</h1>
                <p class="subtitle">Enter your registered email address</p>
            </div>
        </div>

        @if (session('status'))
            <div class="alert-toast info" style="margin-bottom:16px;">
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        <form class="form-stack" method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="BlossomClinic@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example haziq@gmail.com" required autofocus>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="mail-check"></i> Send Verification Code</button>
            <p class="auth-switch"><a href="{{ route('login') }}">Back to Sign In</a></p>
        </form>
    </main>
@endsection
