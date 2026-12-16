@extends('layouts.app')

@section('title', 'Profile - Blossom Clinic')
@section('eyebrow', 'Patient Account')
@section('page_title', 'Edit Profile')

@section('content')
    {{-- Patient profile page: patient updates personal details, password, and photo. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>Patient Profile</h2>
            <a class="btn btn-secondary btn-small" href="{{ route('patient.dashboard') }}"><i data-lucide="arrow-left"></i> Back</a>
        </div>
        <form class="form-stack" method="POST" action="{{ route('patient.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.avatar-picker')
            <div class="profile-editor">
                <div class="avatar-preview">
                    @if ($patient->avatar)
                        <img src="{{ asset($patient->avatar) }}" alt="{{ $patient->patient_name }}">
                    @else
                        <span>{{ collect(explode(' ', $patient->patient_name))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('') }}</span>
                    @endif
                </div>
                <div class="field">
                    <label>Profile Picture</label>
                    <input name="avatar" type="file" accept="image/png,image/jpeg,image/webp">
                    @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-grid">
                <div class="field"><label>Full Name</label><input name="patient_name" value="{{ old('patient_name', $patient->patient_name) }}" required></div>
                <div class="field"><label>IC Number</label><input name="ic_number" value="{{ old('ic_number', $patient->ic_number) }}" required></div>
                <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $patient->phone_number) }}" required></div>
                <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $patient->email) }}" required></div>
                <div class="field">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="Male" @selected(old('gender', $patient->gender) === 'Male')>Male</option>
                        <option value="Female" @selected(old('gender', $patient->gender) === 'Female')>Female</option>
                        <option value="Other" @selected(old('gender', $patient->gender) === 'Other')>Other</option>
                    </select>
                </div>
                <div class="field"><label>Date of Birth</label><input name="date_of_birth" type="date" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}"></div>
                <div class="field full"><label>Address</label><input name="address" value="{{ old('address', $patient->address) }}"></div>
            </div>

            @if ($patient->user?->google_id)
                <div class="alert-toast info">
                    <i data-lucide="badge-check"></i>
                    <p>This account uses Google sign-in. Password changes are managed from the patient's Google Account.</p>
                </div>
            @else
                <div class="section-divider"></div>
                <div class="panel-title">
                    <h2>Security Settings</h2>
                </div>
                <div class="form-grid">
                    <div class="field"><label>Current Password</label><input name="current_password" type="password" autocomplete="current-password"></div>
                    <div class="field"><label>New Password</label><input name="password" type="password" autocomplete="new-password"></div>
                    <div class="field"><label>Confirm New Password</label><input name="password_confirmation" type="password" autocomplete="new-password"></div>
                </div>
            @endif
            <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button>
        </form>
    </section>
    @include('partials.profile-account-extras')
@endsection
