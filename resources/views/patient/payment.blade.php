@extends('layouts.app')

@section('title', 'Payment & Queue Status - Blossom Clinic')
@section('eyebrow', 'Patient / Payment')
@section('page_title', 'Consultation Invoice')

@section('content')
    <div class="payment-workspace">
        <nav class="payment-steps" aria-label="Payment progress">
            <span class="done">1 · Consult Done</span>
            <span class="{{ $appointment->payment->payment_status === 'paid' ? 'done' : 'current' }}">2 · {{ $appointment->payment->payment_status === 'paid' ? 'Paid' : 'Payment' }}</span>
            <span class="{{ $appointment->payment->payment_status === 'paid' ? 'done' : '' }}">3 · Complete</span>
        </nav>

        <section class="fpx-unified-card">
            <div class="fpx-unified-head">
                <div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:2px;">
                        <span class="fpx-queue-pill" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.3);color:#fff;">Queue {{ $appointment->queue?->queue_number ?? 'Pending' }}</span>
                        <span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}" data-lock-tone="{{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
                    </div>
                    <strong>{{ $appointment->doctor?->doctor_name ?? 'Assigned Doctor' }} · {{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Clinic Room' }}</strong>
                    <small>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</small>
                </div>
                <div class="fpx-unified-amount">
                    <span>{{ $appointment->payment->payment_status === 'paid' ? 'Total Paid' : 'Total Due' }}</span>
                    <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong>
                </div>
            </div>

            <div class="fpx-unified-body">
                <div class="fpx-summary-strip">
                    <div class="fpx-summary-chip">
                        <span>Status</span>
                        <strong>{{ $appointment->payment->payment_status === 'pending' ? 'Payment required' : ucfirst($appointment->payment->payment_status) }}</strong>
                    </div>
                    <div class="fpx-summary-chip">
                        <span>Queue No.</span>
                        <strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong>
                    </div>
                    <div class="fpx-summary-chip">
                        <span>Symptoms</span>
                        <strong>{{ implode(', ', $appointment->symptom_details ?? []) ?: '—' }}</strong>
                    </div>
                    <div class="fpx-summary-chip is-total">
                        <span>FPX Total</span>
                        <strong>RM {{ number_format($appointment->payment->payment_amount, 2) }}</strong>
                    </div>
                </div>

                @if ($appointment->payment->payment_status === 'pending')
                    <form method="POST" action="{{ route('patient.payment.pay', $appointment) }}" class="fpx-slim-actions" style="justify-content:space-between;">
                        @csrf
                        <input type="hidden" name="payment_method" value="FPX Online Banking">
                        <span class="muted" style="font-size:.72rem;"><i data-lucide="landmark" aria-hidden="true" style="width:13px;height:13px;vertical-align:-2px;"></i> FPX Online Banking</span>
                        <button class="btn btn-primary" type="submit"><i data-lucide="external-link" aria-hidden="true"></i> Continue to Secure FPX</button>
                    </form>
                @elseif ($appointment->payment->payment_status === 'paid')
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:7px 10px;border-radius:10px;background:#ecfdf5;border:1px solid #86efac;color:#166534;font-size:.76rem;">
                        <strong><i data-lucide="badge-check" aria-hidden="true" style="width:14px;height:14px;vertical-align:-2px;"></i> Payment complete · Receipt ready</strong>
                        <div class="action-bar" style="gap:5px;">
                            <a class="btn btn-secondary btn-icon-only" href="{{ route('patient.payments.receipt', $appointment->payment) }}" title="Print Receipt" aria-label="Print Receipt"><i data-lucide="printer" aria-hidden="true"></i></a>
                            <a class="btn btn-primary btn-icon-only" href="{{ route('patient.queue.status', $appointment) }}" title="View Booking QR" aria-label="View Booking QR"><i data-lucide="qr-code" aria-hidden="true"></i></a>
                        </div>
                    </div>
                @elseif ($appointment->payment->payment_status === 'cancelled')
                    <p class="muted" style="margin:0;font-size:.76rem;">This payment was cancelled and the booking slot has been released.</p>
                @elseif ($appointment->payment->payment_status === 'failed')
                    <p class="muted" style="margin:0;font-size:.76rem;">This payment failed. Please book a new appointment if needed.</p>
                @else
                    <p class="muted" style="margin:0;font-size:.76rem;">This payment is no longer pending.</p>
                @endif
            </div>
        </section>
    </div>
@endsection
