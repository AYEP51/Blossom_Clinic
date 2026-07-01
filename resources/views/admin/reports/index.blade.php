@extends('layouts.app')

@section('title', 'Admin Report - Blossom Clinic')
@section('eyebrow', 'Admin / Report')
@section('page_title', 'Clinic Report')

@section('content')
    {{-- Admin report page: print/download consultation reports and review income. --}}
    <div class="grid">
        <section class="admin-grid">
            <div class="metric-card"><span class="metric-icon">D</span><div><div class="metric-value">RM {{ number_format($incomeToday, 2) }}</div><span class="muted">Income Today</span></div></div>
            <div class="metric-card"><span class="metric-icon">M</span><div><div class="metric-value">RM {{ number_format($incomeMonth, 2) }}</div><span class="muted">Income This Month</span></div></div>
            <div class="metric-card"><span class="metric-icon">Y</span><div><div class="metric-value">RM {{ number_format($incomeYear, 2) }}</div><span class="muted">Income This Year</span></div></div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Payment For Each Doctor</h2>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Total Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paymentByDoctor as $doctor => $total)
                                <tr>
                                    <td>{{ $doctor }}</td>
                                    <td>RM {{ number_format($total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2">No paid payment records.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">
                    <h2>Doctor Patient Handling</h2>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Patients Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($patientsHandledByDoctor as $doctor => $count)
                                <tr>
                                    <td>{{ $doctor }}</td>
                                    <td>{{ $count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2">No completed appointments yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Generated Consultation Reports</h2>
                <a class="btn btn-primary" href="{{ route('admin.reports.print') }}"><i data-lucide="printer"></i> Print All Reports</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($completedReports as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                                <td>{{ $appointment->patient->patient_name }}</td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $appointment->payment?->payment_status ?? 'pending' }}</td>
                                <td><span class="status-pill success">report generated</span></td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small" href="{{ route('admin.reports.print-one', $appointment) }}"><i data-lucide="printer"></i> Print</a>
                                    <a class="btn btn-primary btn-small" href="{{ route('admin.reports.download-one', $appointment) }}"><i data-lucide="download"></i> Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No reports generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
