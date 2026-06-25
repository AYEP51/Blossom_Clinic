@extends('layouts.guest')

@section('title', 'Register - Blossom Clinic')

@section('content')
    <main class="auth-card compact">
        <div class="brand-lockup">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            <div>
                <h1>Create an Account</h1>
                <p class="subtitle">Fill in your details to get started</p>
            </div>
        </div>

        <form class="form-stack" method="POST" action="{{ route('register.store') }}">
            @csrf

            <div class="form-grid">
                <div class="field">
                    <label for="name">Full Name</label>
                    <input id="name" name="name" value="{{ old('name') }}" placeholder="Full Name" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="ic_number">IC Number</label>
                    <input id="ic_number" name="ic_number" value="{{ old('ic_number') }}" placeholder="IC Number" required>
                    @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="phone_number">Phone Number</label>
                    <input id="phone_number" name="phone_number" value="{{ old('phone_number') }}" placeholder="Phone Number" required>
                    @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="email">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="Email Address" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password">Create Password</label>
                    <input id="password" name="password" type="password" placeholder="Create Password" required>
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Confirm Password" required>
                </div>

                <div class="field">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" required>
                        <option value="Male" @selected(old('gender') === 'Male')>Male</option>
                        <option value="Female" @selected(old('gender') === 'Female')>Female</option>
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

            <button class="btn btn-primary btn-wide" type="submit">Sign Up</button>

            <div class="divider">or</div>
            <a class="btn btn-secondary btn-wide" href="{{ route('login') }}">Scan Clinic QR-Code</a>
            <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log In</a></p>
        </form>
    </main>
@endsection
