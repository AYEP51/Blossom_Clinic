@extends('layouts.guest')

@section('title', 'Register - Blossom Clinic')

@section('content')
    {{-- Register page: patient creates an account or completes verified Google sign-up. --}}
    <main class="auth-card compact">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>{{ $googleSignup ? 'Complete your patient profile' : 'Create an Account' }}</h1>
                <p class="subtitle">{{ $googleSignup ? 'Add the details your care team needs to finish creating your account.' : 'Enter a Gmail address you can access. We will send a code before creating your account.' }}</p>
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

        <form class="form-stack" method="POST" action="{{ route('register.store') }}">
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label for="name">Full Name (as per IC)</label>
                    <input id="name" name="name" value="{{ old('name', $googleSignup['name'] ?? '') }}" placeholder="e.g. Ahmad Amirul bin Ismail" title="Enter your full name as on IC using letters and spaces only" required>
                    <small class="muted">Format: Full name as on IC (letters &amp; spaces only)</small>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="ic_number">IC Number (MyKad)</label>
                    <input id="ic_number" name="ic_number" value="{{ old('ic_number') }}" placeholder="e.g. 990514-10-5432" inputmode="numeric" pattern="\d{6}-\d{2}-\d{4}" maxlength="14" title="Format: XXXXXX-XX-XXXX (12-digit MyKad)" required>
                    <small class="muted">Format: XXXXXX-XX-XXXX (auto-formatted)</small>
                    @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="phone_number">Phone Number</label>
                    <input id="phone_number" name="phone_number" value="{{ old('phone_number') }}" placeholder="e.g. 012-3456789" inputmode="tel" pattern="01[0-9]-\d{7,8}" maxlength="12" title="Format: 01X-XXXXXXX or 01X-XXXXXXXX" required>
                    <small class="muted">Format: 01X-XXXXXXX (auto-formatted)</small>
                    @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="email">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $googleSignup['email'] ?? '') }}" placeholder="e.g. ahmad@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example ahmad@gmail.com" @if($googleSignup) readonly @endif required>
                    <small class="muted">Format: name@gmail.com</small>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                @unless($googleSignup)
                    <div class="field">
                        <label for="password">Create a Blossom Clinic password</label>
                        <input id="password" name="password" type="password" placeholder="Example: Blossom@123" pattern="^(?=.*[A-Za-z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$" title="Password must be at least 8 characters and include alphabet letters, one number, and one symbol" required>
                        <small class="muted">Create a new password for this clinic. Never enter your Gmail password here.</small>
                        @error('password') <span class="field-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirm Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Confirm Password" required>
                    </div>
                @else
                    <div class="google-profile-note field full"><i data-lucide="shield-check"></i><span>Your verified Google account will be used for future sign-ins. You do not need to create a second password.</span></div>
                @endunless

                <div class="field">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" required>
                        <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Female</option>
                        <option value="Other" @selected(old('gender') === 'Other')>Other</option>
                    </select>
                    @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="date_of_birth">Date of Birth</label>
                    <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}">
                    @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field full">
                    <label for="address">Residential Address</label>
                    <input id="address" name="address" value="{{ old('address') }}" placeholder="e.g. No. 12, Jalan Bunga Raya 3, 43000 Kajang, Selangor" minlength="10" maxlength="255">
                    <small class="muted">Format: No/Unit, Street, Postcode, City, State</small>
                    @error('address') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="user-plus"></i> {{ $googleSignup ? 'Create Patient Account' : 'Sign Up' }}</button>

            <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log In</a></p>
        </form>
    </main>
@endsection
