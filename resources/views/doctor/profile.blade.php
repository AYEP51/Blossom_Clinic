@extends('layouts.app')

@section('title', 'Doctor Profile & Settings - Blossom Clinic')
@section('eyebrow', 'Doctor Account')
@section('page_title', 'Account & Settings')

@section('content')
    @php ob_start(); @endphp
    <form class="form-stack profile-form-compact" method="POST" action="{{ route('doctor.profile.update') }}" enctype="multipart/form-data">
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
        <div class="form-grid profile-form-grid">
            <div class="field"><label>Full Name (as per IC)</label><input name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required></div>
            <div class="field"><label>Display Name (Website · Letters Only)</label><input name="display_name" value="{{ old('display_name', auth()->user()->display_name) }}" placeholder="e.g. Dr Ilyana" pattern="[A-Za-z]+( [A-Za-z]+)*" title="Letters and spaces only, no numbers or symbols"><small class="field-hint">Top bar &amp; greeting (letters only)</small></div>
            <div class="field"><label>IC Number</label><input name="ic_number" value="{{ old('ic_number', $doctor->ic_number) }}" placeholder="e.g. 900514-10-5432" maxlength="14"></div>
            <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" placeholder="e.g. 012-3456789" required></div>
            <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $doctor->email) }}" required></div>
            <div class="field">
                <label>Gender</label>
                <select name="gender">
                    <option value="">Select gender</option>
                    <option value="Male" @selected(old('gender', $doctor->gender) === 'Male')>Male</option>
                    <option value="Female" @selected(old('gender', $doctor->gender) === 'Female')>Female</option>
                    <option value="Other" @selected(old('gender', $doctor->gender) === 'Other')>Other</option>
                </select>
            </div>
            <div class="field"><label>Date of Birth</label><input name="date_of_birth" type="date" value="{{ old('date_of_birth', $doctor->date_of_birth?->format('Y-m-d')) }}"></div>
            <div class="field"><label>Specialization</label><input name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required></div>
            <div class="field"><label>Room</label><input name="room" value="{{ old('room', $doctor->room) }}" required></div>
            <div class="field full"><label>Address</label><input name="address" value="{{ old('address', $doctor->address) }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor"></div>
        </div>
        <div><button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button></div>
    </form>
    @php $profileFormHtml = ob_get_clean(); @endphp

    @include('partials.profile-settings-shell', ['profileFormHtml' => $profileFormHtml])
@endsection
