@extends('layouts.app')

@section('title', 'Patient Dashboard - Blossom Clinic')
@section('eyebrow', 'Patient Portal')
@section('page_title', 'Dashboard')

@section('content')
    @php
        $dynamicSteps = $journeyProgress['steps'] ?? [];
        $currentStage = 'Booking';
        foreach ($dynamicSteps as $step) {
            if (($step['state'] ?? null) === 'active') {
                $currentStage = $step['title'];
                break;
            }
        }
        if (($journeyProgress['endState'] ?? null) === 'done') {
            $currentStage = 'Complete';
        }
        $firstName = \Illuminate\Support\Str::before($patient->patient_name, ' ');
        $hour = now()->hour;
        $timeGreeting = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
        $initials = collect(explode(' ', $patient->patient_name))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('');
        $payPending = $activeAppointment && $activeAppointment->medicalRecord && $activeAppointment->payment?->payment_status === 'pending';
    @endphp

    <div class="grid patient-dashboard">
        @include('partials.sakura-hero', [
            'greeting' => $timeGreeting . ', ' . $firstName . '!',
            'subtitle' => 'May your day be healthy and happy ✨',
            'ctaUrl' => route('patient.appointments.create'),
            'ctaLabel' => 'Book Appointment',
            'ctaIcon' => 'calendar-plus',
        ])

        @if (!empty($upcomingFollowUps) && $upcomingFollowUps->isNotEmpty())
            <section class="panel check-in-reminder" role="status" style="border-color:#e11d74;background:#fff4f8;">
                <span class="status-pill warning"><i data-lucide="calendar-clock" aria-hidden="true"></i> Follow-Up Appointment Reminder</span>
                @foreach ($upcomingFollowUps as $followUpRecord)
                    @php($followDate = $followUpRecord->follow_up_date ?? $followUpRecord->follow_up_at)
                    <div style="margin-top:8px;">
                        <h2>Follow-up scheduled for {{ $followDate->format('l, d M Y') }}</h2>
                        <p class="muted">With {{ $followUpRecord->doctor?->doctor_name ?? 'Blossom Clinic Doctor' }} ({{ $followUpRecord->appointment?->serviceTypeLabel() ?? 'Consultation' }}){{ $followUpRecord->notes ? ' — '.$followUpRecord->notes : '' }}</p>
                    </div>
                @endforeach
                <div class="action-bar" style="margin-top:10px;">
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create') }}">Book Follow-Up Slot</a>
                    <a class="btn btn-secondary btn-small" href="{{ route('patient.records.index') }}">View Past Records</a>
                </div>
            </section>
        @endif

        @if ($activeAppointment)
            @include('patient.partials.booking-pass', ['appointment' => $activeAppointment])
        @endif

        @if ($journeyAppointment)
            @include('patient.queue.tracker', ['appointment' => $journeyAppointment, 'progress' => $journeyProgress])
        @endif

        <section class="kpi-strip">
            <article class="metric-card kpi-card-highlight">
                <span class="metric-icon"><i data-lucide="wallet"></i></span>
                <div style="flex:1;min-width:0;">
                    <div class="metric-value">RM {{ number_format((float) $outstandingPayment, 2) }}</div>
                    <span class="muted">Outstanding Payment</span>
                    @if ($payPending)
                        <div style="margin-top:6px;">
                            <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $activeAppointment) }}">Pay Now &rarr;</a>
                        </div>
                    @elseif ($outstandingPayment > 0)
                        <div style="margin-top:6px;">
                            <a class="btn btn-primary btn-small" href="{{ route('patient.payments.index') }}">Pay Now &rarr;</a>
                        </div>
                    @endif
                </div>
            </article>

            <article class="metric-card">
                <span class="metric-icon"><i data-lucide="route"></i></span>
                <div>
                    <div class="metric-value patient-stage-value" data-current-stage>{{ $currentStage }}</div>
                    <span class="muted">Current visit stage</span>
                    <small>{{ $journeyAppointment ? $journeyAppointment->serviceTypeLabel() : 'Ready for next visit' }}</small>
                </div>
            </article>

            <article class="metric-card">
                <span class="metric-icon"><i data-lucide="file-heart"></i></span>
                <div>
                    <div class="metric-value">{{ $recordsCount ?? $completedCount }}</div>
                    <span class="muted">Medical Records</span>
                    <small>{{ $completedCount }} completed visits</small>
                </div>
            </article>

            <article class="metric-card">
                <span class="metric-icon"><i data-lucide="ticket-check"></i></span>
                <div>
                    <div class="metric-value" data-your-queue>{{ $activeQueue?->queue_number ?? '—' }}</div>
                    <span class="muted">Your queue number</span>
                    <small>Ahead: <strong data-waiting-ahead>{{ $activeQueue?->check_in_time?->isToday() ? ($journeyProgress['waitingAhead'] ?? 0) : '—' }}</strong> · Serving: <strong data-now-consulting>{{ $nowServing }}</strong></small>
                </div>
            </article>
        </section>

        @include('partials.qr-window-alert', ['pendingVisit' => $activeAppointment, 'missedVisit' => $missedAppointment])

        <section class="bento-3">
            <article class="panel">
                <div class="panel-title">
                    <h2>Your Profile</h2>
                    <a class="text-link" href="{{ route('patient.profile') }}">View Profile &rarr;</a>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="avatar" style="width:54px;height:54px;font-size:1.1rem;flex:0 0 54px;">
                        @if ($patient->avatar)
                            <img src="{{ asset($patient->avatar) }}" alt="{{ $patient->patient_name }}">
                        @else
                            {{ $initials }}
                        @endif
                    </span>
                    <div style="min-width:0;">
                        <strong style="display:block;font-size:1rem;">{{ $patient->patient_name }}</strong>
                        <span class="status-pill" style="margin-top:4px;">Patient ID: BC-{{ $patient->id }}</span>
                    </div>
                </div>
                <div class="profile-summary-meta">
                    <div><i data-lucide="cake" style="width:15px;height:15px;color:#d41c6b;"></i> DOB: {{ $patient->date_of_birth?->format('d M Y') ?? 'Not set' }}</div>
                    <div><i data-lucide="phone" style="width:15px;height:15px;color:#d41c6b;"></i> {{ $patient->phone_number }}</div>
                    <div><i data-lucide="mail" style="width:15px;height:15px;color:#d41c6b;"></i> {{ $patient->email }}</div>
                </div>
            </article>

            <article class="panel">
                <div class="panel-title">
                    <h2>Today's Booking &amp; Check-In</h2>
                    <a class="text-link" href="{{ route('patient.appointments.index') }}">View All &rarr;</a>
                </div>
                @if ($activeAppointment)
                    <div class="appointment-card" style="padding:14px;">
                        <div class="date-badge">
                            <span>{{ $activeAppointment->appointment_date->format('M') }}</span>
                            <strong>{{ $activeAppointment->appointment_date->format('d') }}</strong>
                            <span>{{ $activeAppointment->appointment_date->format('D') }}</span>
                        </div>
                        <div style="min-width:0;">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                                <strong style="font-size:1rem;">{{ $activeAppointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong>
                                <span class="status-pill {{ $activeAppointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $activeAppointment->serviceTypeLabel() }}</span>
                            </div>
                            <p class="muted" style="margin:2px 0;">{{ $activeAppointment->slotWindowLabel() }} · {{ $activeAppointment->doctor?->room ?? $activeQueue?->room ?? 'Blossom Clinic' }}</p>
                            <div style="margin-top:8px;">
                                @if ($activeAppointment->qrCode?->status === 'active')
                                    <a class="btn btn-primary btn-small" href="{{ route('patient.queue.status', $activeAppointment) }}"><i data-lucide="qr-code"></i> Open Booking QR</a>
                                @else
                                    <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $activeAppointment) }}"><i data-lucide="eye"></i> View Details</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <p class="muted">Today's queue starts when you show your Blossom Clinic QR at the clinic reception desk.</p>
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create') }}" style="margin-top:10px;"><i data-lucide="calendar-plus"></i> Book Today's Slot</a>
                @endif
            </article>

            <article class="panel">
                <div class="panel-title">
                    <h2>Quick Services</h2>
                </div>
                <div class="quick-action-stack">
                    <a class="quick-action-btn" href="{{ route('patient.appointments.create') }}"><span><i data-lucide="calendar-plus"></i> Book Appointment</span><i data-lucide="chevron-right"></i></a>
                    <a class="quick-action-btn" href="{{ route('patient.medical-checkup') }}"><span><i data-lucide="clipboard-plus"></i> Medical Check-Up</span><i data-lucide="chevron-right"></i></a>
                    <a class="quick-action-btn" href="{{ route('patient.outpatient') }}"><span><i data-lucide="stethoscope"></i> Outpatient Care</span><i data-lucide="chevron-right"></i></a>
                    <a class="quick-action-btn" href="{{ route('patient.records.index') }}"><span><i data-lucide="file-heart"></i> View Medical Records</span><i data-lucide="chevron-right"></i></a>
                    <a class="quick-action-btn" href="{{ route('patient.payments.index') }}"><span><i data-lucide="credit-card"></i> Make Payment</span><i data-lucide="chevron-right"></i></a>
                </div>
            </article>
        </section>

        @include('partials.visit-vitals', ['vitalsAppointment' => $journeyAppointment, 'vitalsTitle' => 'Your clinic measurements'])

        <section class="bento-2">
            <article class="panel">
                <div class="panel-title">
                    <h2>Recent Activities</h2>
                    <a class="text-link" href="{{ route('patient.appointments.index') }}">View All &rarr;</a>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Activity</th>
                                <th>Doctor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($recentAppointments ?? $appointments->take(5)) as $item)
                                <tr>
                                    <td>{{ $item->appointment_date->format('d M Y') }}<br><span class="muted">{{ $item->slotWindowLabel() }}</span></td>
                                    <td><strong>{{ $item->serviceTypeLabel() }}</strong></td>
                                    <td>{{ $item->doctor?->doctor_name ?? 'Assigned by queue' }}</td>
                                    <td><span class="status-pill {{ $item->appointment_status === 'completed' ? 'success' : ($item->appointment_status === 'cancelled' ? 'warning' : '') }}">{{ $item->careStatus() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4">No clinic activities recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            @if ($outstandingPayment > 0)
                <article class="care-promo-card kpi-card-highlight">
                    <div>
                        <span class="eyebrow">Payment Reminder</span>
                        <h3>Outstanding Payment: RM {{ number_format((float) $outstandingPayment, 2) }}</h3>
                        <p>Please settle your consultation invoice via FPX to proceed smoothly with medicine collection and official report access.</p>
                    </div>
                    <div>
                        <a class="btn btn-primary" href="{{ $payPending ? route('patient.payment', $activeAppointment) : route('patient.payments.index') }}">Pay Now &rarr;</a>
                    </div>
                </article>
            @else
                <article class="care-promo-card">
                    <div>
                        <span class="eyebrow">Blossom Clinic Care</span>
                        <h3>Your Health, Our Priority</h3>
                        <p>Track outpatient consultations, complete 5-step medical checkups, and download detailed clinical reports any time.</p>
                    </div>
                    <div class="action-bar">
                        <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create', ['service_type' => 'medical_checkup']) }}">Book Check-Up &rarr;</a>
                        <a class="btn btn-secondary btn-small" href="{{ route('patient.records.latest') }}">Latest Report</a>
                    </div>
                </article>
            @endif
        </section>
    </div>
@endsection
