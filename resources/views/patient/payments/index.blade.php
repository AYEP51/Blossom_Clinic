@extends('layouts.app')

@section('title', 'Payments - Blossom Clinic')
@section('eyebrow', 'Patient / Payments')
@section('page_title', 'Payments')

@section('content')
    {{-- Payment record page: patient can search payments and print paid receipts. --}}
    <div class="grid">
        @php($pendingPaymentCount = $payments->where('payment_status', 'pending')->count())
        <section class="metric-grid kpi-strip-slim">
            <div class="metric-card is-paid-glow">
                <span class="metric-icon"><i data-lucide="badge-check"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">RM {{ number_format($paidTotal, 2) }}</div>
                    <span class="muted">Paid Amount</span>
                </div>
            </div>
            <div class="metric-card is-pending-glow">
                <span class="metric-icon"><i data-lucide="clock-alert"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">RM {{ number_format($pendingTotal, 2) }}</div>
                    <span class="muted">Pending Amount</span>
                </div>
            </div>
            <div class="metric-card kpi-glow-sky">
                <span class="metric-icon"><i data-lucide="receipt-text"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $payments->where('payment_status', 'paid')->count() }}</div>
                    <span class="muted">Paid Records</span>
                </div>
            </div>
            <div class="metric-card {{ $pendingPaymentCount > 0 ? 'kpi-glow-coral' : 'kpi-glow-teal' }}">
                <span class="metric-icon"><i data-lucide="credit-card"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $pendingPaymentCount }}</div>
                    <span class="muted">Need Payment</span>
                </div>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Payment Record</h2>
                <span class="status-pill pill-compact">{{ $payments->count() }} records</span>
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('patient.payments.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search bank, method, amount, status, or doctor...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search)
                        <a class="text-link" href="{{ route('patient.payments.index') }}">Clear</a>
                    @endif
                </div>
            </form>
            <div class="table-wrap">
                <table class="data-table table-slim-aligned">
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
                                <td class="nowrap-cell"><strong>{{ $payment->appointment->appointment_date->format('d M Y') }}</strong><br><span class="muted">{{ $payment->appointment->slotWindowLabel() }}</span></td>
                                <td>{{ $payment->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td class="nowrap-cell"><strong>RM {{ number_format($payment->payment_amount, 2) }}</strong></td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($payment->payment_status) }}</span></td>
                                <td class="nowrap-cell">{{ $payment->payment_date?->format('d M Y h:i A') ?? '-' }}</td>
                                <td class="nowrap-cell">
                                    @if ($payment->payment_status === 'pending')
                                        <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $payment->appointment) }}"><i data-lucide="external-link"></i> Pay Now</a>
                                    @elseif ($payment->payment_status === 'paid')
                                        <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('patient.payments.receipt', $payment) }}" title="Print Receipt" aria-label="Print Receipt"><i data-lucide="printer" aria-hidden="true"></i></a>
                                    @else
                                        <span class="status-pill pill-compact warning">{{ ucfirst($payment->payment_status) }}</span>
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
