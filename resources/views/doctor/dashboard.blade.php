@extends('layouts.app')

@section('title', 'Doctor Workroom - Blossom Clinic')
@section('eyebrow', 'Clinical Team')
@section('page_title', 'Doctor Workroom')

@section('content')
    <script src="{{ asset('js/doctor-analytics.js') }}?v={{ filemtime(public_path('js/doctor-analytics.js')) }}" defer></script>
    @php
        $hour = now()->hour;
        $timeGreeting = $hour < 12 ? 'Good Morning' : ($hour < 18 ? 'Good Afternoon' : 'Good Evening');
        $focusQueue = $activeConsultation ?? $nextPatient;
        $waitingTotal = $waitingQueues->where('queue_status', 'waiting')->count();
        $mixTotal = max(1, ($monthOutpatientCount ?? 0) + ($monthCheckupCount ?? 0));
        $outPct = (int) round((($monthOutpatientCount ?? 0) / $mixTotal) * 100);
        $chkPct = max(0, 100 - $outPct);
    @endphp

    <div class="grid doctor-dashboard">
        @include('partials.sakura-hero', [
            'greeting' => $timeGreeting . ', ' . auth()->user()->preferredDisplayName() . '!',
            'subtitle' => 'Compact clinical command view — live A/B queues, billing & performance monitor.',
            'badge' => now()->format('D, d M Y') . ' · ' . $doctor->room,
            'actions' => [
                ['label' => 'Queue Manager', 'url' => route('doctor.queue.index'), 'class' => 'btn-primary btn-small', 'icon' => 'list-ordered'],
                ['label' => 'Appointments', 'url' => route('doctor.appointments.index'), 'class' => 'btn-secondary btn-small', 'icon' => 'calendar-days'],
                ['label' => 'History Reports', 'url' => route('doctor.records.index'), 'class' => 'btn-secondary btn-small', 'icon' => 'file-text'],
            ],
        ])

        @if (!($operationsOpen ?? true))
            <section class="slim-alert-ribbon is-rose">
                <span class="slim-alert-icon"><i data-lucide="moon" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><strong>Clinic Operations Closed (After 10:00 PM – 8:00 AM)</strong> · <span class="muted">All 8:00 – 10:00 PM queue patients are finished. Queue calling &amp; edits resume at 8:00 AM.</span></div>
            </section>
        @elseif ($isAfterHoursFinish ?? $isGraceWindow ?? false)
            <section class="slim-alert-ribbon is-amber">
                <span class="slim-alert-icon"><i data-lucide="clock-alert" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><strong>After-Hours Completion Mode (Past 10:00 PM)</strong> · <span class="muted">Outpatient bookings are closed. Finishing remaining 8:00 – 10:00 PM slot patients only until all are called and completed.</span></div>
            </section>
        @endif

        <section class="kpi-strip kpi-strip-slim kpi-strip-5" aria-label="Doctor performance metrics">
            <article class="metric-card kpi-glow-rose">
                <span class="metric-icon"><i data-lucide="calendar-check-2"></i></span>
                <div>
                    <div class="metric-value">{{ $todayAppointments }}</div>
                    <span class="muted">Patients Today</span>
                    <small>{{ $todayCompleted }} completed · {{ $averageConsultationMinutes !== null ? number_format($averageConsultationMinutes, 1) . 'm avg' : '10m est.' }}</small>
                </div>
            </article>
            <article class="metric-card is-pending-glow">
                <span class="metric-icon"><i data-lucide="hourglass"></i></span>
                <div>
                    <div class="metric-value">{{ $outpatientWaitingCount + $checkupWaitingCount }}</div>
                    <span class="muted">Waiting (A / B)</span>
                    <small>A: {{ $outpatientWaitingCount }} Outpatient · B: {{ $checkupWaitingCount }} Checkup</small>
                </div>
            </article>
            <article class="metric-card is-paid-glow">
                <span class="metric-icon"><i data-lucide="award"></i></span>
                <div>
                    <div class="metric-value">{{ $monthCompleted }}</div>
                    <span class="muted">Completed (Month)</span>
                    <small>{{ $completionRateMonth }}% rate · {{ $totalCompletedAllTime }} all-time</small>
                </div>
            </article>
            <article class="metric-card kpi-glow-sky">
                <span class="metric-icon"><i data-lucide="trending-up"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($monthRevenue, 0) }}</div>
                    <span class="muted">Profit (Month)</span>
                    <small>Today: RM {{ number_format($todayRevenue, 2) }}</small>
                </div>
            </article>
            <article class="metric-card kpi-glow-coral">
                <span class="metric-icon"><i data-lucide="alert-circle"></i></span>
                <div>
                    <div class="metric-value">{{ $unpaidCount }} <span class="metric-divider">/</span> {{ $cancelledMonthCount }}</div>
                    <span class="muted">Unpaid / Cancelled</span>
                    <small>RM {{ number_format($unpaidAmount, 2) }} awaiting payment</small>
                </div>
            </article>
        </section>

        <section class="doc-bento-main">
            <article class="panel doc-slim-panel" data-doctor-chart>
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Doctor achievements &amp; trends</span>
                        <h2>Performance Multi-Line Monitor</h2>
                    </div>
                    <div class="doc-period-tabs" role="tablist" aria-label="Chart period">
                        <button type="button" class="is-active" role="tab" aria-selected="true" data-doc-period="day">Daily · 14d</button>
                        <button type="button" role="tab" aria-selected="false" data-doc-period="month">Monthly · 6m</button>
                    </div>
                </div>

                <div class="doc-chart-toolbar">
                    <div class="doc-legend-pills" aria-label="Toggle one or more graph lines to compare">
                        <button type="button" class="doc-legend-pill is-reset is-selected" data-doc-series-reset aria-pressed="true">All</button>
                        <button type="button" class="doc-legend-pill" data-doc-series="profit" aria-pressed="false"><i style="background:#10b981;"></i> Profit (RM)</button>
                        <button type="button" class="doc-legend-pill" data-doc-series="completed" aria-pressed="false"><i style="background:#e11d74;"></i> Completed</button>
                        <button type="button" class="doc-legend-pill" data-doc-series="pending" aria-pressed="false"><i style="background:#0284c7;"></i> Pending</button>
                        <button type="button" class="doc-legend-pill" data-doc-series="unpaid" aria-pressed="false"><i style="background:#f59e0b;"></i> Unpaid</button>
                        <button type="button" class="doc-legend-pill" data-doc-series="cancelled" aria-pressed="false"><i style="background:#ef4444;"></i> Cancelled</button>
                    </div>
                    <span class="muted" style="font-size:.67rem;">Click multiple pills to compare lines</span>
                </div>

                <div class="doc-chart-wrap">
                    <svg class="doc-chart-svg" role="img" aria-label="Straight line trend graph for profit, completed, pending, unpaid, and cancelled patients"></svg>
                </div>

                <div class="doc-chart-readout" data-doc-readout aria-live="polite"></div>

                <div class="doc-ach-strip">
                    <div class="doc-ach-item"><span>All-Time Profit</span><strong>RM {{ number_format($totalRevenueAllTime, 2) }}</strong></div>
                    <div class="doc-ach-item"><span>Pending Visits</span><strong>{{ $pendingVisitsCount }}</strong></div>
                    <div class="doc-ach-item"><span>Month Outpatient (A)</span><strong>{{ $monthOutpatientCount }}</strong></div>
                    <div class="doc-ach-item"><span>Month Checkup (B)</span><strong>{{ $monthCheckupCount }}</strong></div>
                </div>

                <script type="application/json" id="doctor-analytics-data">@json($doctorChartSeries)</script>
            </article>

            <div class="doc-stack">
                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div>
                            <span class="eyebrow">{{ $activeConsultation ? 'In consultation' : 'Next in line (FCFS)' }}</span>
                            <h2>{{ $activeConsultation ? 'Current patient' : 'Ready for next patient' }}</h2>
                        </div>
                        <span class="status-pill pill-compact {{ $activeConsultation ? 'warning' : 'success' }}">
                            {{ $activeConsultation ? 'Active' : ($nextPatient ? 'Ready' : 'Clear') }}
                        </span>
                    </div>

                    @if ($focusQueue)
                        <div class="doc-focus-compact">
                            <div class="doc-focus-banner">
                                <span class="doc-token-pill {{ $focusQueue->appointment->isMedicalCheckup() ? 'is-checkup' : '' }}">{{ $focusQueue->queue_number ?? '—' }}</span>
                                <div class="doc-focus-meta">
                                    <strong>{{ $focusQueue->appointment->patient->patient_name }}</strong>
                                    <small>#{{ $focusQueue->appointment->patient->id }} · {{ $focusQueue->appointment->serviceTypeLabel() }} · {{ $focusQueue->appointment->slotWindowLabel() }}</small>
                                </div>
                            </div>
                            <div class="doc-chip-row">
                                @forelse (collect($focusQueue->appointment->symptom_details ?? [])->take(4) as $symptom)
                                    <span class="symptom-chip">{{ $symptom }}</span>
                                @empty
                                    <span class="muted" style="font-size:.72rem;">No symptom details submitted.</span>
                                @endforelse
                            </div>
                            <div class="action-bar">
                                @if ($activeConsultation)
                                    <a class="btn btn-primary btn-small" href="{{ route('doctor.queue.show', $activeConsultation) }}"><i data-lucide="file-pen-line"></i> Continue consultation</a>
                                @else
                                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                                        @csrf
                                        <button class="btn btn-primary btn-small" type="submit"><i data-lucide="megaphone"></i> Call {{ $focusQueue->queue_number }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                                        @csrf
                                        <input type="hidden" name="service_type" value="outpatient">
                                        <button class="btn btn-secondary btn-small" type="submit">Next A ({{ $outpatientWaitingCount }})</button>
                                    </form>
                                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                                        @csrf
                                        <input type="hidden" name="service_type" value="medical_checkup">
                                        <button class="btn btn-secondary btn-small" type="submit">Next B ({{ $checkupWaitingCount }})</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="empty-state" style="padding:12px 10px;">
                            <i data-lucide="coffee"></i>
                            <strong>Queue clear</strong>
                            <span>Checked-in A001+ &amp; B001+ patients appear here automatically.</span>
                        </div>
                    @endif
                </article>

                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div>
                            <span class="eyebrow">Room {{ $doctor->room }}</span>
                            <h2>Monthly A / B Mix &amp; Live Flow</h2>
                        </div>
                        <span class="status-pill pill-compact success">{{ $activeConsultationCount }} active</span>
                    </div>
                    <div class="doc-flow-bars">
                        <div class="doc-flow-bar-row">
                            <span><strong>Outpatient (A001+)</strong></span>
                            <small class="muted">{{ $monthOutpatientCount }} ({{ $outPct }}%) · {{ $outpatientWaitingCount }} waiting</small>
                            <div class="doc-flow-track"><span class="doc-flow-fill is-outpatient" style="width:{{ $outPct }}%;"></span></div>
                        </div>
                        <div class="doc-flow-bar-row">
                            <span><strong>Medical Checkup (B001+)</strong></span>
                            <small class="muted">{{ $monthCheckupCount }} ({{ $chkPct }}%) · {{ $checkupWaitingCount }} waiting</small>
                            <div class="doc-flow-track"><span class="doc-flow-fill is-checkup" style="width:{{ $chkPct }}%;"></span></div>
                        </div>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-top:9px;padding-top:8px;border-top:1px solid #f2dce7;font-size:.71rem;color:#735666;">
                        <span><strong style="color:#341c29;">{{ $waitingTotal }}</strong> waiting</span>
                        <span><strong style="color:#341c29;">{{ $pendingRecords }}</strong> note pending</span>
                        <span><strong style="color:#341c29;">{{ $todayCompleted }}</strong> done today</span>
                    </div>
                </article>
            </div>
        </section>

        <section class="doc-bento-lower">
            <article class="panel doc-slim-panel doc-queue-compact">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Checked-in · FCFS</span>
                        <h2>Today's queue</h2>
                    </div>
                    <div class="action-bar">
                        <a class="btn {{ !$serviceType ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.dashboard') }}">All</a>
                        <a class="btn {{ $serviceType === 'outpatient' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.dashboard', ['service_type' => 'outpatient']) }}">Outpatient A ({{ $outpatientQueues->count() }})</a>
                        <a class="btn {{ $serviceType === 'medical_checkup' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.dashboard', ['service_type' => 'medical_checkup']) }}">Checkup B ({{ $checkupQueues->count() }})</a>
                    </div>
                </div>
                @if (!empty($slotWindows))
                    <div class="slot-capacity-strip" aria-label="Today's 7 independent 2-hour slot capacities">
                        <a class="slot-cap-pill is-active" href="{{ route('doctor.queue.index') }}"><span>All Slots</span></a>
                        @foreach ($slotWindows as $win)
                            <a class="slot-cap-pill {{ $win['is_full'] ? 'is-full' : '' }}" href="{{ route('doctor.queue.index', ['slot_window' => $win['key']]) }}">
                                <span>{{ $win['short_label'] }}</span>
                                <small>{{ $win['booked'] }}/{{ $win['capacity'] }}</small>
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="doctor-queue-list">
                    @forelse (($clinicActiveQueues ?? $waitingQueues)->take(10) as $queue)
                        @php($withOtherDoctor = $queue->appointment->doctor_id && $queue->appointment->doctor_id !== $doctor->id)
                        @if ($withOtherDoctor)
                            <div class="doctor-queue-row" aria-label="With {{ $queue->appointment->doctor?->doctor_name }}">
                                <span class="doctor-row-token {{ $queue->appointment->isMedicalCheckup() ? 'is-checkup' : '' }}">{{ $queue->queue_number ?? '—' }}</span>
                                <span class="doctor-row-patient">
                                    <strong>{{ $queue->appointment->patient->patient_name }}</strong>
                                    <small>{{ $queue->appointment->doctor?->doctor_name }} · {{ $queue->room ?? $queue->appointment->doctor?->room }}</small>
                                </span>
                                <span class="status-pill pill-compact {{ $queue->appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $queue->appointment->serviceTypeLabel() }}</span>
                                <span class="status-pill pill-compact warning">{{ str_replace('_', ' ', $queue->queue_status) }}</span>
                            </div>
                        @else
                            <a class="doctor-queue-row" href="{{ route('doctor.queue.show', $queue) }}">
                                <span class="doctor-row-token {{ $queue->appointment->isMedicalCheckup() ? 'is-checkup' : '' }}">{{ $queue->queue_number ?? '—' }}</span>
                                <span class="doctor-row-patient">
                                    <strong>{{ $queue->appointment->patient->patient_name }}</strong>
                                    <small>{{ $queue->check_in_time?->format('h:i A') ?? '—' }} · {{ $queue->appointment->slotWindowLabel() }}@if($queue->appointment->doctor) · {{ $queue->appointment->doctor->doctor_name }}@endif</small>
                                </span>
                                <span class="status-pill pill-compact {{ $queue->appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $queue->appointment->serviceTypeLabel() }}</span>
                                <span class="status-pill pill-compact {{ in_array($queue->queue_status, ['called', 'in_consultation'], true) ? 'warning' : 'success' }}">{{ str_replace('_', ' ', $queue->queue_status) }}</span>
                                <i data-lucide="chevron-right"></i>
                            </a>
                        @endif
                    @empty
                        <div class="empty-state" style="padding:14px 10px;">
                            <i data-lucide="list-ordered"></i>
                            <strong>No patients checked in</strong>
                            <span>Outpatient (A001+) and Medical Checkup (B001+) patients appear after QR scan.</span>
                        </div>
                    @endforelse
                </div>

                <div class="doc-recent-divider">
                    <div class="doc-recent-head">
                        <strong><i data-lucide="check-circle-2" aria-hidden="true"></i> Recent Completed Consultations · All Doctors ({{ ($clinicCompletedToday ?? collect())->count() }})</strong>
                        <a class="text-link" href="{{ route('doctor.queue.index') }}" style="font-size:.72rem;">View queue &rarr;</a>
                    </div>
                    <div class="doc-mini-list">
                        @forelse (($clinicCompletedToday ?? collect())->take(8) as $doneQ)
                            @php($doneAppt = $doneQ->appointment)
                            @php($isMineDone = $doneAppt?->doctor_id === $doctor->id)
                            @if ($isMineDone && $doneAppt?->medicalRecord)
                                <a class="doc-mini-row" href="{{ route('doctor.records.print', $doneAppt) }}">
                                    <div>
                                        <strong>{{ $doneQ->queue_number ?? '—' }} · {{ $doneAppt?->patient?->patient_name ?? 'Patient' }}</strong>
                                        <small>{{ $doneAppt?->doctor?->doctor_name ?? 'Doctor' }} ({{ $doneQ->room ?? $doneAppt?->doctor?->room ?? '—' }}) · {{ $doneAppt?->serviceTypeLabel() }} · {{ $doneQ->completed_at?->format('h:i A') ?? '—' }}</small>
                                    </div>
                                    <span class="status-pill pill-compact {{ ($doneAppt?->payment?->payment_status ?? 'pending') === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($doneAppt?->payment?->payment_status ?? 'pending') }}</span>
                                </a>
                            @else
                                <div class="doc-mini-row">
                                    <div>
                                        <strong>{{ $doneQ->queue_number ?? '—' }} · {{ $doneAppt?->patient?->patient_name ?? 'Patient' }}</strong>
                                        <small>{{ $doneAppt?->doctor?->doctor_name ?? 'Doctor' }} ({{ $doneQ->room ?? $doneAppt?->doctor?->room ?? '—' }}) · {{ $doneAppt?->serviceTypeLabel() }} · {{ $doneQ->completed_at?->format('h:i A') ?? '—' }}</small>
                                    </div>
                                    <span class="status-pill pill-compact {{ ($doneAppt?->payment?->payment_status ?? 'pending') === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($doneAppt?->payment?->payment_status ?? 'pending') }}</span>
                                </div>
                            @endif
                        @empty
                            <p class="muted" style="margin:0;font-size:.74rem;">No completed consultations today yet.</p>
                        @endforelse
                    </div>
                </div>
            </article>

            <div class="doc-stack">
                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div>
                            <span class="eyebrow">Scheduled returns</span>
                            <h2>Upcoming Follow-Ups</h2>
                        </div>
                        <span class="status-pill pill-compact">{{ $upcomingFollowUps->count() }}</span>
                    </div>
                    <div class="doc-mini-list">
                        @forelse ($upcomingFollowUps as $rec)
                            <div class="doc-mini-row">
                                <div>
                                    <strong>{{ $rec->patient?->patient_name ?? 'Patient' }}</strong>
                                    <small>{{ $rec->diagnosis }}</small>
                                </div>
                                <span class="status-pill pill-compact warning">{{ $rec->follow_up_date?->format('d M Y') }}</span>
                            </div>
                        @empty
                            <p class="muted" style="margin:0;font-size:.76rem;">No upcoming follow-up dates scheduled.</p>
                        @endforelse
                    </div>
                </article>

                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div>
                            <span class="eyebrow">Billing monitor</span>
                            <h2>Unpaid Invoices</h2>
                        </div>
                        <span class="status-pill pill-compact {{ $unpaidCount > 0 ? 'warning' : 'success' }}">{{ $unpaidCount }} pending</span>
                    </div>
                    <div class="doc-mini-list">
                        @forelse ($unpaidAppointments as $appt)
                            <div class="doc-mini-row">
                                <div>
                                    <strong>{{ $appt->patient?->patient_name ?? 'Patient' }} · {{ $appt->queue?->queue_number ?? '—' }}</strong>
                                    <small>{{ $appt->serviceTypeLabel() }} · {{ $appt->appointment_date->format('d M Y') }}</small>
                                </div>
                                <span class="status-pill pill-compact warning">RM {{ number_format((float) ($appt->payment?->payment_amount ?? ($appt->medicalRecord?->consultation_fee ?? 0)), 2) }}</span>
                            </div>
                        @empty
                            <p class="muted" style="margin:0;font-size:.76rem;">All consultation invoices are settled.</p>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>
    </div>
@endsection
