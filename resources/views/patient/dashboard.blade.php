@extends('layouts.app')

@section('title', 'Patient Dashboard - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', $patient->patient_name)

@section('content')
    @php
        $stages = [
            'symptomState' => 'Symptom pre-check',
            'queueState' => 'QR check-in',
            'vitalsState' => 'Height & weight',
            'consultationState' => 'Consultation',
            'paymentState' => 'Payment',
            'endState' => 'Complete',
        ];
        $currentStage = 'Booking';
        foreach ($stages as $state => $label) {
            if (($journeyProgress[$state] ?? null) === 'active') {
                $currentStage = $label;
                break;
            }
        }
        if (($journeyProgress['endState'] ?? null) === 'done') {
            $currentStage = 'Complete';
        }
    @endphp
    <div class="grid patient-dashboard">
        @if ($activeAppointment)
            @include('patient.partials.booking-pass', ['appointment' => $activeAppointment])
        @endif

        @if ($journeyAppointment)
            @include('patient.queue.tracker', ['appointment' => $journeyAppointment, 'progress' => $journeyProgress])
        @endif

        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="route"></i></span>
                <div>
                    <div class="metric-value patient-stage-value" data-current-stage>{{ $currentStage }}</div>
                    <span class="muted">Current visit stage</span>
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

        <section>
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
                            @if ($activeAppointment->qrCode?->status === 'active')
                                <a class="btn btn-primary" href="{{ route('patient.queue.status', $activeAppointment) }}"><i data-lucide="qr-code"></i> Open Booking QR</a>
                            @else
                                <a class="btn btn-primary" href="{{ route('patient.payment', $activeAppointment) }}"><i data-lucide="eye"></i> View Details</a>
                            @endif
                        </div>
                    </div>
                    <a class="btn btn-secondary" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus" aria-hidden="true"></i> Book Appointment</a>
                @else
                    <p class="muted">Today's queue starts when patients show their Blossom Clinic QR at the clinic.</p>
                    <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus" aria-hidden="true"></i> Book Appointment</a>
                @endif
            </div>

        </section>


    </div>
@endsection
