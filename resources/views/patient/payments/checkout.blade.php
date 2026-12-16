@extends('layouts.app')

@section('title', 'FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / Payment')
@section('page_title', 'Secure FPX Payment')

@section('content')
<div class="payment-workspace">
<nav class="payment-steps" aria-label="Payment progress"><span class="current">1 · Select bank</span><span>2 · Confirm payment</span><span>3 · Receipt</span></nav>
{{-- FPX checkout page: patient selects bank before confirming payment. --}}
<section class="panel">
    <div class="panel-title">
        <div>
            <h2>Blossom Clinic FPX Payment</h2>
            <p class="muted">Settle your consultation invoice to complete your visit.</p>
        </div>
        <span class="status-pill warning">Invoice outstanding</span>
    </div>

    <div class="detail-grid">
        <div class="detail-item">
            <span>Appointment ID</span>
            <strong>#{{ $appointment->id }} ({{ $appointment->serviceTypeLabel() }})</strong>
        </div>
        <div class="detail-item">
            <span>Patient</span>
            <strong>{{ $appointment->patient->patient_name ?? '-' }}</strong>
        </div>
        <div class="detail-item">
            <span>Slot &amp; Method</span>
            <strong>{{ $appointment->slotWindowLabel() }} · FPX Online Banking</strong>
        </div>
        <div class="detail-item">
            <span>Total Amount</span>
            <strong style="color:#be1460;">RM {{ number_format($payment->payment_amount, 2) }}</strong>
        </div>
    </div>
</section>

<section class="panel" style="margin-top: 18px;">
    <div class="panel-title">
        <h2>Select Online Banking</h2>
    </div>

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.confirm', $payment) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="payment-bank">Bank</label>
                <select id="payment-bank" name="bank" required>
                    <option value="">-- Choose your bank --</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank }}">{{ $bank }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="muted" style="margin-top:12px;">Test transaction &middot; no real charge.</p>

        <div class="action-bar" style="margin-top: 18px;">
            <button class="btn btn-primary" type="submit">
                Pay RM {{ number_format($payment->payment_amount, 2) }}
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('patient.payment.checkout.cancel', $payment) }}" style="margin-top: 12px;">
        @csrf
        <button class="btn btn-secondary" type="submit"><i data-lucide="x" aria-hidden="true"></i> Cancel Payment</button>
    </form>
</section>
</div>
@endsection
