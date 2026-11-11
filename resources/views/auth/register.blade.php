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
                    <label for="name">Full Name</label>
                    <input id="name" name="name" value="{{ old('name', $googleSignup['name'] ?? '') }}" placeholder="Nur Aisyah" title="Enter your full name using letters and spaces, without numbers" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="ic_number">IC Number</label>
                    <input id="ic_number" name="ic_number" value="{{ old('ic_number') }}" placeholder="010203101234" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" title="Enter 12 IC digits without hyphens" required>
                    @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="phone_number">Phone Number</label>
                    <input id="phone_number" name="phone_number" value="{{ old('phone_number') }}" placeholder="0123456789" inputmode="numeric" pattern="01[0-9]{8,9}" maxlength="11" title="Enter a Malaysian mobile number using digits only" required>
                    @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="email">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $googleSignup['email'] ?? '') }}" placeholder="haziq@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example haziq@gmail.com" @if($googleSignup) readonly @endif required>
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
                    <label for="address">Address</label>
                    <input id="address" name="address" value="{{ old('address') }}" placeholder="Address">
                    @error('address') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="user-plus"></i> {{ $googleSignup ? 'Create Patient Account' : 'Sign Up' }}</button>

            <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log In</a></p>
        </form>
    </main>
@endsection
