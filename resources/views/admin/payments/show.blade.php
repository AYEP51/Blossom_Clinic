@extends('layouts.app')

@section('title', 'Payment Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Payment Detail')
@section('page_title', 'Payment Detail')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.payments.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <a class="btn btn-primary btn-icon-only" href="{{ route('admin.payments.edit', $payment) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                <h2 style="margin:0;">Payment Detail</h2>
            </div>
        </div>
        <div class="detail-grid">
            <div class="detail-item"><span>Patient</span><strong>{{ $payment->appointment->patient->patient_name }}</strong></div>
            <div class="detail-item"><span>Doctor</span><strong>{{ $payment->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong></div>
            <div class="detail-item"><span>Amount</span><strong>RM {{ number_format($payment->payment_amount, 2) }}</strong></div>
            <div class="detail-item"><span>Method</span><strong>{{ $payment->payment_method }}</strong></div>
            <div class="detail-item"><span>Status</span><strong>{{ $payment->payment_status }}</strong></div>
            <div class="detail-item"><span>Payment Date</span><strong>{{ $payment->payment_date?->format('M d, Y h:i A') ?? '-' }}</strong></div>
        </div>
    </section>
@endsection
