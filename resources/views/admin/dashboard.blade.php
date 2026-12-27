@extends('layouts.app')

@section('title', 'Clinic Command Centre - Blossom Clinic')
@section('eyebrow', 'Blossom Clinic · Administration')
@section('page_title', 'Clinic Command Centre')

@section('content')
    <script src="{{ asset('js/admin-flow.js') }}" defer></script>
    <script src="{{ asset('js/admin-analytics.js') }}?v={{ filemtime(public_path('js/admin-analytics.js')) }}" defer></script>
    @php
        $totalServiceVisits = max(1, ($outpatientTotalCount ?? 0) + ($medicalCheckupTotalCount ?? 0));
        $outpatientPct = (int) round((($outpatientTotalCount ?? 0) / $totalServiceVisits) * 100);
        $checkupPct = max(0, 100 - $outpatientPct);
        $ringCircumference = 2 * 3.14159 * 42;
        $outpatientArc = ($outpatientPct / 100) * $ringCircumference;
        $netMarginMonth = $revenueMonth > 0 ? number_format(($profitMonth / $revenueMonth) * 100, 1) . '%' : '—';
        $maxBankAmt = max(1, (float) collect($paymentMethodBreakdownMonth ?? [])->max('amount'));
    @endphp

    <div class="grid admin-dashboard">
        @include('partials.sakura-hero', [
            'greeting' => 'Welcome back, Admin!',
            'subtitle' => 'Full clinic command analytics — revenue, expenses, A/B visits, doctors & live flow.',
            'badge' => now()->format('D, d M Y'),
            'actions' => [
                ['label' => 'Print Overall Report (1 Page)', 'url' => route('admin.reports.print-overall'), 'class' => 'btn-primary btn-small', 'icon' => 'printer'],
                ['label' => 'Clinic Reports', 'url' => route('admin.reports.index'), 'class' => 'btn-secondary btn-small', 'icon' => 'chart-no-axes-combined'],
                ['label' => 'Manage Expenses', 'url' => route('admin.expenses.index'), 'class' => 'btn-secondary btn-small', 'icon' => 'receipt-text'],
                ['label' => 'Print Expenses', 'url' => route('admin.expenses.print'), 'class' => 'btn-secondary btn-small', 'icon' => 'file-spreadsheet'],
            ],
        ])

        <section class="kpi-strip kpi-strip-slim kpi-strip-5" aria-label="Clinic overview metrics">
            <article class="metric-card luxury-metric admin-profit-priority {{ $profitMonth < 0 ? 'is-loss kpi-glow-coral' : 'is-profit is-paid-glow' }}">
                <span class="metric-icon"><i data-lucide="{{ $profitMonth < 0 ? 'trending-down' : 'trending-up' }}"></i></span>
                <div>
                    <span class="muted">{{ $profitMonth < 0 ? 'Net loss this month' : 'Net profit this month' }}</span>
                    <strong class="metric-value">RM {{ number_format(abs($profitMonth), 2) }}</strong>
                    <small class="profit-comparison {{ $profitChangePercent !== null && $profitChangePercent < 0 ? 'is-down' : '' }}">@if($profitChangePercent !== null){{ $profitChangePercent > 0 ? '+' : '' }}{{ number_format($profitChangePercent, 1) }}% vs last mo @else Margin {{ $netMarginMonth }} @endif</small>
                </div>
            </article>
            <article class="metric-card luxury-metric kpi-glow-rose">
                <span class="metric-icon"><i data-lucide="banknote"></i></span>
                <div>
                    <strong class="metric-value">RM {{ number_format($revenueToday, 2) }}</strong>
                    <span class="muted">Collected today</span>
                    <small>{{ $todayPaymentsCount }} paid · Lifetime RM {{ number_format($lifetimeProfit, 0) }}</small>
                </div>
            </article>
            <article class="metric-card luxury-metric kpi-glow-violet">
                <span class="metric-icon"><i data-lucide="calendar-check-2"></i></span>
                <div>
                    <strong class="metric-value">{{ $todayAppointmentsCount }}</strong>
                    <span class="muted">Today's appointments</span>
                    <small>A: {{ $outpatientTodayCount ?? 0 }} Outpatient · B: {{ $medicalCheckupTodayCount ?? 0 }} Checkup</small>
                </div>
            </article>
            <article class="metric-card luxury-metric kpi-glow-sky">
                <span class="metric-icon"><i data-lucide="list-ordered"></i></span>
                <div>
                    <strong class="metric-value">{{ $activeQueueCount }}</strong>
                    <span class="muted">Active queue</span>
                    <small>{{ $awaitingCheckinCount }} awaiting QR · {{ $completedTodayCount }} done</small>
                </div>
            </article>
            <article class="metric-card luxury-metric kpi-glow-teal">
                <span class="metric-icon"><i data-lucide="users-round"></i></span>
                <div>
                    <strong class="metric-value">{{ $patientCount }} <span class="metric-divider">/</span> {{ $doctorCount }}</strong>
                    <span class="muted">Patients / doctors</span>
                    <small>Pending RM {{ number_format($pendingPaymentTotal, 0) }} · Exp RM {{ number_format($expenseMonth, 0) }}</small>
                </div>
            </article>
        </section>

        {{-- Full-width quick date-range print launcher for Overall Clinic Report --}}
        <section class="panel doc-slim-panel" style="padding:9px 14px!important;">
            <form method="GET" action="{{ route('admin.reports.print-overall') }}" class="print-range-inline">
                <span class="print-range-label"><i data-lucide="printer" aria-hidden="true"></i> <strong>Print Detailed Overall Report:</strong></span>
                <label class="print-range-field"><span>Start</span><input type="date" name="date_from" value="{{ today()->startOfMonth()->toDateString() }}" aria-label="Start date"></label>
                <label class="print-range-field"><span>End</span><input type="date" name="date_to" value="{{ today()->toDateString() }}" aria-label="End date"></label>
                <select name="service_type" aria-label="Visit type">
                    <option value="">All Visit Types</option>
                    <option value="outpatient">Outpatient (A)</option>
                    <option value="medical_checkup">Medical Checkup (B)</option>
                </select>
                <select name="payment_status" aria-label="Payment status">
                    <option value="">All Payment Status</option>
                    <option value="paid">Paid</option>
                    <option value="pending">Pending</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="failed">Failed</option>
                    <option value="refunded">Refunded</option>
                </select>
                <button type="submit" class="btn btn-primary btn-small"><i data-lucide="printer"></i> Print Selected Range</button>
                <a href="{{ route('admin.reports.export', ['date_from' => today()->startOfMonth()->toDateString(), 'date_to' => today()->toDateString()]) }}" class="btn btn-secondary btn-small" download data-no-loader><i data-lucide="download"></i> CSV</a>
                <a href="{{ route('admin.reports.print-overall') }}" class="btn btn-secondary btn-small">All Time</a>
            </form>
        </section>

        {{-- Full-width interactive multi-series command analytics graph + Deep-Dive Inspector --}}
        <section class="panel doc-slim-panel admin-chart-panel" data-finance-chart>
            <div class="panel-title">
                <div>
                    <span class="eyebrow">Full multi-series command analytics · Hover, touch, or click anywhere</span>
                    <h2>Financial performance &amp; Clinic Deep-Dive</h2>
                </div>
                <div class="action-bar">
                    <div class="finance-period-tabs" role="tablist" aria-label="Choose analytics chart period">
                        <button class="active" type="button" role="tab" aria-selected="true" data-period="day">Daily · 30 days</button>
                        <button type="button" role="tab" aria-selected="false" data-period="week">Weekly · 8 weeks</button>
                        <button type="button" role="tab" aria-selected="false" data-period="month">Monthly · 12 months</button>
                    </div>
                    <a class="btn btn-secondary btn-small" href="{{ route('admin.payments.index') }}"><i data-lucide="wallet"></i> Payments</a>
                </div>
            </div>

            <div class="doc-chart-toolbar">
                <div class="doc-legend-pills" aria-label="Toggle one or more data series to compare">
                    <button type="button" class="doc-legend-pill is-reset is-selected" data-admin-series-reset aria-pressed="true">All</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="revenue" aria-pressed="false"><i style="background:#db2777;"></i> Collected (RM)</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="expenses" aria-pressed="false"><i style="background:#f59e0b;"></i> Expenses (RM)</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="profit" aria-pressed="false"><i style="background:#16a34a;"></i> Net Profit (RM)</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="unpaid_amount" aria-pressed="false"><i style="background:#7c3aed;"></i> Unpaid (RM)</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="completed" aria-pressed="false"><i style="background:#0891b2;"></i> Completed</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="pending" aria-pressed="false"><i style="background:#2563eb;"></i> Pending</button>
                    <button type="button" class="doc-legend-pill" data-admin-series="cancelled" aria-pressed="false"><i style="background:#dc2626;"></i> Cancelled</button>
                </div>
                <span class="muted" style="font-size:.69rem;">Click multiple pills to compare · Hover/touch graph for details</span>
            </div>

            <div class="admin-chart-stage" data-admin-chart-stage>
                <svg class="admin-chart-svg" role="img" aria-label="Detailed dual-axis clinic chart for collected revenue, expenses, net profit, unpaid amount, completed, pending, and cancelled visits"></svg>
                <div class="admin-chart-tooltip" data-admin-tooltip hidden></div>
            </div>

            <div class="admin-inspector" data-admin-inspector aria-live="polite"></div>

            <script type="application/json" id="finance-chart-data">@json(['day' => $dailyGraph->values(), 'week' => $weeklyGraph->values(), 'month' => $monthlyGraph->values()])</script>
        </section>

        {{-- Operations Row: Live Clinic Pulse + Doctor Performance Leaderboard --}}
        <section class="doc-bento-main">
            <article class="panel doc-slim-panel operations-panel" data-admin-flow-url="{{ route('admin.dashboard.flow') }}">
                <div class="panel-title">
                    <div><span class="eyebrow">Live clinic pulse</span><h2>Today's care flow &amp; 2-hour slots</h2></div>
                    <span class="live-indicator"><span></span> Today · {{ $completionRateToday }}% done</span>
                </div>
                <div class="admin-queue-flow" aria-label="Today's queue states">
                    <div class="admin-flow-step"><span class="admin-flow-icon amber"><i data-lucide="scan-line"></i></span><strong>{{ $awaitingCheckinCount }}</strong><small>QR check-in</small></div>
                    <i class="flow-arrow" data-lucide="chevron-right"></i>
                    <div class="admin-flow-step"><span class="admin-flow-icon blue"><i data-lucide="hourglass"></i></span><strong data-flow-waiting>{{ $waitingCount }}</strong><small>Waiting</small></div>
                    <i class="flow-arrow" data-lucide="chevron-right"></i>
                    <div class="admin-flow-step"><span class="admin-flow-icon rose"><i data-lucide="stethoscope"></i></span><strong data-flow-consulting>{{ $calledCount + $inConsultationCount }}</strong><small>With doctor</small></div>
                    <i class="flow-arrow" data-lucide="chevron-right"></i>
                    <div class="admin-flow-step"><span class="admin-flow-icon sage"><i data-lucide="check-check"></i></span><strong data-flow-consulted>{{ $consultedTodayCount }}</strong><small>Consulted</small></div>
                </div>
                @if (!empty($slotWindows))
                    <div class="slot-capacity-strip" aria-label="Today's 7 independent 2-hour slot capacities">
                        <a class="slot-cap-pill is-active" href="{{ route('admin.appointments.index') }}"><span>All Slots</span></a>
                        @foreach ($slotWindows as $win)
                            <a class="slot-cap-pill {{ $win['is_full'] ? 'is-full' : '' }}" href="{{ route('admin.appointments.index', ['slot_window' => $win['key']]) }}">
                                <span>{{ $win['short_label'] }}</span>
                                <small>{{ $win['booked'] }}/{{ $win['capacity'] }}</small>
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="admin-consulting-list" data-flow-doctors aria-live="polite">
                    @forelse ($nowConsulting as $consultingQueue)
                        <div>
                            <strong>{{ $consultingQueue->queue_number ?? 'Queue pending' }}</strong>
                            <span>{{ $consultingQueue->appointment?->patient?->patient_name ?? 'Patient unavailable' }}</span>
                            <small>{{ $consultingQueue->appointment?->doctor?->doctor_name ?? 'Doctor pending' }} · {{ $consultingQueue->room ?? 'Room pending' }}</small>
                        </div>
                    @empty
                        <p class="muted" style="margin:0;font-size:.76rem;">No consultation is active right now.</p>
                    @endforelse
                </div>
                <div class="doc-recent-divider" style="margin-top:8px;">
                    <div class="doc-recent-head">
                        <strong><i data-lucide="check-circle-2" aria-hidden="true"></i> Completed Today &amp; Payment Status (All Doctors · {{ ($completedTodayQueues ?? collect())->count() }})</strong>
                        <a class="text-link" href="{{ route('admin.queue.index') }}" style="font-size:.72rem;">All queues &rarr;</a>
                    </div>
                    <div class="doc-mini-list">
                        @forelse (($completedTodayQueues ?? collect())->take(6) as $doneQ)
                            <a class="doc-mini-row" href="{{ route('admin.queue.show', $doneQ) }}">
                                <div>
                                    <strong>{{ $doneQ->queue_number ?? '—' }} · {{ $doneQ->appointment?->patient?->patient_name ?? 'Patient' }}</strong>
                                    <small>{{ $doneQ->appointment?->doctor?->doctor_name ?? 'Doctor' }} ({{ $doneQ->room ?? '—' }}) · {{ $doneQ->completed_at?->format('h:i A') ?? '—' }}</small>
                                </div>
                                <span class="status-pill pill-compact {{ ($doneQ->appointment?->payment?->payment_status ?? 'pending') === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($doneQ->appointment?->payment?->payment_status ?? 'pending') }}</span>
                            </a>
                        @empty
                            <p class="muted" style="margin:0;font-size:.74rem;">No completed consultations today yet.</p>
                        @endforelse
                    </div>
                </div>
                <div class="operations-bottom" style="margin-top:8px;">
                    <span><i data-lucide="users-round"></i> {{ $graphPatients }} unique patients (7d) · {{ $cancelledMonthCount }} cancelled ({{ $missedCheckInMonthCount }} missed QR) this mo</span>
                    <a href="{{ route('admin.queue.index') }}">Manage queue <i data-lucide="arrow-right"></i></a>
                </div>
            </article>

            <article class="panel doc-slim-panel">
                <div class="panel-title">
                    <div><span class="eyebrow">Clinical team · {{ $graphMonth }}</span><h2>Doctor performance leaderboard</h2></div>
                    <a class="text-link" href="{{ route('admin.doctors.index') }}">Manage doctors <i data-lucide="arrow-up-right"></i></a>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table admin-mini-table">
                        <thead><tr><th>Doctor</th><th>Today</th><th>Mo (A/B)</th><th>Mo Revenue</th><th>Rate</th></tr></thead>
                        <tbody>
                            @forelse ($doctorWorkload as $doctor)
                                <tr>
                                    <td><strong>{{ $doctor->doctor_name }}</strong><br><span class="muted">{{ $doctor->room }}</span></td>
                                    <td>{{ $doctor->appointments_count }} / {{ $doctor->completed_today_count }}</td>
                                    <td><span class="muted">A:{{ $doctor->month_outpatient }} · B:{{ $doctor->month_checkup }}</span></td>
                                    <td><strong>RM {{ number_format($doctor->month_revenue, 2) }}</strong></td>
                                    <td><span class="status-pill pill-compact {{ $doctor->month_completion_rate >= 70 ? 'success' : 'warning' }}">{{ $doctor->month_completion_rate }}%</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No doctors are registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>

        {{-- Insights Row: Balanced 2-column stacks (no empty space) --}}
        <section class="doc-bento-lower">
            <div class="doc-stack">
                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div><span class="eyebrow">Monthly mix · {{ $graphMonth }}</span><h2>Services, payment banks &amp; expenses</h2></div>
                        <a class="text-link" href="{{ route('admin.reports.index') }}">Reports &rarr;</a>
                    </div>
                    <div class="admin-breakdown-grid">
                        <div class="service-donut-wrap">
                            <svg width="96" height="96" viewBox="0 0 112 112" role="img" aria-label="Outpatient vs Medical Checkup distribution">
                                <circle cx="56" cy="56" r="42" fill="none" stroke="#fce2ee" stroke-width="16"></circle>
                                <circle cx="56" cy="56" r="42" fill="none" stroke="#d41c6b" stroke-width="16" stroke-dasharray="{{ number_format($outpatientArc, 2, '.', '') }} {{ number_format($ringCircumference, 2, '.', '') }}" stroke-linecap="round" transform="rotate(-90 56 56)"></circle>
                                <text x="56" y="54" text-anchor="middle" font-size="14" font-weight="800" fill="#2f1c28">{{ ($outpatientTotalCount ?? 0) + ($medicalCheckupTotalCount ?? 0) }}</text>
                                <text x="56" y="68" text-anchor="middle" font-size="9" fill="#7a5f6e">Visits</text>
                            </svg>
                            <div class="service-donut-legend">
                                <div class="service-donut-item"><span><i class="service-dot" style="background:#d41c6b;"></i>Outpatient A</span><strong>{{ $outpatientTotalCount ?? 0 }} ({{ $outpatientPct }}%)</strong></div>
                                <div class="service-donut-item"><span><i class="service-dot" style="background:#f9a8d4;"></i>Checkup B</span><strong>{{ $medicalCheckupTotalCount ?? 0 }} ({{ $checkupPct }}%)</strong></div>
                            </div>
                        </div>

                        <div>
                            <div class="ai-sub-title" style="margin-top:0;">Top Payment Methods ({{ $graphMonth }})</div>
                            <div class="doc-flow-bars">
                                @forelse ($paymentMethodBreakdownMonth as $pm)
                                    @php($pmPct = max(4, (int) round(($pm['amount'] / $maxBankAmt) * 100)))
                                    <div class="doc-flow-bar-row">
                                        <span><strong>{{ $pm['method'] }}</strong> <small class="muted">({{ $pm['count'] }})</small></span>
                                        <small>RM {{ number_format($pm['amount'], 2) }}</small>
                                        <div class="doc-flow-track"><span class="doc-flow-fill is-outpatient" style="width:{{ $pmPct }}%;"></span></div>
                                    </div>
                                @empty
                                    <p class="muted" style="margin:0;font-size:.75rem;">No paid transactions this month.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="settings-section-divider" style="margin:10px 0;"></div>
                    <div class="ai-sub-title" style="margin:0 0 6px;">Expense Categories ({{ $graphMonth }})</div>
                    <div class="doc-chip-row">
                        @forelse ($expenseCategoryBreakdownMonth as $ec)
                            <span class="status-pill pill-compact warning">{{ $ec['category'] }}: RM {{ number_format($ec['amount'], 2) }} ({{ $ec['count'] }})</span>
                        @empty
                            <span class="muted" style="font-size:.75rem;">No expense entries recorded this month.</span>
                        @endforelse
                    </div>
                </article>

                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div><span class="eyebrow">Today's check-ins</span><h2>Live queue snapshot</h2></div>
                        <a class="text-link" href="{{ route('admin.queue.index') }}">Full queue <i data-lucide="arrow-up-right"></i></a>
                    </div>
                    <div class="doc-mini-list">
                        @forelse ($queues->take(6) as $queue)
                            <div class="doc-mini-row">
                                <div>
                                    <strong>{{ $queue->queue_number ?? 'Awaiting QR' }} · {{ $queue->appointment?->patient?->patient_name ?? 'Patient' }}</strong>
                                    <small>#Pt {{ $queue->appointment?->patient_id }} · {{ $queue->appointment?->doctor?->doctor_name ?? 'Unassigned' }} · {{ $queue->room ?? 'Room pending' }}</small>
                                </div>
                                <span class="status-pill pill-compact {{ in_array($queue->queue_status, ['called', 'in_consultation'], true) ? 'warning' : 'success' }}">{{ $queue->queue_status === 'awaiting_scan' ? 'QR check-in' : str_replace('_', ' ', $queue->queue_status) }}</span>
                            </div>
                        @empty
                            <p class="muted" style="margin:0;font-size:.75rem;">All caught up — no active queue entries right now.</p>
                        @endforelse
                    </div>
                </article>
            </div>

            <div class="doc-stack">
                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div><span class="eyebrow">Cash desk</span><h2>Recent payments</h2></div>
                        <a class="text-link" href="{{ route('admin.payments.index') }}">Ledger <i data-lucide="arrow-up-right"></i></a>
                    </div>
                    <div class="doc-mini-list">
                        @forelse ($payments->take(5) as $payment)
                            <div class="doc-mini-row">
                                <div>
                                    <strong>{{ $payment->appointment?->patient?->patient_name ?? 'Patient' }}</strong>
                                    <small>{{ $payment->updated_at?->format('d M · h:i A') ?? '—' }} · {{ $payment->payment_method }}</small>
                                </div>
                                <span class="status-pill pill-compact {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">RM {{ number_format($payment->payment_amount, 2) }}</span>
                            </div>
                        @empty
                            <p class="muted" style="margin:0;font-size:.75rem;">No transactions yet.</p>
                        @endforelse
                    </div>
                </article>

                <article class="panel doc-slim-panel">
                    <div class="panel-title">
                        <div><span class="eyebrow">New accounts</span><h2>Recently added patients</h2></div>
                        <a class="text-link" href="{{ route('admin.patients.index') }}">All patients <i data-lucide="arrow-up-right"></i></a>
                    </div>
                    <div class="doc-chip-row">
                        @forelse ($patients->take(6) as $patient)
                            <a href="{{ route('admin.patients.show', $patient) }}" class="slot-cap-pill"><span>{{ $patient->patient_name }}</span><small>#{{ $patient->id }}</small></a>
                        @empty
                            <span class="muted" style="font-size:.75rem;">No patient accounts yet.</span>
                        @endforelse
                    </div>
                </article>
            </div>
        </section>

        <section class="panel doc-slim-panel">
            <div class="panel-title">
                <div><span class="eyebrow">Latest activity</span><h2>Recent appointments</h2></div>
                <a class="btn btn-secondary btn-small" href="{{ route('admin.appointments.index') }}"><i data-lucide="calendar-days"></i> Appointment register</a>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead><tr><th>Patient</th><th>Visit Type</th><th>Doctor</th><th>Date &amp; Slot</th><th>Payment</th><th>Queue</th><th>Status</th><th>View</th></tr></thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            <tr>
                                <td><strong>{{ $appointment->patient?->patient_name ?? 'Patient unavailable' }}</strong><br><span class="muted">#{{ $appointment->patient_id }}</span></td>
                                <td><span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $appointment->appointment_date->format('d M Y') }}<br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td><span class="status-pill pill-compact {{ $appointment->payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment?->payment_status ?? 'pending' }}</span></td>
                                <td><strong>{{ $appointment->queue?->queue_number ?? 'Awaiting scan' }}</strong></td>
                                <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                                <td><a class="btn btn-secondary btn-small" href="{{ route('admin.appointments.show', $appointment) }}">Details</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8">No appointments have been booked yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
