@extends('layouts.app')

@section('title', 'Appointment Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Appointment Detail')
@section('page_title', 'Appointment Detail')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>{{ $appointment->patient->patient_name }} Appointment</h2>
            <div class="action-bar">
                <a class="btn btn-primary" href="{{ route('admin.appointments.edit', $appointment) }}">Update Detail</a>
                <a class="btn btn-secondary" href="{{ route('admin.appointments.index') }}">Back</a>
            </div>
        </div>
        <div class="detail-grid">
            <div class="detail-item"><span>Patient</span><strong>{{ $appointment->patient->patient_name }}</strong></div>
            <div class="detail-item"><span>Doctor</span><strong>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong></div>
            <div class="detail-item"><span>Date</span><strong>{{ $appointment->appointment_date->format('M d, Y') }}</strong></div>
            <div class="detail-item"><span>Time</span><strong>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</strong></div>
            <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment?->payment_status ?? 'pending' }}</strong></div>
            <div class="detail-item"><span>Queue</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
            <div class="detail-item"><span>Height</span><strong>{{ $appointment->height_cm ? $appointment->height_cm . ' cm' : 'Not recorded' }}</strong></div>
            <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</strong></div>
            <div class="detail-item"><span>BMI</span><strong>{{ $appointment->bmi ?? 'Not recorded' }}</strong></div>
            @if($appointment->prototype_demo_height_cm)<div class="detail-item"><span>Prototype demo · not clinical</span><strong>{{ $appointment->prototype_demo_height_cm }} cm (object × 10)</strong></div>@endif
            <div class="detail-item"><span>Status</span><strong>{{ $appointment->careStatus() }}</strong></div>
            <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) }}</strong></div>
            <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '-' }}</strong></div>
        </div>
    </section>
@endsection
