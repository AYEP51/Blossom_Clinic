@extends('layouts.app')

@section('title', 'Admin Dashboard - Blossom Clinic')
@section('eyebrow', 'Clinic Administration')
@section('page_title', 'Operations Dashboard')

@section('content')
    <div class="grid">
        <section class="admin-grid">
            <div class="metric-card">
                <span class="metric-icon">RM</span>
                <div>
                    <div class="metric-value">RM {{ number_format($incomeToday, 2) }}</div>
                    <span class="muted">Income Today</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">M</span>
                <div>
                    <div class="metric-value">RM {{ number_format($incomeMonth, 2) }}</div>
                    <span class="muted">Income This Month</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">Y</span>
                <div>
                    <div class="metric-value">RM {{ number_format($incomeYear, 2) }}</div>
                    <span class="muted">Income This Year</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">P</span>
                <div>
                    <div class="metric-value">{{ $patientCount }}</div>
                    <span class="muted">Patient Accounts</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">DR</span>
                <div>
                    <div class="metric-value">{{ $doctorCount }}</div>
                    <span class="muted">Doctor Accounts</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">Q</span>
                <div>
                    <div class="metric-value">{{ $waitingCount }}</div>
                    <span class="muted">Active Queue</span>
                </div>
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Admin Management</h2>
                </div>
                <div class="quick-grid">
                    <a class="quick-action" href="{{ route('admin.patients.index') }}">Patient Account</a>
                    <a class="quick-action" href="{{ route('admin.doctors.index') }}">Doctor Account</a>
                    <a class="quick-action" href="{{ route('admin.appointments.index') }}">Appointment Details</a>
                    <a class="quick-action" href="{{ route('admin.queue.index') }}">Patient Queue</a>
                    <a class="quick-action" href="{{ route('admin.payments.index') }}">Payment Record</a>
                    <a class="quick-action" href="{{ route('admin.reports.index') }}">Generate Report</a>
                </div>
            </div>

            <div class="panel announcement">
                <h2>Clinic Summary</h2>
                <p>Total paid collection is RM {{ number_format($paidTotal, 2) }}. Completed consultations: {{ $completedCount }}.</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Recent Appointments</h2>
                <a class="text-link" href="{{ route('admin.appointments.index') }}">View all</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Payment</th>
                            <th>Queue</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($appointments as $appointment)
                            <tr>
                                <td>{{ $appointment->patient->patient_name }}</td>
                                <td>{{ $appointment->doctor->doctor_name }}</td>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                                <td>{{ $appointment->payment?->payment_status ?? 'pending' }}</td>
                                <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
