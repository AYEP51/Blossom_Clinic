@extends('layouts.app')

@section('title', 'Profile & Settings - Blossom Clinic')
@section('eyebrow', 'Patient Account')
@section('page_title', 'Account & Settings')

@section('content')
    @php ob_start(); @endphp
    <form class="form-stack profile-form-compact" method="POST" action="{{ route('patient.profile.update') }}" enctype="multipart/form-data">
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
        <div class="form-grid profile-form-grid">
            <div class="field"><label>Full Name (as per IC)</label><input name="patient_name" value="{{ old('patient_name', $patient->patient_name) }}" required></div>
            <div class="field"><label>Display Name (Website · Letters Only)</label><input name="display_name" value="{{ old('display_name', auth()->user()->display_name) }}" placeholder="e.g. Sarah" pattern="[A-Za-z]+( [A-Za-z]+)*" title="Letters and spaces only, no numbers or symbols"><small class="field-hint">Top bar &amp; greeting (letters only)</small></div>
            <div class="field"><label>IC Number</label><input name="ic_number" value="{{ old('ic_number', $patient->ic_number) }}" placeholder="e.g. 990514-10-5432" required></div>
            <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $patient->phone_number) }}" placeholder="e.g. 012-3456789" required></div>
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
        <div><button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button></div>
    </form>
    @php $profileFormHtml = ob_get_clean(); @endphp

    @include('partials.profile-settings-shell', ['profileFormHtml' => $profileFormHtml])
@endsection
