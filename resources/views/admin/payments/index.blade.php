@extends('layouts.app')

@section('title', 'Payment Record - Blossom Clinic')
@section('eyebrow', 'Admin / Payment Record')
@section('page_title', 'Payment Record')

@section('content')
    <div class="grid">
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
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ $payment->appointment->patient->patient_name }}</td>
                                <td>{{ $payment->appointment->doctor->doctor_name }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td>RM {{ number_format($payment->payment_amount, 2) }}</td>
                                <td><span class="status-pill {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $payment->payment_status }}</span></td>
                                <td>{{ $payment->payment_date?->format('M d, Y h:i A') ?? '-' }}</td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small" href="{{ route('admin.payments.show', $payment) }}">View</a>
                                    <a class="btn btn-primary btn-small" href="{{ route('admin.payments.edit', $payment) }}">Update</a>
                                    <form class="delete-form" method="POST" action="{{ route('admin.payments.destroy', $payment) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-small" type="submit">Delete</button>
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
