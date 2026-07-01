@extends('layouts.app')

@section('title', 'Queue Status - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Queue Status')

@section('content')
    <div class="grid">
        <section class="panel">
            <h2>Your Queue Is Active</h2>
            <div class="stepper" style="--steps:4">
                <div class="step done">1. Booking Complete</div>
                <div class="step done">2. Payment Successful</div>
                <div class="step done">3. Queue Number Assigned</div>
                <div class="step active">4. Wait in Queue</div>
            </div>

            <div class="two-column">
                <div class="scanner">
                    <div class="scanner-frame">
                        <h2>Queue Active</h2>
                        <p>Queue number activated successfully.</p>
                        <span class="queue-number rose">{{ $appointment->queue?->queue_number ?? 'Pending' }}</span>
                        <span class="status-pill success">{{ $appointment->queue?->queue_status ? str_replace('_', ' ', $appointment->queue->queue_status) : 'pending' }}</span>
                    </div>
                </div>

                <aside class="grid">
                    <div class="panel">
                        <h3>Your Appointment Info</h3>
                        <h2>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</h2>
                        <p>{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</p>
                        <p class="muted">{{ $appointment->appointment_date->format('M d') }}, {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                    </div>
                    <div class="panel">
                        <span class="muted">Currently Serving</span>
                        <span class="queue-number">{{ $nowServing }}</span>
                        <p>There {{ $patientsAhead === 1 ? 'is' : 'are' }} {{ $patientsAhead }} patient{{ $patientsAhead === 1 ? '' : 's' }} ahead of you.</p>
                    </div>
                </aside>
            </div>
        </section>
    </div>
@endsection
