@extends('layouts.app')

@section('title', 'Payment & Queue Status - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Payment & Queue Status')

@section('content')
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <h2>Book Appointment &amp; Payment &amp; Queue Status</h2>
            </div>
            <div class="stepper" style="--steps:3">
                <div class="step done">1. Booking Complete</div>
                <div class="step active">2. Payment Required</div>
                <div class="step">3. Wait in Queue</div>
            </div>

            <div class="two-column">
                <div class="panel">
                    <div class="appointment-card">
                        <div class="date-badge">
                            <span>{{ $appointment->appointment_date->format('M') }}</span>
                            <strong>{{ $appointment->appointment_date->format('d') }}</strong>
                            <span>{{ $appointment->appointment_date->format('D') }}</span>
                        </div>
                        <div>
                            <h2>{{ $appointment->doctor->doctor_name }}</h2>
                            <p>{{ $appointment->doctor->specialization }}</p>
                            <p>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }} · {{ $appointment->doctor->room }}</p>
                            <p class="muted">Reason: {{ $appointment->reason }}</p>
                            <p class="muted">Symptoms: {{ implode(', ', $appointment->symptom_details ?? []) }}</p>
                        </div>
                    </div>
                </div>

                <form class="panel form-stack" method="POST" action="{{ route('patient.payment.pay', $appointment) }}">
                    @csrf
                    <div class="panel-title">
                        <h3>FPX Payment Summary</h3>
                    </div>
                    <p>Consultation Fee: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    <p>Total Due: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    <p class="muted">Your appointment slot is reserved while this FPX session is pending. If payment is cancelled or expires, the slot is released automatically.</p>
                    <div class="payment-methods">
                        <label class="radio-tile">
                            <input type="radio" name="payment_method" value="FPX Online Banking" checked>
                            <span><i data-lucide="landmark"></i> FPX Online Banking</span>
                        </label>
                    </div>
                    @if ($appointment->payment->payment_status === 'pending')
                        <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="external-link"></i> Continue to Secure FPX</button>
                    @else
                        <a class="btn btn-secondary btn-wide" href="{{ route('patient.appointments.create') }}">Book A New Slot</a>
                    @endif
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="queue-card">
                <div>
                    <span class="muted">Queue in progress</span>
                    <span class="queue-number rose">{{ $appointment->queue->queue_number ?? 'Pending' }}</span>
                    <span class="muted">Your attendance QR appears after successful payment. Queue number is assigned after clinic scan.</span>
                </div>
                <span class="queue-divider"></span>
                <div>
                    <span class="muted">Currently Serving</span>
                    <span class="queue-number">{{ $nowServing }}</span>
                    <span class="status-pill warning">{{ str_replace('_', ' ', $appointment->queue->queue_status) }}</span>
                </div>
            </div>
        </section>
    </div>
@endsection
