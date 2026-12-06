@extends('layouts.app')

@section('title', 'Payment Record - Blossom Clinic')
@section('eyebrow', 'Admin / Payment Record')
@section('page_title', 'Payment Record')

@section('content')
    {{-- Admin payment page: tracks profit totals and manages payment status. --}}
    <div class="grid">
        <section class="admin-grid">
            <div class="metric-card"><span class="metric-icon">D</span><div><div class="metric-value">RM {{ number_format($incomeToday, 2) }}</div><span class="muted">Profit Today</span></div></div>
            <div class="metric-card"><span class="metric-icon">M</span><div><div class="metric-value">RM {{ number_format($incomeMonth, 2) }}</div><span class="muted">Profit This Month</span></div></div>
            <div class="metric-card"><span class="metric-icon">Y</span><div><div class="metric-value">RM {{ number_format($incomeYear, 2) }}</div><span class="muted">Profit This Year</span></div></div>
        </section>

        <section class="metric-grid">
            <div class="metric-card"><span class="metric-icon">RM</span><div><div class="metric-value">RM {{ number_format($paidTotal, 2) }}</div><span class="muted">Paid</span></div></div>
            <div class="metric-card"><span class="metric-icon">P</span><div><div class="metric-value">RM {{ number_format($pendingTotal, 2) }}</div><span class="muted">Pending</span></div></div>
            <div class="metric-card"><span class="metric-icon">F</span><div><div class="metric-value">RM {{ number_format($failedTotal, 2) }}</div><span class="muted">Failed</span></div></div>
            <div class="metric-card"><span class="metric-icon">T</span><div><div class="metric-value">{{ $payments->count() }}</div><span class="muted">Transactions</span></div></div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Manage Payment Record</h2>
            </div>
            <form class="search-form" method="GET" action="{{ route('admin.payments.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search patient ID, patient, doctor, method, amount, queue, or status">
                <select name="status" aria-label="Filter status"><option value="">All statuses</option><option value="pending" @selected(request("status") === "pending")>Pending</option><option value="paid" @selected(request("status") === "paid")>Paid</option><option value="cancelled" @selected(request("status") === "cancelled")>Cancelled</option><option value="failed" @selected(request("status") === "failed")>Failed</option><option value="refunded" @selected(request("status") === "refunded")>Refunded</option></select><button class="btn btn-secondary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search / Filter</button>
                @if ($search || request("status"))
                    <a class="text-link" href="{{ route('admin.payments.index') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Appointment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td><strong>#{{ $payment->id }}</strong></td>
                                <td><strong>#{{ $payment->appointment->patient->id }}</strong></td>
                                <td>{{ $payment->appointment->patient->patient_name }}<br><span class="muted">{{ $payment->appointment->patient->ic_number }}</span></td>
                                <td>{{ $payment->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td>RM {{ number_format($payment->payment_amount, 2) }}</td>
                                <td><span class="status-pill {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $payment->payment_status }}</span></td>
                                <td>
                                    {{ $payment->appointment->appointment_date->format('M d, Y') }}<br>
                                    <span class="muted">{{ $payment->appointment->queue?->queue_number ?? 'No queue' }}</span>
                                </td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small" href="{{ route('admin.payments.show', $payment) }}">Details</a>
                                    <a class="btn btn-secondary btn-small" href="{{ route('admin.patients.show', $payment->appointment->patient) }}">Patient</a>
                                    <a class="btn btn-primary btn-small" href="{{ route('admin.payments.edit', $payment) }}"><i data-lucide="save" aria-hidden="true"></i> Update</a>
                                    <form class="delete-form" method="POST" action="{{ route('admin.payments.destroy', $payment) }}" onsubmit="return confirm('Are you sure you want to permanently delete this payment record?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-small" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
