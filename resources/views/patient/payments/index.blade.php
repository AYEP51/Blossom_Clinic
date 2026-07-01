@extends('layouts.app')

@section('title', 'Payments - Blossom Clinic')
@section('eyebrow', 'Patient / Payments')
@section('page_title', 'Payments')

@section('content')
    {{-- Payment record page: patient can search payments and print paid receipts. --}}
    <div class="grid">
        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="badge-dollar-sign"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($paidTotal, 2) }}</div>
                    <span class="muted">Paid Amount</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="clock-alert"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($pendingTotal, 2) }}</div>
                    <span class="muted">Pending Amount</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="receipt-text"></i></span>
                <div>
                    <div class="metric-value">{{ $payments->where('payment_status', 'paid')->count() }}</div>
                    <span class="muted">Paid Records</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="credit-card"></i></span>
                <div>
                    <div class="metric-value">{{ $payments->where('payment_status', 'pending')->count() }}</div>
                    <span class="muted">Need Payment</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Payment Record</h2>
            </div>
            <form class="search-form" method="GET" action="{{ route('patient.payments.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search method, amount, status, date, doctor, appointment, queue, or reference">
                <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('patient.payments.index') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Appointment</th>
                            <th>Doctor</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td>{{ $payment->appointment->appointment_date->format('M d, Y') }}<br>{{ \Carbon\Carbon::parse($payment->appointment->appointment_time)->format('h:i A') }}</td>
                                <td>{{ $payment->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td>RM {{ number_format($payment->payment_amount, 2) }}</td>
                                <td><span class="status-pill {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $payment->payment_status }}</span></td>
                                <td>{{ $payment->payment_date?->format('M d, Y h:i A') ?? '-' }}</td>
                                <td>
                                    @if ($payment->payment_status === 'pending')
                                        <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $payment->appointment) }}"><i data-lucide="external-link"></i> Pay Now</a>
                                    @elseif ($payment->payment_status === 'paid')
                                        <a class="btn btn-secondary btn-small" href="{{ route('patient.payments.receipt', $payment) }}"><i data-lucide="printer"></i> Print Receipt</a>
                                    @else
                                        <span class="status-pill warning">{{ $payment->payment_status }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">No payment records yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
