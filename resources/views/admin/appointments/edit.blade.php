@extends('layouts.app')

@section('title', 'Update Appointment - Blossom Clinic')
@section('eyebrow', 'Admin / Update Appointment')
@section('page_title', 'Update Appointment Detail')

@section('content')
    <section class="panel">
        <form class="form-stack" method="POST" action="{{ route('admin.appointments.update', $appointment) }}" onsubmit="return confirm('Do you want to update this appointment information?')">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field">
                    <label>Patient</label>
                    <select name="patient_id" required>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $appointment->patient_id) == $patient->id)>{{ $patient->patient_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Doctor</label>
                    <select name="doctor_id">
                        <option value="">Assigned by queue</option>
                        @foreach ($doctors as $doctor)
                            <option value="{{ $doctor->id }}" @selected(old('doctor_id', $appointment->doctor_id) == $doctor->id)>{{ $doctor->doctor_name }} - {{ $doctor->room }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Date</label><input name="appointment_date" type="date" value="{{ old('appointment_date', $appointment->appointment_date->format('Y-m-d')) }}" required></div>
                <div class="field"><label>Time</label><input name="appointment_time" type="time" value="{{ old('appointment_time', \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i')) }}" required></div>
                <div class="field">
                    <label>Status</label>
                    <select name="appointment_status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('appointment_status', $appointment->appointment_status) === $status)>{{ str_replace('_', ' ', $status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Symptoms</label><input name="symptom_details" value="{{ old('symptom_details', implode(', ', $appointment->symptom_details ?? [])) }}"></div>
                <div class="field full"><label>Reason</label><input name="reason" value="{{ old('reason', $appointment->reason) }}"></div>
            </div>
            <div class="action-bar">
                <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Appointment Detail</button>
                <a class="btn btn-secondary" href="{{ route('admin.appointments.show', $appointment) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
