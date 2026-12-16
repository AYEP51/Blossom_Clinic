@extends('layouts.app')

@section('title', 'Doctor Profile - Blossom Clinic')
@section('eyebrow', 'Doctor Account')
@section('page_title', 'Edit Profile')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Doctor Profile</h2>
            <a class="btn btn-secondary btn-small" href="{{ route('doctor.dashboard') }}"><i data-lucide="arrow-left"></i> Back</a>
        </div>
        <form class="form-stack" method="POST" action="{{ route('doctor.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.avatar-picker')
            <div class="profile-editor">
                <div class="avatar-preview">
                    @if ($doctor->avatar)
                        <img src="{{ asset($doctor->avatar) }}" alt="{{ $doctor->doctor_name }}">
                    @else
                        <span>{{ collect(explode(' ', $doctor->doctor_name))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('') }}</span>
                    @endif
                </div>
                <div class="field">
                    <label>Profile Picture</label>
                    <input name="avatar" type="file" accept="image/png,image/jpeg,image/webp">
                    @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-grid">
                <div class="field"><label>Doctor Name</label><input name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required></div>
                <div class="field"><label>Specialization</label><input name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required></div>
                <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" required></div>
                <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $doctor->email) }}" required></div>
                <div class="field"><label>Room</label><input name="room" value="{{ old('room', $doctor->room) }}" required></div>
            </div>
            @if ($doctor->user?->google_id)
                <div class="alert-toast info">
                    <i data-lucide="badge-check"></i>
                    <p>This account uses Google sign-in. Password changes are managed from the doctor's Google Account.</p>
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
