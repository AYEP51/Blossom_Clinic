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
        <div class="form-grid">
            <div class="field">
                <label>Full Name</label>
                <input value="{{ $patient->patient_name }}" readonly>
            </div>
            <div class="field">
                <label>IC Number</label>
                <input value="{{ $patient->ic_number }}" readonly>
            </div>
            <div class="field">
                <label>Phone Number</label>
                <input value="{{ $patient->phone_number }}" readonly>
            </div>
            <div class="field">
                <label>Email Address</label>
                <input value="{{ $patient->email }}" readonly>
            </div>
            <div class="field">
                <label>Gender</label>
                <input value="{{ $patient->gender }}" readonly>
            </div>
            <div class="field">
                <label>Date of Birth</label>
                <input value="{{ $patient->date_of_birth?->format('Y-m-d') ?? '-' }}" readonly>
            </div>
            <div class="field full">
                <label>Address</label>
                <input value="{{ $patient->address ?? '-' }}" readonly>
            </div>
        </div>
    </section>
@endsection
