@extends('layouts.app')

@section('title', 'Confirm FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / Payment Gateway')
@section('page_title', 'FPX Online Banking Verification')

@section('content')
<div class="payment-workspace">
<nav class="payment-steps" aria-label="Payment progress"><span>1 · Select bank</span><span class="current">2 · Login &amp; TAC Code</span><span>3 · Receipt</span></nav>

<section class="panel">
    <div class="panel-title">
        <div>
            <h2>{{ $bank }} · Secure Online Banking Sign-In</h2>
            <p class="muted">Review your Blossom Clinic invoice, enter your demo online banking username &amp; password, and confirm with your 6-digit TAC verification code.</p>
        </div>
        <span class="status-pill warning">Authorization required</span>
    </div>

    <div class="detail-grid">
        <div class="detail-item"><span>Merchant</span><strong>Blossom Clinic Healthcare</strong></div>
        <div class="detail-item"><span>Appointment &amp; Service</span><strong>#{{ $appointment->id }} · {{ $appointment->serviceTypeLabel() }}</strong></div>
        <div class="detail-item"><span>Selected Bank</span><strong>{{ $bank }}</strong></div>
        <div class="detail-item"><span>Total Payable</span><strong style="color:#be1460;">RM {{ number_format($payment->payment_amount, 2) }}</strong></div>
    </div>
</section>

<section class="panel" style="margin-top:18px;">
    <div class="panel-title">
        <div>
            <h2>Step 1 · Bank Account Login &amp; Request TAC Code</h2>
            <p class="muted">Simulated FYP Online Banking Gateway — enter demo account credentials to generate your 6-digit verification code (no real charge).</p>
        </div>
        <span class="status-pill success">256-Bit TLS Protected</span>
    </div>

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.sendOtp', $payment) }}">
        @csrf
        <input type="hidden" name="bank" value="{{ $bank }}">

        <div class="form-grid">
            <div class="field">
                <label for="fpx-username">{{ $bank }} Username / User ID</label>
                <input id="fpx-username" name="fpx_username" type="text" autocomplete="off" value="{{ old('fpx_username', session('payment_username_' . $payment->id, '')) }}" placeholder="Enter online banking username" required>
            </div>
            <div class="field">
                <label for="fpx-pin">{{ $bank }} Password / PIN</label>
                <input id="fpx-pin" name="fpx_pin" type="password" autocomplete="new-password" placeholder="Enter online banking password" required>
            </div>
        </div>

        <div class="action-bar" style="margin-top:14px;">
            <button class="btn btn-secondary" type="submit"><i data-lucide="shield-check" aria-hidden="true"></i> Verify Login &amp; Request 6-Digit TAC Code</button>
        </div>
    </form>

    @if(session('payment_otp_demo'))
        <div class="alert-toast success" style="margin-top:16px;">
            <i data-lucide="key-round"></i>
            <div>
                <strong>Verification code: {{ session('payment_otp_demo') }}</strong>
                <div class="muted" style="font-size:.82rem;">Account <strong>{{ session('payment_username_' . $payment->id) ?: 'Authorized User' }}</strong> verified via {{ $bank }}. Enter this 6-digit TAC code below (valid 5 minutes).</div>
            </div>
        </div>
    @endif

    <div class="section-divider"></div>

    <div class="panel-title">
        <h2>Step 2 · Enter 6-Digit TAC Verification Code</h2>
    </div>

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.complete', $payment) }}">
        @csrf
        <input type="hidden" name="bank" value="{{ $bank }}">
        <input type="hidden" name="fpx_username" value="{{ old('fpx_username', session('payment_username_' . $payment->id)) }}">

        <div class="form-grid">
            <div class="field">
                <label for="payment-code">6-Digit Verification / TAC Code</label>
                <input id="payment-code" type="text" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" name="otp" maxlength="6" placeholder="e.g. 511913" required>
            </div>
        </div>

        <p class="muted" style="margin-top:10px;">Simulated clinic FPX transaction &middot; no real bank deduction is made.</p>

        <div class="action-bar" style="margin-top:16px;">
            <button class="btn btn-primary" type="submit"><i data-lucide="check-circle-2" aria-hidden="true"></i> Authorize &amp; Confirm Payment (RM {{ number_format($payment->payment_amount, 2) }})</button>
            <a class="btn btn-secondary" href="{{ route('patient.payment.checkout', $payment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Change Bank</a>
            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
        </div>
    </form>
</section>
</div>
@endsection
