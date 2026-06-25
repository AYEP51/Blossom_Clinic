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
                        <h3>Payment Summary</h3>
                    </div>
                    <p>Consultation Fee: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    <p>Total Due: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    <div class="payment-methods">
                        @foreach (['FPX', 'Touch n Go', 'Boost', 'GrabPay'] as $method)
                            <label class="radio-tile">
                                <input type="radio" name="payment_method" value="{{ $method }}" @checked($loop->first)>
                                <span>{{ $method }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button class="btn btn-primary btn-wide" type="submit">Confirm &amp; Pay RM {{ number_format($appointment->payment->payment_amount, 2) }}</button>
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="queue-card">
                <div>
                    <span class="muted">Queue in progress</span>
                    <span class="queue-number rose">{{ $appointment->queue->queue_number ?? 'Pending' }}</span>
                    <span class="muted">Your queue number is secured after payment and physical QR scan.</span>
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
