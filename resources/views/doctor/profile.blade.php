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
            <div class="field"><label>Doctor Name (Full Name)</label><input name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required></div>
            <div class="field"><label>Display Name (Website · Letters Only)</label><input name="display_name" value="{{ old('display_name', auth()->user()->display_name) }}" placeholder="e.g. Dr Ilyana" pattern="[A-Za-z]+( [A-Za-z]+)*" title="Letters and spaces only, no numbers or symbols"><small class="field-hint">Top bar &amp; greeting (letters only)</small></div>
            <div class="field"><label>Specialization</label><input name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required></div>
            <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" required></div>
            <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $doctor->email) }}" required></div>
            <div class="field"><label>Room</label><input name="room" value="{{ old('room', $doctor->room) }}" required></div>
        </div>
        <div><button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button></div>
    </form>
    @php $profileFormHtml = ob_get_clean(); @endphp

    @include('partials.profile-settings-shell', ['profileFormHtml' => $profileFormHtml])
@endsection
