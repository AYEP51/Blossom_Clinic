@extends('layouts.app')

@section('title', 'Profile - Blossom Clinic')
@section('eyebrow', 'Patient Account')
@section('page_title', 'Edit Profile')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Patient Profile</h2>
            <span class="status-pill success">Active</span>
        </div>
        <form class="form-stack" method="POST" action="{{ route('patient.profile.update') }}">
            @csrf
            @method('PUT')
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
                    </select>
                </div>
                <div class="field"><label>Date of Birth</label><input name="date_of_birth" type="date" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}"></div>
                <div class="field full"><label>Address</label><input name="address" value="{{ old('address', $patient->address) }}"></div>
            </div>
            <button class="btn btn-primary" type="submit">Save Profile</button>
        </form>
    </section>
@endsection
