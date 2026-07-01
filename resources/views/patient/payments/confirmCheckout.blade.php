@extends('layouts.app')

@section('title', 'Confirm FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / Payment')
@section('page_title', 'Online Banking Verification')

@section('content')
{{-- FPX verification page: patient enters OTP to complete local payment. --}}
<section class="panel">
    <div class="panel-title">
        <div>
            <h2>{{ $bank }} Secure Payment</h2>
            <p class="muted">Online banking verification</p>
        </div>
        <span class="status-pill warning">Demo OTP</span>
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
        <h2>Payment Authorization</h2>
    </div>

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.sendOtp', $payment) }}">
        @csrf
        <input type="hidden" name="bank" value="{{ $bank }}">

        <div class="form-grid">
            <div class="field">
                <label>Online Banking Username</label>
                <input type="text" name="bank_username" value="{{ old('bank_username', session('payment_bank_username_' . $payment->id)) }}" required>
            </div>

            <div class="field">
                <label>Online Banking Password</label>
                <input type="password" name="bank_password" required>
            </div>
        </div>

        <button class="btn btn-secondary" type="submit">Send OTP Code</button>
    </form>

    @if(session('payment_otp_demo'))
        <div class="alert-toast success" style="margin-top:12px;">
            <i data-lucide="key-round"></i>
            <strong>OTP Code: {{ session('payment_otp_demo') }}</strong>
        </div>
    @endif

    <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.complete', $payment) }}" style="margin-top:18px;">
        @csrf

        <input type="hidden" name="bank" value="{{ $bank }}">
        <input type="hidden" name="bank_username" value="{{ old('bank_username', session('payment_bank_username_' . $payment->id)) }}">
        <input type="hidden" name="bank_password" value="demo-password">

        <div class="form-grid">
            <div class="field">
                <label>OTP / TAC Code</label>
                <input type="text" name="otp" maxlength="6" placeholder="Example: 511913" required>
            </div>
        </div>

        <div class="alert-toast success" style="margin-top:12px;">
            <i data-lucide="shield-check"></i>
            <strong>This is only a simulated payment screen. No real banking information is processed.</strong>
        </div>

        <div class="action-bar" style="margin-top:18px;">
            <button class="btn btn-primary" type="submit">Confirm Payment</button>
            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
