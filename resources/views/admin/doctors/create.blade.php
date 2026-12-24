@extends('layouts.app')

@section('title', 'Create Doctor - Blossom Clinic')
@section('eyebrow', 'Admin / Doctor Account')
@section('page_title', 'Create Doctor')

@section('content')
    {{-- Create doctor page: admin registers a new doctor account into database. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>New Doctor Account</h2>
            <a class="btn btn-secondary btn-small" href="{{ route('admin.doctors.index') }}"><i data-lucide="arrow-left"></i> Back</a>
        </div>

        <!-- Admin create-doctor form: creates the doctor login and room assignment in one submission. -->
        <form class="form-grid" method="POST" action="{{ route('admin.doctors.store') }}">
            @csrf
            <div class="field">
                <label>Doctor Name</label>
                <input name="doctor_name" value="{{ old('doctor_name') }}" placeholder="Dr. Aina Zahra" required>
                @error('doctor_name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Specialization</label>
                <input name="specialization" value="{{ old('specialization') }}" placeholder="General Practitioner" required>
                @error('specialization') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Room</label>
                <input name="room" value="{{ old('room') }}" placeholder="Room 1" required>
                @error('room') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Phone Number</label>
                <input name="phone_number" value="{{ old('phone_number') }}" placeholder="0123456789" required>
                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Email</label>
                <input name="email" type="email" value="{{ old('email') }}" placeholder="doctor@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example doctor@gmail.com" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Password</label>
                <input name="password" type="password" required>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Confirm Password</label>
                <input name="password_confirmation" type="password" required>
            </div>
            <div class="field full action-bar" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button class="btn btn-primary" type="submit"><i data-lucide="save"></i> Create Doctor Account</button>
                <a class="btn btn-secondary" href="{{ route('admin.doctors.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
