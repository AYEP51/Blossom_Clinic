@extends('layouts.app')

@section('title', 'Update Doctor - Blossom Clinic')
@section('eyebrow', 'Admin / Update Doctor')
@section('page_title', 'Update Doctor Detail')

@section('content')
    {{-- Edit doctor page: admin updates existing doctor account information. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Doctor Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.doctors.update', $doctor) }}" onsubmit="return confirm('Do you want to update this doctor information?')">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field"><label>Name</label><input name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required></div>
                <div class="field"><label>Specialization</label><input name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required></div>
                <div class="field"><label>Phone</label><input name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" required></div>
                <div class="field"><label>Email</label><input name="email" type="email" value="{{ old('email', $doctor->email) }}" required></div>
                <div class="field"><label>Room</label><input name="room" value="{{ old('room', $doctor->room) }}" required></div>
            </div>
            <p class="muted" role="note">Password management is restricted: admins cannot edit or reset a doctor's password.</p>
            <div class="action-bar">
                <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Doctor Detail</button>
                <a class="btn btn-secondary" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
