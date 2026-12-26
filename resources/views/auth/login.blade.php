@extends('layouts.guest')

@section('title', 'Sign In - Blossom Clinic')

@push('auth_head')
    <link rel="stylesheet" href="{{ asset('css/blossom-login-video.css') }}?v={{ filemtime(public_path('css/blossom-login-video.css')) }}">
@endpush

@section('auth_background')
    <div class="login-bg-scene-layer" aria-hidden="true">
        <img class="login-bg-photo" src="{{ asset('images/blossom-login-video-poster.jpg') }}?v={{ file_exists(public_path('images/blossom-login-video-poster.jpg')) ? filemtime(public_path('images/blossom-login-video-poster.jpg')) : '1' }}" alt="" decoding="async">
        <div class="login-bg-scrim"></div>
        <div class="login-petals-layer">
            @for ($i = 1; $i <= 8; $i++)
                <span class="login-petal is-p{{ $i }}">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2C14.8 4.4 18.2 7.5 18.2 12.2C18.2 16.5 15.3 20.5 12 22C8.7 20.5 5.8 16.5 5.8 12.2C5.8 7.5 9.2 4.4 12 2Z" fill="url(#petalGrad{{ $i }})" opacity="0.88"/>
                        <defs>
                            <linearGradient id="petalGrad{{ $i }}" x1="6" y1="2" x2="18" y2="22" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#ffd9e8"/>
                                <stop offset="1" stop-color="#f28db8"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </span>
            @endfor
        </div>
    </div>
@endsection

@section('content')
    {{-- Login page: user enters Gmail and password to access the correct dashboard. --}}
    <main class="auth-card">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Welcome Back</h1>
                <p class="subtitle">Sign in to continue to Blossom Clinic</p>
                <p class="auth-brand-tagline">Bloom with love, Heal with heart</p>
            </div>
        </div>

        <a class="auth-home-link" href="{{ route('home') }}"><i data-lucide="arrow-left"></i> Back to Blossom Clinic</a>

        @if (session('status'))
            <div class="alert-toast success" style="margin-bottom:16px;">
                <i data-lucide="check-circle-2"></i>
                <strong>{{ session('status') }}</strong>
            </div>
        @endif

        @error('google')
            <div class="alert-toast error" style="margin-bottom:16px;">
                <i data-lucide="circle-alert"></i>
                <strong>{{ $message }}</strong>
            </div>
        @enderror

        <form class="form-stack" method="POST" action="{{ route('login.store') }}">
            @csrf

            <div class="field">
                <label for="email">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="name@example.com" required autofocus>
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

            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="log-in" aria-hidden="true"></i> Sign In</button>

            <p class="auth-switch">Don&apos;t have an account? <a href="{{ route('register') }}">Register</a></p>
        </form>

        <div class="auth-divider"><span>or continue with</span></div>
        <a class="google-signin-button" href="{{ route('auth.google.redirect') }}">
            <span class="google-mark" aria-hidden="true">G</span>
            <span>Continue with Google</span>
            <i data-lucide="arrow-up-right"></i>
        </a>
    </main>
@endsection
