@extends('layouts.app')

@section('title', 'Queue Activation - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Automatic Queue Activation')

@section('content')
    <div class="grid">
        <section class="panel">
            <h2>Queue Activation</h2>
            <div class="stepper" style="--steps:4">
                <div class="step done">1. Booking Complete</div>
                <div class="step done">2. Payment Successful</div>
                <div class="step active">3. Queue Number Assigned</div>
                <div class="step">4. Wait in Queue</div>
            </div>

            <div class="two-column">
                <div class="panel">
                    <h2>Your Queue Is Ready</h2>
                    <p class="muted">After successful payment, Blossom Clinic automatically assigns your queue number and starts tracking your waiting status.</p>
                    <div class="queue-card">
                        <div>
                            <span class="muted">Your Number</span>
                            <span class="queue-number rose">{{ $appointment->queue?->queue_number ?? 'Pending' }}</span>
                            <span class="status-pill {{ $appointment->queue?->queue_status === 'waiting' ? 'success' : 'warning' }}">
                                {{ $appointment->queue?->queue_status ? str_replace('_', ' ', $appointment->queue->queue_status) : 'No active queue' }}
                            </span>
                        </div>
                    </div>
                    <a class="btn btn-primary" href="{{ route('patient.queue.index') }}">View Live Queue</a>
                </div>

                <aside class="grid">
                    <div class="panel">
                        <h3>My Appointment Info</h3>
                        <h2>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</h2>
                        <p class="muted">{{ $appointment->doctor?->specialization ?? 'Assigned by queue' }}</p>
                        <p>{{ $appointment->appointment_date->format('M d, Y') }}, {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                    </div>
                    <div class="panel">
                        <span class="muted">Recently Serving</span>
                        <span class="queue-number">{{ $nowServing }}</span>
                    </div>
                </aside>
            </div>
        </section>
    </div>
@endsection
