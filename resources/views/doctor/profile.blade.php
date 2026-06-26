@extends('layouts.app')

@section('title', 'Doctor Profile - Blossom Clinic')
@section('eyebrow', 'Doctor Account')
@section('page_title', 'Edit Profile')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Doctor Profile</h2>
            <span class="status-pill success">{{ $doctor->room }}</span>
        </div>
        <form class="form-stack" method="POST" action="{{ route('doctor.profile.update') }}">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field"><label>Doctor Name</label><input name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required></div>
                <div class="field"><label>Specialization</label><input name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required></div>
                <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" required></div>
                <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $doctor->email) }}" required></div>
                <div class="field"><label>Room</label><input name="room" value="{{ old('room', $doctor->room) }}" required></div>
            </div>
            <button class="btn btn-primary" type="submit">Save Profile</button>
        </form>
    </section>
@endsection
