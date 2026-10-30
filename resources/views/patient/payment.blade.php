@extends('layouts.app')

@section('title', 'Payment & Queue Status - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Payment & Queue Status')

@section('content')
    {{-- Payment page: confirms FPX payment status and links paid patient to receipt/queue. --}}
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
                            <h2>Same-Day Clinic Queue</h2>
                            <p>Doctor assigned when the next available room calls your number.</p>
                            <p>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }} &middot; {{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</p>
                            <p class="muted">Reason: {{ $appointment->reason }}</p>
                            <p class="muted">Symptoms: {{ implode(', ', $appointment->symptom_details ?? []) }}</p>
                        </div>
                    </div>
                </div>

                <form class="panel form-stack" method="POST" action="{{ route('patient.payment.pay', $appointment) }}">
                    @csrf
                    <div class="panel-title">
                        <h3>FPX Payment Summary</h3>
                        <span class="status-pill {{ $appointment->payment->payment_status === 'pending' ? 'warning' : '' }}">{{ $appointment->payment->payment_status }}</span>
                    </div>
                    <p>Consultation Fee: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    <p>Total Due: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    @if ($appointment->payment->payment_status === 'pending')
                        <p class="muted">Your appointment slot is reserved while this FPX session is pending. If payment is cancelled or expires, the slot is released automatically.</p>
                        <div class="payment-methods">
                            <label class="radio-tile">
                                <input type="radio" name="payment_method" value="FPX Online Banking" checked>
                                <span><i data-lucide="landmark"></i> FPX Online Banking</span>
                            </label>
                        </div>
                        <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="external-link"></i> Continue to Secure FPX</button>
                    @elseif ($appointment->payment->payment_status === 'paid')
                        <p class="muted">This payment is complete. You can print the receipt or continue to your queue status.</p>
                        <div class="action-bar">
                            <a class="btn btn-secondary" href="{{ route('patient.payments.receipt', $appointment->payment) }}"><i data-lucide="printer"></i> Print Receipt</a>
                            <a class="btn btn-primary" href="{{ route('patient.queue.status', $appointment) }}"><i data-lucide="qr-code"></i> View Booking QR</a>
                        </div>
                    @elseif ($appointment->payment->payment_status === 'cancelled')
                        <p class="muted">This payment was cancelled. The booking slot has been released and cannot be paid again.</p>
                    @elseif ($appointment->payment->payment_status === 'failed')
                        <p class="muted">This payment failed. Please create a new appointment if you still need consultation.</p>
                    @else
                        <p class="muted">This payment is no longer pending.</p>
                    @endif
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="queue-card">
                <div>
                    <span class="muted">Queue in progress</span>
                    <span class="queue-number rose">{{ $appointment->queue->queue_number ?? 'Pending' }}</span>
                    <span class="muted">Your queue number is assigned when the clinic camera scans your QR.</span>
                </div>
                <span class="queue-divider"></span>
                <div>
                    <span class="muted">Currently Serving</span>
                    <span class="queue-number">{{ $nowServing }}</span>
                    <span class="status-pill warning">{{ str_replace('_', ' ', $appointment->queue->queue_status) }}</span>
                </div>
            </div>
        </section>
        @include('patient.partials.booking-pass', ['appointment' => $appointment])
    </div>
@endsection
