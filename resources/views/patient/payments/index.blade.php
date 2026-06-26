@extends('layouts.app')

@section('title', 'Payments - Blossom Clinic')
@section('eyebrow', 'Patient / Payments')
@section('page_title', 'Payments')

@section('content')
    <div class="grid">
        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon">RM</span>
                <div>
                    <div class="metric-value">RM {{ number_format($paidTotal, 2) }}</div>
                    <span class="muted">Paid Amount</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">!</span>
                <div>
                    <div class="metric-value">RM {{ number_format($pendingTotal, 2) }}</div>
                    <span class="muted">Pending Amount</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">P</span>
                <div>
                    <div class="metric-value">{{ $payments->where('payment_status', 'paid')->count() }}</div>
                    <span class="muted">Paid Records</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">Q</span>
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
                <input name="search" value="{{ $search }}" placeholder="Search payment method, status, or doctor">
                <button class="btn btn-secondary" type="submit">Search</button>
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
                                <td>{{ $payment->appointment->doctor->doctor_name }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td>RM {{ number_format($payment->payment_amount, 2) }}</td>
                                <td><span class="status-pill {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $payment->payment_status }}</span></td>
                                <td>{{ $payment->payment_date?->format('M d, Y h:i A') ?? '-' }}</td>
                                <td>
                                    @if ($payment->payment_status !== 'paid')
                                        <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $payment->appointment) }}">Pay Now</a>
                                    @else
                                        <span class="muted">Receipt ready</span>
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
