@extends('layouts.app')

@section('title', 'FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / Payment')
@section('page_title', 'Secure FPX Payment')

@section('content')
{{-- FPX checkout page: patient selects bank before confirming payment. --}}
<section class="panel">
    <div class="panel-title">
        <div>
            <h2>Blossom Clinic FPX Payment</h2>
            <p class="muted">Complete your appointment payment to activate your queue number.</p>
        </div>
        <span class="status-pill warning"> Payment BlossomClinic</span>
    </div>

    <div class="detail-grid">
        <div class="detail-item">
            <span>Appointment ID</span>
            <strong>#{{ $appointment->id }}</strong>
        </div>
        <div class="detail-item">
            <span>Patient</span>
            <strong>{{ $appointment->patient->patient_name ?? '-' }}</strong>
        </div>
        <div class="detail-item">
            <span>Payment Method</span>
            <strong>FPX Online Banking</strong>
        </div>
        <div class="detail-item">
            <span>Total Amount</span>
            <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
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
                <label>Bank</label>
                <select name="bank" required>
                    <option value="">-- Choose your bank --</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank }}">{{ $bank }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="alert-toast success" style="margin-top: 12px;">
            <i data-lucide="shield-check"></i>
            <strong>This is a simulated FPX payment page for academic demonstration. No real money will be charged.</strong>
        </div>

        <div class="action-bar" style="margin-top: 18px;">
            <button class="btn btn-primary" type="submit">
                Pay RM {{ number_format($payment->payment_amount, 2) }}
            </button>
        </div>
    </form>

    <form method="POST" action="{{ route('patient.payment.checkout.cancel', $payment) }}" style="margin-top: 12px;">
        @csrf
        <button class="btn btn-secondary" type="submit">Cancel Payment</button>
    </form>
</section>
@endsection
