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
        <div class="kv-table-wrap">
            <table class="kv-table">
                <tbody>
                    <tr>
                        <th>Patient</th>
                        <td>{{ $payment->appointment->patient->patient_name }}</td>
                        <th>Doctor</th>
                        <td>{{ $payment->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                    </tr>
                    <tr>
                        <th>Amount</th>
                        <td>RM {{ number_format($payment->payment_amount, 2) }}</td>
                        <th>Method</th>
                        <td>{{ $payment->payment_method }}</td>
                    </tr>
                    <tr>
                        <th>Status</th>
                        <td>{{ $payment->payment_status }}</td>
                        <th>Payment Date</th>
                        <td>{{ $payment->payment_date?->format('M d, Y h:i A') ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
