@extends('layouts.guest')

@section('title', 'Forgot Password - Blossom Clinic')

@section('content')
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Reset Password</h1>
                <p class="subtitle">Enter your registered email address</p>
            </div>
        </div>

        @if (session('status'))
            <div class="panel" style="margin-bottom:16px;">
                <strong>{{ session('status') }}</strong>
                @if (session('reset_link'))
                    <p class="muted">Development reset link:</p>
                    <a class="text-link" href="{{ session('reset_link') }}">{{ session('reset_link') }}</a>
                @endif
            </div>
        @endif

        <form class="form-stack" method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Enter your email" required autofocus>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <button class="btn btn-primary btn-wide" type="submit">Generate Reset Link</button>
            <p class="auth-switch"><a href="{{ route('login') }}">Back to Sign In</a></p>
        </form>
    </main>
@endsection
