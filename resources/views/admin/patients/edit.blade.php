@extends('layouts.app')

@section('title', 'Update Patient - Blossom Clinic')
@section('eyebrow', 'Admin / Update Patient')
@section('page_title', 'Update Patient Detail')

@section('content')
    {{-- Edit patient page: admin updates existing patient account information. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.patients.show', $patient) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Patient Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.patients.update', $patient) }}" onsubmit="return confirm('Do you want to update this patient information?')">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field"><label>Name</label><input name="patient_name" value="{{ old('patient_name', $patient->patient_name) }}" required></div>
                <div class="field"><label>IC Number</label><input name="ic_number" value="{{ old('ic_number', $patient->ic_number) }}" required></div>
                <div class="field"><label>Phone</label><input name="phone_number" value="{{ old('phone_number', $patient->phone_number) }}" required></div>
                <div class="field"><label>Email</label><input name="email" type="email" value="{{ old('email', $patient->email) }}" required></div>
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
            <p class="muted" role="note" style="margin:4px 0;padding:8px 12px;border-radius:10px;border:1px solid #f0cde0;background:#fff8fb;">
                <strong>Password restricted:</strong> Admins cannot edit or change a patient's password. Patients manage their own password under Profile &rarr; Security.
            </p>
            <div class="action-bar">
                <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Patient Detail</button>
                <a class="btn btn-secondary" href="{{ route('admin.patients.show', $patient) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
