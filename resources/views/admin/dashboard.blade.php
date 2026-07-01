@extends('layouts.app')

@section('title', 'Admin Dashboard - Blossom Clinic')
@section('eyebrow', 'Clinic Administration')
@section('page_title', 'Operations Dashboard')

@section('content')
    {{-- Admin dashboard: income, graph analytics, queue, patient, and doctor summary. --}}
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

        <section class="panel">
            <div class="panel-title">
                <h2>Profit Analytics</h2>
                <span class="status-pill success">{{ $graphMonth }} {{ $graphYear }}</span>
            </div>
            <div class="graph-summary">
                <div><span>Year</span><strong>{{ $graphYear }}</strong></div>
                <div><span>Month</span><strong>{{ $graphMonth }}</strong></div>
                <div><span>Sales</span><strong>{{ $graphSales }}</strong></div>
                <div><span>Patients</span><strong>{{ $graphPatients }}</strong></div>
                <div><span>Profit</span><strong>RM {{ number_format($graphProfit, 2) }}</strong></div>
            </div>
            @php
                $chartWidth = 720;
                $chartHeight = 220;
                $padding = 28;
                $maxIncome = max(1, $dailyGraph->max('profit'));
                $graphItems = $dailyGraph->values();
                $pointCount = max(1, $graphItems->count() - 1);
                $points = $graphItems->map(function ($item, $index) use ($chartWidth, $chartHeight, $padding, $maxIncome, $pointCount) {
                    $x = $padding + (($chartWidth - ($padding * 2)) * ($index / $pointCount));
                    $y = ($chartHeight - $padding) - (($chartHeight - ($padding * 2)) * ($item['profit'] / $maxIncome));

                    return ['x' => $x, 'y' => $y, 'item' => $item];
                });
                $linePoints = $points->map(fn ($point) => round($point['x'], 2) . ',' . round($point['y'], 2))->implode(' ');
            @endphp
            <!-- Admin dashboard line chart: hover or touch each point to view date, sales, patient, and profit details. -->
            <div class="line-chart-card">
                <svg class="line-chart" viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" role="img" aria-label="Profit analytics line chart">
                    <line x1="{{ $padding }}" y1="{{ $chartHeight - $padding }}" x2="{{ $chartWidth - $padding }}" y2="{{ $chartHeight - $padding }}" />
                    <line x1="{{ $padding }}" y1="{{ $padding }}" x2="{{ $padding }}" y2="{{ $chartHeight - $padding }}" />
                    <polyline points="{{ $linePoints }}" />
                    @foreach ($points as $point)
                        <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="5">
                            <title>{{ $point['item']['date'] }} | Sales: {{ $point['item']['sales'] }} | Patients: {{ $point['item']['patients'] }} | Profit: RM {{ number_format($point['item']['profit'], 2) }}</title>
                        </circle>
                    @endforeach
                </svg>

                @foreach ($points as $point)
                    <button class="line-hotspot" type="button" style="left: {{ ($point['x'] / $chartWidth) * 100 }}%; top: {{ ($point['y'] / $chartHeight) * 100 }}%;">
                        <span class="line-tooltip">{{ $point['item']['date'] }}<br>Sales: {{ $point['item']['sales'] }}<br>Patients: {{ $point['item']['patients'] }}<br>Profit: RM {{ number_format($point['item']['profit'], 2) }}</span>
                    </button>
                @endforeach
            </div>
            <div class="line-chart-labels">
                @foreach ($dailyGraph as $item)
                    <span>{{ $item['label'] }}</span>
                @endforeach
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

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Recent Patient Accounts</h2>
                    <a class="text-link" href="{{ route('admin.patients.index') }}">View all</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Patient</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($patients as $patient)
                                <tr>
                                    <td><strong>#{{ $patient->id }}</strong></td>
                                    <td>{{ $patient->patient_name }}<br><span class="muted">{{ $patient->email }}</span></td>
                                    <td>{{ $patient->phone_number }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">
                    <h2>Doctor Load Today</h2>
                    <a class="text-link" href="{{ route('admin.doctors.index') }}">View all</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Doctor</th>
                                <th>Room</th>
                                <th>Patients</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($doctorWorkload as $doctor)
                                <tr>
                                    <td><strong>#{{ $doctor->id }}</strong></td>
                                    <td>{{ $doctor->doctor_name }}<br><span class="muted">{{ $doctor->specialization }}</span></td>
                                    <td>{{ $doctor->room }}</td>
                                    <td>{{ $doctor->appointments_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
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
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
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
