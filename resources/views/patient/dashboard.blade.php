@extends('layouts.app')

@section('title', 'Patient Dashboard - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', $patient->patient_name)

@section('content')
    <div class="grid">
        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Upcoming Appointment</h2>
                    <span class="status-pill">{{ $activeAppointment?->appointment_status ? str_replace('_', ' ', $activeAppointment->appointment_status) : 'No active booking' }}</span>
                </div>

                @if ($activeAppointment)
                    <div class="appointment-card">
                        <div class="date-badge">
                            <span>{{ $activeAppointment->appointment_date->format('M') }}</span>
                            <strong>{{ $activeAppointment->appointment_date->format('d') }}</strong>
                            <span>{{ $activeAppointment->appointment_date->format('D') }}</span>
                        </div>
                        <div>
                            <h2>{{ $activeAppointment->doctor->doctor_name }}</h2>
                            <p class="muted">{{ $activeAppointment->doctor->specialization }}</p>
                            <p>{{ \Carbon\Carbon::parse($activeAppointment->appointment_time)->format('h:i A') }} · {{ $activeAppointment->doctor->room }}</p>
                            <a class="btn btn-primary" href="{{ route('patient.payment', $activeAppointment) }}">View Details</a>
                        </div>
                    </div>
                @else
                    <p class="muted">Book your next appointment and complete the symptom pre-check to receive a queue slot.</p>
                    <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}">Book Appointment</a>
                @endif
            </div>

            <div class="panel">
                <div class="panel-title">
                    <h2>Quick Actions</h2>
                </div>
                <div class="quick-grid">
                    <a class="quick-action" href="{{ route('patient.appointments.create') }}">Book Appointment</a>
                    <a class="quick-action" href="{{ $activeAppointment ? route('patient.queue.status', $activeAppointment) : route('patient.dashboard') }}">My Queue</a>
                    <a class="quick-action" href="{{ $activeAppointment ? route('patient.payment', $activeAppointment) : route('patient.history') }}">Make Payment</a>
                    <a class="quick-action" href="{{ route('patient.records.latest') }}">Medical Records</a>
                </div>
            </div>
        </section>

        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon">A</span>
                <div>
                    <div class="metric-value">{{ $upcomingCount }}</div>
                    <span class="muted">Upcoming Appointments</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">Q</span>
                <div>
                    <div class="metric-value">{{ $activeQueue?->queue_number ?? '-' }}</div>
                    <span class="muted">Queue Number</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">C</span>
                <div>
                    <div class="metric-value">{{ $completedCount }}</div>
                    <span class="muted">Completed Appointments</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">RM</span>
                <div>
                    <div class="metric-value">RM {{ number_format($outstandingPayment, 2) }}</div>
                    <span class="muted">Outstanding Payment</span>
                </div>
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Current Queue Status</h2>
                    @if ($activeAppointment)
                        <a class="text-link" href="{{ route('patient.queue.status', $activeAppointment) }}">View Queue</a>
                    @endif
                </div>
                <div class="queue-card">
                    <div>
                        <span class="muted">Now Serving</span>
                        <span class="queue-number">{{ $nowServing }}</span>
                        <span class="muted">{{ $activeAppointment?->doctor->room ?? 'Room 2' }}</span>
                    </div>
                    <span class="queue-divider"></span>
                    <div>
                        <span class="muted">Your Number</span>
                        <span class="queue-number rose">{{ $activeQueue?->queue_number ?? 'Pending' }}</span>
                        <span class="status-pill">{{ $activeQueue?->queue_status ? str_replace('_', ' ', $activeQueue->queue_status) : 'Book first' }}</span>
                    </div>
                </div>
            </div>

            <div class="panel announcement">
                <div class="panel-title">
                    <h2>Clinic Announcements</h2>
                </div>
                <strong>Reminder</strong>
                <p>Please arrive 15 minutes before your appointment time and scan the physical QR code at the reception counter.</p>
            </div>
        </section>
    </div>
@endsection
