@extends('layouts.app')

@section('title', 'Doctor Workroom - Blossom Clinic')
@section('eyebrow', 'Clinical Team')
@section('page_title', 'Doctor Workroom')

@section('content')
    @php
        $hour = now()->hour;
        $timeGreeting = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
        $focusQueue = $activeConsultation ?? $nextPatient;
        $waitingTotal = $waitingQueues->where('queue_status', 'waiting')->count();
    @endphp

    <div class="grid doctor-dashboard">
        @include('partials.sakura-hero', [
            'greeting' => $timeGreeting . ', ' . $doctor->doctor_name . '!',
            'subtitle' => "Here's your clinical summary and live patient queue for today.",
            'badge' => now()->format('D, d M Y') . ' · ' . $doctor->room,
            'ctaUrl' => route('doctor.queue.index'),
            'ctaLabel' => 'Open Queue Manager',
            'ctaIcon' => 'list-ordered',
        ])

        <section class="kpi-strip" aria-label="Today's clinical metrics">
            <article class="metric-card">
                <span class="metric-icon"><i data-lucide="calendar-check-2"></i></span>
                <div>
                    <div class="metric-value">{{ $todayAppointments }}</div>
                    <span class="muted">Patients Today</span>
                    <small>Excludes cancelled visits</small>
                </div>
            </article>
            <article class="metric-card kpi-card-highlight">
                <span class="metric-icon"><i data-lucide="hourglass"></i></span>
                <div>
                    <div class="metric-value">{{ $outpatientWaitingCount + $checkupWaitingCount }}</div>
                    <span class="muted">Waiting Queue</span>
                    <small>{{ $outpatientWaitingCount }} Outpatient · {{ $checkupWaitingCount }} Checkup</small>
                </div>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><i data-lucide="check-check"></i></span>
                <div>
                    <div class="metric-value">{{ $todayCompleted }}</div>
                    <span class="muted">Visits Completed</span>
                    <small>Today's saved reports</small>
                </div>
            </article>
            <article class="metric-card">
                <span class="metric-icon"><i data-lucide="timer"></i></span>
                <div>
                    <div class="metric-value">{{ $averageConsultationMinutes !== null ? number_format($averageConsultationMinutes, 1) . ' min' : '10 min' }}</div>
                    <span class="muted">Consultation Pace</span>
                    <small>{{ $averageConsultationMinutes !== null ? 'Completed average today' : 'Planning estimate' }}</small>
                </div>
            </article>
        </section>

        <section class="clinical-focus-grid">
            <article class="panel clinical-focus-card">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">{{ $activeConsultation ? 'In consultation room' : 'Next in line (FCFS)' }}</span>
                        <h2>{{ $activeConsultation ? 'Current patient' : 'Ready for your next patient' }}</h2>
                    </div>
                    <span class="status-pill {{ $activeConsultation ? 'warning' : 'success' }}">
                        <i data-lucide="{{ $activeConsultation ? 'activity' : 'heart-pulse' }}"></i>
                        {{ $activeConsultation ? 'In consultation' : ($nextPatient ? 'Ready' : 'Queue clear') }}
                    </span>
                </div>

                @if ($focusQueue)
                    <div class="clinical-patient-summary">
                        <span class="clinical-queue-token">{{ $focusQueue->queue_number ?? '—' }}</span>
                        <div class="clinical-patient-copy">
                            <strong>{{ $focusQueue->appointment->patient->patient_name }}</strong>
                            <span>Patient #{{ $focusQueue->appointment->patient->id }}@if($focusQueue->appointment->patient->date_of_birth) · {{ $focusQueue->appointment->patient->date_of_birth->age }} years @endif · <span class="status-pill {{ $focusQueue->appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $focusQueue->appointment->serviceTypeLabel() }}</span></span>
                            <small>{{ $focusQueue->appointment->slotWindowLabel() }} · {{ $focusQueue->room ?? $doctor->room }}</small>
                        </div>
                        <i class="clinical-patient-icon" data-lucide="user-round"></i>
                    </div>
                    <div class="symptom-preview">
                        <span>Symptom pre-check</span>
                        <div>
                            @forelse (collect($focusQueue->appointment->symptom_details ?? [])->take(4) as $symptom)
                                <span class="symptom-chip">{{ $symptom }}</span>
                            @empty
                                <span class="muted">No symptom details were added.</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="clinical-focus-actions">
                        @if ($activeConsultation)
                            <a class="btn btn-primary" href="{{ route('doctor.queue.show', $activeConsultation) }}"><i data-lucide="file-pen-line"></i> Continue consultation</a>
                            <span class="muted">Complete the clinical note before calling another patient.</span>
                        @else
                            <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                                @csrf
                                <button class="btn btn-primary" type="submit"><i data-lucide="megaphone"></i> Call {{ $focusQueue->queue_number }}</button>
                            </form>
                            <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                                @csrf
                                <input type="hidden" name="service_type" value="outpatient">
                                <button class="btn btn-secondary btn-small" type="submit">Next Outpatient ({{ $outpatientWaitingCount }})</button>
                            </form>
                            <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                                @csrf
                                <input type="hidden" name="service_type" value="medical_checkup">
                                <button class="btn btn-secondary btn-small" type="submit">Next Medical Checkup ({{ $checkupWaitingCount }})</button>
                            </form>
                            <span class="muted">Checked in at {{ $focusQueue->check_in_time?->format('h:i A') ?? 'reception' }} · FCFS order</span>
                        @endif
                    </div>
                @else
                    <div class="doctor-empty-focus">
                        <span class="empty-focus-icon"><i data-lucide="coffee"></i></span>
                        <div><strong>All caught up</strong><p>No checked-in patients are waiting for this room. New arrivals appear here automatically.</p></div>
                    </div>
                @endif
            </article>

            <div class="grid" style="gap:16px;">
                <article class="panel doctor-flow-panel">
                    <div class="panel-title"><div><span class="eyebrow">Patient journey</span><h2>Clinic flow</h2></div><span class="status-pill success">{{ $doctor->room }}</span></div>
                    <div class="doctor-flow-list">
                        <div class="doctor-flow-row"><span class="admin-flow-icon blue"><i data-lucide="list-ordered"></i></span><span><strong>{{ $waitingTotal }}</strong><small>Waiting ({{ $outpatientWaitingCount }} Outpatient · {{ $checkupWaitingCount }} Checkup)</small></span><span class="flow-arrow">›</span></div>
                        <div class="doctor-flow-row"><span class="admin-flow-icon rose"><i data-lucide="stethoscope"></i></span><span><strong>{{ $activeConsultationCount }}</strong><small>Consultation in progress</small></span><span class="flow-arrow">›</span></div>
                        <div class="doctor-flow-row"><span class="admin-flow-icon sage"><i data-lucide="file-heart"></i></span><span><strong>{{ $todayCompleted }}</strong><small>Notes, fees and prescriptions saved</small></span><i data-lucide="check" class="flow-complete"></i></div>
                    </div>
                </article>

                <article class="care-promo-card">
                    <div>
                        <span class="eyebrow">Clinical Shortcuts</span>
                        <h3>Better Care, Brighter Tomorrow</h3>
                        <p>Review Outpatient &amp; Medical Checkup screening findings cleanly and set custom RM billing or optional follow-up dates.</p>
                    </div>
                    <div class="action-bar">
                        <a class="btn btn-primary btn-small" href="{{ route('doctor.appointments.index') }}">Appointments</a>
                        <a class="btn btn-secondary btn-small" href="{{ route('doctor.records.index') }}">History Report</a>
                    </div>
                </article>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <div><span class="eyebrow">Checked-in patients · FCFS</span><h2>Today's queue</h2></div>
                <div class="action-bar">
                    <a class="btn {{ !$serviceType ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.dashboard') }}">All</a>
                    <a class="btn {{ $serviceType === 'outpatient' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.dashboard', ['service_type' => 'outpatient']) }}">Outpatient ({{ $outpatientQueues->count() }})</a>
                    <a class="btn {{ $serviceType === 'medical_checkup' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.dashboard', ['service_type' => 'medical_checkup']) }}">Medical Checkup ({{ $checkupQueues->count() }})</a>
                    <a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.index') }}"><i data-lucide="arrow-up-right"></i> Manage queue</a>
                </div>
            </div>
            <div class="doctor-queue-list">
                @forelse ($waitingQueues->take(8) as $queue)
                    <a class="doctor-queue-row" href="{{ route('doctor.queue.show', $queue) }}">
                        <span class="doctor-row-token">{{ $queue->queue_number ?? '—' }}</span>
                        <span class="doctor-row-patient"><strong>{{ $queue->appointment->patient->patient_name }}</strong><small>Checked in {{ $queue->check_in_time?->format('h:i A') ?? '—' }} · {{ $queue->appointment->slotWindowLabel() }}</small></span>
                        <span class="status-pill {{ $queue->appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $queue->appointment->serviceTypeLabel() }}</span>
                        <span class="status-pill {{ in_array($queue->queue_status, ['called', 'in_consultation'], true) ? 'warning' : 'success' }}">{{ str_replace('_', ' ', $queue->queue_status) }}</span>
                        <i data-lucide="chevron-right"></i>
                    </a>
                @empty
                    <div class="empty-state"><i data-lucide="list-ordered"></i><strong>No patients checked in</strong><span>Patients appear here after their clinic QR is scanned.</span></div>
                @endforelse
            </div>
        </section>

        <section class="panel doctor-tools-panel">
            <div class="panel-title"><div><span class="eyebrow">Your clinical tools</span><h2>Quick Actions</h2></div></div>
            <div class="management-links doctor-management-links">
                <a href="{{ route('doctor.queue.index') }}"><span class="management-icon rose"><i data-lucide="stethoscope"></i></span><span><strong>Start consultation</strong><small>Call waiting Outpatient &amp; Checkup queues</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('doctor.appointments.index') }}"><span class="management-icon lilac"><i data-lucide="calendar-days"></i></span><span><strong>Appointment list</strong><small>Review bookings and patient pre-checks</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('doctor.records.index') }}"><span class="management-icon sage"><i data-lucide="file-clock"></i></span><span><strong>Medical records</strong><small>Print &amp; download clinical reports</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('doctor.profile') }}"><span class="management-icon amber"><i data-lucide="user-round-cog"></i></span><span><strong>Clinical profile</strong><small>Update your room and contact info</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
            </div>
        </section>
    </div>
@endsection
