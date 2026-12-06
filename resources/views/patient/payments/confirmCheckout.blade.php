@extends('layouts.app')

@section('title', 'Confirm FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / Payment')
@section('page_title', 'Online Banking Verification')

@section('content')
<div class="payment-workspace">
<nav class="payment-steps" aria-label="Payment progress"><span>1 · Select bank</span><span class="current">2 · Confirm payment</span><span>3 · Receipt</span></nav>
{{-- FPX verification page: patient enters OTP to complete local payment. --}}
<section class="panel">
    <div class="panel-title">
        <div>
            <h2>Confirm your payment</h2>
            <p class="muted">Review your invoice and enter the verification code.</p>
        </div>
        <span class="status-pill warning">Verification required</span>
    </div>

    <div class="detail-grid">
        <div class="detail-item"><span>Merchant</span><strong>Blossom Clinic</strong></div>
        <div class="detail-item"><span>Appointment ID</span><strong>#{{ $appointment->id }}</strong></div>
        <div class="detail-item"><span>Bank</span><strong>{{ $bank }}</strong></div>
        <div class="detail-item"><span>Amount</span><strong>RM {{ number_format($payment->payment_amount, 2) }}</strong></div>
    </div>
</section>

<section class="panel" style="margin-top:18px;">
    <div class="panel-title">
        <h2>Verification code</h2>
    </div>

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.sendOtp', $payment) }}">
        @csrf
        <input type="hidden" name="bank" value="{{ $bank }}">

        <p class="muted">Never enter your bank username, password, or real TAC code here.</p>
        <button class="btn btn-secondary" type="submit">Get verification code</button>
    </form>

    @if(session('payment_otp_demo'))
        <div class="alert-toast success" style="margin-top:12px;">
            <i data-lucide="key-round"></i>
            <strong>Verification code: {{ session('payment_otp_demo') }}</strong>
        </div>
    @endif

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.complete', $payment) }}" style="margin-top:18px;">
        @csrf

        <input type="hidden" name="bank" value="{{ $bank }}">

        <div class="form-grid">
            <div class="field">
                <label for="payment-code">Verification code</label>
                <input id="payment-code" type="text" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" name="otp" maxlength="6" placeholder="Example: 511913" required>
            </div>
        </div>

        <p class="muted" style="margin-top:12px;">Test transaction &middot; no real charge.</p>

        <div class="action-bar" style="margin-top:18px;">
            <button class="btn btn-primary" type="submit">Confirm payment</button>
            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
        </div>
    </form>
</section>
</div>
@endsection
