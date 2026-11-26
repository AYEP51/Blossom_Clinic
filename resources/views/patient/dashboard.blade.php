@extends('layouts.app')

@section('title', 'Patient Dashboard - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', $patient->patient_name)

@section('content')
    {{-- Patient dashboard: quick overview for appointment, payment, queue, and records. --}}
    <div class="grid">
        @if ($activeAppointment?->appointment_status === 'awaiting_qr_scan')
            <section class="panel check-in-reminder" role="status">
                <span class="status-pill warning">Check-in deadline</span>
                <h2>Arrive and scan before {{ $activeAppointment->appointment_time->format('h:i A') }}</h2>
                <p>Your booking QR must be scanned at the clinic before your selected time. If you miss it, this booking and QR are cancelled automatically. You can then choose another available slot.</p>
            </section>
        @endif
        @if ($missedAppointment)
            <section class="panel check-in-reminder" role="status">
                <span class="status-pill warning">Cancelled · missed check-in</span>
                <h2>Your earlier booking was cancelled</h2>
                <p>The QR was not scanned before {{ $missedAppointment->appointment_time->format('h:i A') }}. Choose a new available time; slots already booked by other patients remain unavailable.</p>
                <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}">Choose another slot</a>
            </section>
        @endif
        @include('partials.visit-vitals', ['vitalsAppointment' => $journeyAppointment, 'vitalsTitle' => 'Your clinic measurements'])
        <section class="patient-welcome">
            <div class="welcome-icon"><i data-lucide="heart-pulse"></i></div>
            <div class="welcome-copy">
                <span class="eyebrow">Blossom Clinic · Patient portal</span>
                <h2>Your care, clearly coordinated</h2>
                <p>See each step of your visit, from symptom pre-check to consultation and medicine.</p>
            </div>
            <div class="welcome-action">
                <span>Today's visit</span>
                <strong>{{ $activeAppointment ? str_replace('_', ' ', $activeQueue?->queue_status ?? $activeAppointment->appointment_status) : ($journeyAppointment ? 'Visit complete' : 'No active appointment') }}</strong>
                <a href="{{ $activeAppointment || $journeyAppointment ? route('patient.queue.index') : route('patient.appointments.create') }}">
                    {{ $activeAppointment || $journeyAppointment ? 'Track my visit' : 'Book an appointment' }} <i data-lucide="arrow-up-right"></i>
                </a>
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Today's booking and check-in</h2>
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
                            <h2>{{ $activeAppointment->doctor?->doctor_name ?? 'Next available doctor' }}</h2>
                            <p class="muted">{{ $activeAppointment->doctor?->specialization ?? 'Assigned by queue' }}</p>
                            <p>{{ \Carbon\Carbon::parse($activeAppointment->appointment_time)->format('h:i A') }} &middot; {{ $activeAppointment->doctor?->room ?? $activeQueue?->room ?? 'Pending doctor' }}</p>
                            @if (in_array($activeAppointment->qrCode?->status, ['active','checked_in']))
                                <a class="btn btn-primary" href="{{ route('patient.queue.status', $activeAppointment) }}"><i data-lucide="qr-code"></i> Open Booking QR</a>
                            @else
                                <a class="btn btn-primary" href="{{ route('patient.payment', $activeAppointment) }}"><i data-lucide="eye"></i> View Details</a>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="muted">Today's queue starts when patients show their Blossom Clinic QR at the clinic.</p>
                    <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}">Book Appointment</a>
                @endif
            </div>

            <div class="panel">
                <div class="panel-title">
                    <h2>Quick Actions</h2>
                </div>
                <div class="quick-grid">
                    <a class="quick-action" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus"></i> Book Appointment</a>
                    <a class="quick-action" href="{{ route('patient.queue.index') }}"><i data-lucide="list-ordered"></i> My Queue</a>
                    <a class="quick-action" href="{{ $activeAppointment ? route('patient.payment', $activeAppointment) : route('patient.history') }}"><i data-lucide="credit-card"></i> Visit & invoice</a>
                    <a class="quick-action" href="{{ route('patient.records.latest') }}"><i data-lucide="file-heart"></i> Medical Records</a>
                </div>
            </div>
        </section>

        @if ($activeAppointment)
            @include('patient.partials.booking-pass', ['appointment' => $activeAppointment])
        @endif

        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="scan-qr-code"></i></span>
                <div>
                    <div class="metric-value" data-checked-in-today>{{ $checkedInToday }}</div>
                    <span class="muted">QR check-ins today</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="users-round"></i></span>
                <div>
                    <div class="metric-value" data-waiting-ahead>{{ $activeQueue?->check_in_time?->isToday() ? ($journeyProgress['waitingAhead'] ?? 0) : '—' }}</div>
                    <span class="muted">Still waiting ahead of you</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="stethoscope"></i></span>
                <div>
                    <div class="metric-value" data-now-consulting>{{ $nowServing }}</div>
                    <span class="muted">Queue consulting now</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="ticket-check"></i></span>
                <div>
                    <div class="metric-value" data-your-queue>{{ $activeQueue?->queue_number ?? '—' }}</div>
                    <span class="muted">Your queue number</span>
                </div>
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Current Queue Status</h2>
                    @if ($activeAppointment)
                        <a class="text-link" href="{{ route('patient.queue.index') }}">View Queue</a>
                    @endif
                </div>
                <div class="queue-card">
                    <div>
                        <span class="muted">Now Serving</span>
                        <span class="queue-number" data-now-serving>{{ $nowServing }}</span>
                        <span class="muted">{{ $activeQueue?->room ?? 'Waiting for room' }}</span>
                    </div>
                    <span class="queue-divider"></span>
                    <div>
                        <span class="muted">Your Number</span>
                        <span class="queue-number rose">{{ $activeQueue?->queue_number ?? ($activeQueue?->queue_status === 'awaiting_scan' ? 'Scan QR' : 'Pending') }}</span>
                        <span class="status-pill">{{ $activeQueue?->queue_status ? str_replace('_', ' ', $activeQueue->queue_status) : 'Book first' }}</span>
                    </div>
                </div>
            </div>

            <div class="panel announcement">
                <div class="panel-title">
                    <h2>Clinic Announcements</h2>
                </div>
                <strong>Reminder</strong>
                <p>Please arrive and scan your booking QR before your selected time slot. Unscanned bookings are cancelled when the slot begins; scanned visits keep their queue number.</p>
            </div>
        </section>

        @if ($journeyAppointment)
            @include('patient.queue.tracker', ['appointment' => $journeyAppointment, 'progress' => $journeyProgress])
        @endif
    </div>
@endsection
