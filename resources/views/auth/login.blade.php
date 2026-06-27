@extends('layouts.guest')

@section('title', 'Sign In - Blossom Clinic')

@section('content')
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Welcome Back</h1>
                <p class="subtitle">Sign in to continue to Blossom Clinic</p>
            </div>
        </div>

        @if (session('status'))
            <div class="alert-toast success" style="margin-bottom:16px;">
                <i data-lucide="check-circle-2"></i>
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        <form class="form-stack" method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="haziq@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$" title="Please insert email using correct format, for example haziq@gmail.com" required autofocus>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" placeholder="Enter your password" required>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-row">
                <label class="checkbox-row">
                    <input type="checkbox" name="remember" value="1">
                    <span>Remember me</span>
                </label>
                <a class="text-link" href="{{ route('password.request') }}">Forgot Password?</a>
            </div>

            <button class="btn btn-primary btn-wide" type="submit">Sign In</button>

            <div class="divider">or</div>
            <a class="btn btn-secondary btn-wide" href="{{ route('google.redirect') }}"><i data-lucide="badge-check"></i> Continue with Google</a>

            <p class="auth-switch">Don&apos;t have an account? <a href="{{ route('register') }}">Register</a></p>
        </form>
    </main>
@endsection
