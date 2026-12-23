@extends('layouts.app')

@section('title', 'Payment & Queue Status - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Payment & Queue Status')

@section('content')
    {{-- Payment page: confirms FPX payment status and links paid patient to receipt/queue. --}}
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <h2>Your consultation invoice</h2>
            </div>
            <div class="stepper" style="--steps:3">
                <div class="step done">1. Consultation complete</div>
                <div class="step {{ $appointment->payment->payment_status === 'paid' ? 'done' : 'active' }}">2. {{ $appointment->payment->payment_status === 'paid' ? 'Paid' : 'Payment required' }}</div>
                <div class="step {{ $appointment->payment->payment_status === 'paid' ? 'done' : '' }}">3. Visit complete</div>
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
                            <h2>Consultation summary <span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></h2>
                            <p>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }} · {{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Clinic Room' }}</p>
                            <p>{{ $appointment->slotWindowLabel() }} · Queue {{ $appointment->queue?->queue_number ?? 'Pending' }}</p>
                            @if ($appointment->reason)<p class="muted">Reason: {{ $appointment->reason }}</p>@endif
                            <p class="muted">Symptoms: {{ implode(', ', $appointment->symptom_details ?? []) ?: '—' }}</p>
                        </div>
                    </div>
                </div>

                <form class="panel form-stack" method="POST" action="{{ route('patient.payment.pay', $appointment) }}">
                    @csrf
                    <div class="panel-title">
                        <h3>FPX Payment Summary</h3>
                        <span class="status-pill {{ $appointment->payment->payment_status === 'pending' ? 'warning' : 'success' }}">{{ $appointment->payment->payment_status === 'pending' ? 'Payment required' : ucfirst($appointment->payment->payment_status) }}</span>
                    </div>
                    <p>Consultation Fee: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    <p>Total Due: <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong></p>
                    @if ($appointment->payment->payment_status === 'pending')
                        <p class="muted">Your doctor has completed consultation. You can proceed now or leave checkout and return to this invoice later.</p>
                        <div class="payment-methods">
                            <label class="radio-tile">
                                <input type="radio" name="payment_method" value="FPX Online Banking" checked>
                                <span><i data-lucide="landmark"></i> FPX Online Banking</span>
                            </label>
                        </div>
                        <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="external-link"></i> Continue to Secure FPX</button>
                    @elseif ($appointment->payment->payment_status === 'paid')
                        <p class="muted">This payment is complete. Your visit is complete and your receipt is ready.</p>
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
