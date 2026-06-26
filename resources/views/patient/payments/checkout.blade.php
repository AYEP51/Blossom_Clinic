@extends('layouts.app')

@section('title', 'Secure FPX Checkout - Blossom Clinic')
@section('eyebrow', 'Patient / Secure Payment')
@section('page_title', 'FPX Online Banking')

@section('content')
    <div class="payment-stage">
        <section class="panel checkout-panel">
            <div class="panel-title">
                <div>
                    <h2>Secure FPX Checkout</h2>
                    <p class="muted">Blossom Clinic hosted checkout for local development. Add Billplz keys in `.env` to redirect to the live/sandbox payment website.</p>
                </div>
                <span class="status-pill warning">Expires {{ $payment->expires_at?->format('h:i A') }}</span>
            </div>

            <div class="checkout-summary">
                <div>
                    <span class="muted">Merchant</span>
                    <strong>Blossom Clinic</strong>
                </div>
                <div>
                    <span class="muted">Reference</span>
                    <strong>{{ $payment->gateway_reference }}</strong>
                </div>
                <div>
                    <span class="muted">Patient</span>
                    <strong>{{ $appointment->patient->patient_name }}</strong>
                </div>
                <div>
                    <span class="muted">Amount</span>
                    <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
                </div>
            </div>

            <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.complete', $payment) }}">
                @csrf
                <div class="field">
                    <label>Choose Online Banking</label>
                    <select name="bank" required>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank }}">{{ $bank }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="shield-check"></i> Pay Securely With FPX</button>
            </form>

            <form method="POST" action="{{ route('patient.payment.checkout.cancel', $payment) }}">
                @csrf
                <button class="btn btn-secondary btn-wide" type="submit"><i data-lucide="x-circle"></i> Cancel Payment And Release Slot</button>
            </form>
        </section>
    </div>
@endsection
