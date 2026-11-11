@extends('layouts.app')

@section('title', 'Doctor Workroom - Blossom Clinic')
@section('eyebrow', 'Blossom Clinic · Clinical team')
@section('page_title', $doctor->doctor_name)

@section('content')
    <div class="grid doctor-dashboard">
        @include('partials.visit-vitals', ['vitalsAppointment' => $latestVitals, 'vitalsTitle' => 'Latest patient measurements'])
        <section class="role-hero doctor-hero">
            <div class="role-hero-mark"><i data-lucide="stethoscope"></i></div>
            <div class="role-hero-copy">
                <span class="eyebrow">{{ $doctor->specialization }} · {{ $doctor->room }}</span>
                <h2>Your clinical workroom</h2>
                <p>Today's appointments, checked-in patients, and consultation notes are together here.</p>
            </div>
            <div class="role-hero-meta">
                <span><i data-lucide="calendar-days"></i> {{ now()->format('l, d F Y') }}</span>
                <a class="btn btn-primary" href="{{ route('doctor.queue.index') }}"><i data-lucide="list-ordered"></i> Open patient queue</a>
            </div>
        </section>

        <section class="metric-grid doctor-stat-grid" aria-label="Today's clinical metrics">
            <article class="metric-card luxury-metric metric-lilac"><span class="metric-icon"><i data-lucide="calendar-check-2"></i></span><div><strong class="metric-value">{{ $todayAppointments }}</strong><span class="muted">Today's appointments</span><small>Excludes cancelled visits</small></div></article>
            <article class="metric-card luxury-metric metric-blue"><span class="metric-icon"><i data-lucide="hourglass"></i></span><div><strong class="metric-value">{{ $waitingQueues->where('queue_status', 'waiting')->count() }}</strong><span class="muted">Patients waiting</span><small>Checked in and ready</small></div></article>
            <article class="metric-card luxury-metric metric-rose"><span class="metric-icon"><i data-lucide="stethoscope"></i></span><div><strong class="metric-value">{{ $activeConsultationCount }}</strong><span class="muted">Open encounter</span><small>{{ $activeConsultation?->queue_number ?? 'No active consultation' }}</small></div></article>
            <article class="metric-card luxury-metric metric-sage"><span class="metric-icon"><i data-lucide="check-check"></i></span><div><strong class="metric-value">{{ $todayCompleted }}</strong><span class="muted">Visits completed</span><small>Today's consultation records</small></div></article>
            <article class="metric-card luxury-metric metric-amber"><span class="metric-icon"><i data-lucide="timer"></i></span><div><strong class="metric-value">{{ $averageConsultationMinutes !== null ? number_format($averageConsultationMinutes, 1) . ' min' : '10 min' }}</strong><span class="muted">Consultation pace</span><small>{{ $averageConsultationMinutes !== null ? 'Average from completed visits today' : 'Planning estimate until visits complete' }}</small></div></article>
        </section>

        <section class="clinical-focus-grid">
            <article class="panel clinical-focus-card">
                <div class="panel-title">
                    <div><span class="eyebrow">{{ $activeConsultation ? 'In the consultation room' : 'Next in line' }}</span><h2>{{ $activeConsultation ? 'Current patient' : 'Ready for your next patient' }}</h2></div>
                    <span class="status-pill {{ $activeConsultation ? 'warning' : 'success' }}"><i data-lucide="{{ $activeConsultation ? 'activity' : 'heart-pulse' }}"></i> {{ $activeConsultation ? 'In consultation' : ($nextPatient ? 'Ready' : 'Queue clear') }}</span>
                </div>

                @php($focusQueue = $activeConsultation ?? $nextPatient)
                @if ($focusQueue)
                    <div class="clinical-patient-summary">
                        <span class="clinical-queue-token">{{ $focusQueue->queue_number ?? '—' }}</span>
                        <div class="clinical-patient-copy">
                            <strong>{{ $focusQueue->appointment->patient->patient_name }}</strong>
                            <span>Patient #{{ $focusQueue->appointment->patient->id }}@if($focusQueue->appointment->patient->date_of_birth) · {{ $focusQueue->appointment->patient->date_of_birth->age }} years @endif</span>
                            <small>{{ $focusQueue->appointment->appointment_time->format('h:i A') }} appointment · {{ $focusQueue->room ?? $doctor->room }}</small>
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
                            <span class="muted">Checked in at {{ $focusQueue->check_in_time?->format('h:i A') ?? 'the clinic station' }} · next in arrival order</span>
                        @endif
                    </div>
                @else
                    <div class="doctor-empty-focus">
                        <span class="empty-focus-icon"><i data-lucide="coffee"></i></span>
                        <div><strong>All caught up</strong><p>No checked-in patients are waiting for this room. The queue will appear here as patients arrive.</p></div>
                    </div>
                @endif
            </article>

            <article class="panel doctor-flow-panel">
                <div class="panel-title"><div><span class="eyebrow">Patient journey</span><h2>Clinic flow</h2></div><span class="status-pill success">{{ $doctor->room }}</span></div>
                <div class="doctor-flow-list">
                    <div class="doctor-flow-row"><span class="admin-flow-icon blue"><i data-lucide="list-ordered"></i></span><span><strong>{{ $waitingQueues->where('queue_status', 'waiting')->count() }}</strong><small>Waiting for this room</small></span><span class="flow-arrow">›</span></div>
                    <div class="doctor-flow-row"><span class="admin-flow-icon rose"><i data-lucide="stethoscope"></i></span><span><strong>{{ $activeConsultationCount }}</strong><small>Consultation in progress</small></span><span class="flow-arrow">›</span></div>
                    <div class="doctor-flow-row"><span class="admin-flow-icon sage"><i data-lucide="file-heart"></i></span><span><strong>{{ $todayCompleted }}</strong><small>Notes and prescriptions saved</small></span><i data-lucide="check" class="flow-complete"></i></div>
                </div>
                <div class="doctor-flow-footer"><i data-lucide="info"></i><span>Queue order follows the time each patient checks in. A consultation is recorded complete when its note is saved.</span></div>
            </article>
        </section>

        <section class="panel">
            <div class="panel-title">
                <div><span class="eyebrow">Checked-in patients</span><h2>Today's queue</h2></div>
                <a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.index') }}"><i data-lucide="arrow-up-right"></i> Manage queue</a>
            </div>
            <div class="doctor-queue-list">
                @forelse ($waitingQueues->take(6) as $queue)
                    <a class="doctor-queue-row" href="{{ route('doctor.queue.show', $queue) }}">
                        <span class="doctor-row-token">{{ $queue->queue_number ?? '—' }}</span>
                        <span class="doctor-row-patient"><strong>{{ $queue->appointment->patient->patient_name }}</strong><small>Checked in {{ $queue->check_in_time?->format('h:i A') ?? '—' }} · {{ $queue->appointment->appointment_time->format('h:i A') }} appointment</small></span>
                        <span class="status-pill {{ in_array($queue->queue_status, ['called', 'in_consultation'], true) ? 'warning' : 'success' }}">{{ str_replace('_', ' ', $queue->queue_status) }}</span>
                        <i data-lucide="chevron-right"></i>
                    </a>
                @empty
                    <div class="empty-state"><i data-lucide="list-ordered"></i><strong>No patients checked in</strong><span>Patients appear here after their clinic QR is scanned.</span></div>
                @endforelse
            </div>
        </section>

        <section class="panel doctor-tools-panel">
            <div class="panel-title"><div><span class="eyebrow">Your clinical tools</span><h2>Continue your work</h2></div></div>
            <div class="management-links doctor-management-links">
                <a href="{{ route('doctor.appointments.index') }}"><span class="management-icon lilac"><i data-lucide="calendar-days"></i></span><span><strong>Appointment list</strong><small>Review bookings and patient pre-checks</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('doctor.records.index') }}"><span class="management-icon sage"><i data-lucide="file-clock"></i></span><span><strong>Medical records</strong><small>Review diagnoses, treatment and follow-ups</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('doctor.profile') }}"><span class="management-icon rose"><i data-lucide="stethoscope"></i></span><span><strong>Clinical profile</strong><small>Update your room and contact information</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
            </div>
        </section>
    </div>
@endsection
