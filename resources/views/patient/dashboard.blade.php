@extends('layouts.app')

@section('title', 'Patient Dashboard - Blossom Clinic')
@section('eyebrow', 'Patient Portal')
@section('page_title', 'Dashboard')

@section('content')
    @php
        $dynamicSteps = $journeyProgress['steps'] ?? [];
        $currentStage = $journeyAppointment ? 'Booking' : 'Ready';
        foreach ($dynamicSteps as $step) {
            if (($step['state'] ?? null) === 'active') {
                $currentStage = $step['title'];
                break;
            }
        }
        if ($journeyAppointment && ($journeyProgress['endState'] ?? null) === 'done') {
            $currentStage = 'Complete';
        }
        $firstName = \Illuminate\Support\Str::before(auth()->user()->preferredDisplayName(), ' ');
        $hour = now()->hour;
        $timeGreeting = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
        $payPending = $activeAppointment && $activeAppointment->medicalRecord && $activeAppointment->payment?->payment_status === 'pending';
    @endphp

    <div class="grid patient-dashboard">
        @include('partials.sakura-hero', [
            'greeting' => $timeGreeting . ', ' . $firstName . '!',
            'subtitle' => 'Your active queue, clinic flow, and latest visits at a glance.',
            'ctaUrl' => route('patient.appointments.create'),
            'ctaLabel' => 'Book Appointment',
            'ctaIcon' => 'calendar-plus',
        ])

        <section class="kpi-strip kpi-strip-slim kpi-strip-5" aria-label="Primary visit metrics">
            <article class="metric-card {{ $outstandingPayment > 0 ? 'is-pending-glow' : 'is-paid-glow' }}">
                <span class="metric-icon"><i data-lucide="wallet"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">RM {{ number_format((float) $outstandingPayment, 2) }}</div>
                    <span class="muted">Outstanding Payment</span>
                    @if ($payPending)
                        <a class="kpi-mini-link" href="{{ route('patient.payment', $activeAppointment) }}">Pay Now &rarr;</a>
                    @elseif ($outstandingPayment > 0)
                        <a class="kpi-mini-link" href="{{ route('patient.payments.index') }}">Pay Now &rarr;</a>
                    @else
                        <small>All bills settled</small>
                    @endif
                </div>
            </article>

            <article class="metric-card kpi-glow-violet">
                <span class="metric-icon"><i data-lucide="route"></i></span>
                <div class="kpi-body">
                    <div class="metric-value patient-stage-value" data-current-stage>{{ $currentStage }}</div>
                    <span class="muted">Current visit stage</span>
                    <small>{{ $journeyAppointment ? $journeyAppointment->serviceTypeLabel() : 'Ready for visit' }}</small>
                </div>
            </article>

            <article class="metric-card kpi-glow-rose">
                <span class="metric-icon"><i data-lucide="calendar-check-2"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $appointments->count() }}</div>
                    <span class="muted">Bookings &amp; Active Slot</span>
                    @if ($activeAppointment)
                        <small>{{ $activeAppointment->slotWindowLabel() }}</small>
                    @else
                        <a class="kpi-mini-link" href="{{ route('patient.appointments.create') }}">Book &rarr;</a>
                    @endif
                </div>
            </article>

            <article class="metric-card kpi-glow-sky">
                <span class="metric-icon"><i data-lucide="file-heart"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $recordsCount ?? $completedCount }}</div>
                    <span class="muted">Medical Records</span>
                    <small>{{ $completedCount }} completed visit{{ $completedCount === 1 ? '' : 's' }}</small>
                </div>
            </article>

            <article class="metric-card {{ $activeQueue?->queue_number ? 'is-paid-glow' : 'kpi-glow-teal' }}">
                <span class="metric-icon"><i data-lucide="ticket-check"></i></span>
                <div class="kpi-body">
                    <div class="metric-value" data-your-queue>{{ $activeQueue?->queue_number ?? '—' }}</div>
                    <span class="muted">Your queue number</span>
                    <small>Ahead: <strong data-waiting-ahead>{{ $activeQueue?->check_in_time?->isToday() ? ($journeyProgress['waitingAhead'] ?? 0) : '—' }}</strong> · Serving: <strong data-now-consulting>{{ $nowServing }}</strong></small>
                </div>
            </article>
        </section>

        @if (!empty($upcomingFollowUps) && $upcomingFollowUps->isNotEmpty())
            <section class="slim-alert-ribbon is-followup is-structured" role="status" aria-label="Follow-Up Appointment Reminder">
                <div class="slim-alert-top">
                    <div class="slim-alert-lead">
                        <span class="slim-alert-icon"><i data-lucide="calendar-clock" aria-hidden="true"></i></span>
                        <span class="status-pill pill-compact warning">Follow-Up Appointment Reminder</span>
                    </div>
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create') }}">Book Follow-Up Slot</a>
                </div>
                <div class="slim-alert-list">
                    @foreach ($upcomingFollowUps as $followUpRecord)
                        @php($followDate = $followUpRecord->follow_up_date ?? $followUpRecord->follow_up_at)
                        <div class="slim-alert-row">
                            <strong>{{ $followDate->format('l, d M Y') }}</strong>
                            <span class="muted">{{ $followUpRecord->doctor?->doctor_name ?? 'Blossom Clinic Doctor' }} · {{ $followUpRecord->appointment?->serviceTypeLabel() ?? 'Consultation' }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($upcomingAdvanceBookings) && $upcomingAdvanceBookings->isNotEmpty())
            <section class="slim-alert-ribbon is-emerald is-structured" role="status" aria-label="Upcoming Advance Bookings">
                <div class="slim-alert-top">
                    <div class="slim-alert-lead">
                        <span class="slim-alert-icon"><i data-lucide="calendar-days" aria-hidden="true"></i></span>
                        <span class="status-pill pill-compact success">Upcoming Advance Booking</span>
                    </div>
                </div>
                <div class="slim-alert-list">
                    @foreach ($upcomingAdvanceBookings as $adv)
                        <div class="slim-alert-row">
                            <strong>{{ $adv->appointment_date->format('D, d M Y') }} · {{ $adv->slotWindowLabel() }}</strong>
                            <span class="muted">{{ $adv->serviceTypeLabel() }}</span>
                            <a class="kpi-mini-link" href="{{ route('patient.queue.status', $adv) }}">View QR &rarr;</a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @include('partials.qr-window-alert', ['pendingVisit' => $activeAppointment, 'missedVisit' => $missedAppointment])

        @if ($journeyAppointment)
            @include('patient.queue.tracker', ['appointment' => $journeyAppointment, 'progress' => $journeyProgress])
        @endif

        @include('partials.visit-vitals', [
            'vitalsAppointment' => $latestVitalsAppointment ?? $journeyAppointment,
            'vitalsTitle' => 'Health Snapshot',
            'showLabStatus' => true,
            'clinicalSummary' => $latestClinicalSummary,
        ])

        @if ($activeAppointment)
            @include('patient.partials.booking-pass', ['appointment' => $activeAppointment])
        @endif

        <article class="panel panel-slim">
            <div class="panel-title">
                <h2>Recent Visits</h2>
                <a class="text-link" href="{{ route('patient.appointments.index') }}">View All &rarr;</a>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Visit Type</th>
                            <th>Doctor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($recentAppointments ?? $appointments->take(5)) as $item)
                            <tr>
                                <td class="nowrap-cell"><strong>{{ $item->appointment_date->format('d M Y') }}</strong> · <span class="muted">{{ $item->slotWindowLabel() }}</span></td>
                                <td><span class="status-pill pill-compact {{ $item->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $item->serviceTypeLabel() }}</span></td>
                                <td>{{ $item->doctor?->doctor_name ?? 'Assigned by queue' }}</td>
                                <td><span class="status-pill pill-compact {{ $item->appointment_status === 'completed' ? 'success' : ($item->appointment_status === 'cancelled' ? 'warning' : '') }}">{{ $item->careStatus() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No clinic visits yet. Book a 2-hour slot to begin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </div>
@endsection
