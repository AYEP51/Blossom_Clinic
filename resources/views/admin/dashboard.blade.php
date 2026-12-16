@extends('layouts.app')

@section('title', 'Clinic Command Centre - Blossom Clinic')
@section('eyebrow', 'Blossom Clinic · Administration')
@section('page_title', 'Clinic Command Centre')

@section('content')
    <script src="{{ asset('js/admin-flow.js') }}" defer></script>
    @php
        $totalServiceVisits = max(1, ($outpatientTotalCount ?? 0) + ($medicalCheckupTotalCount ?? 0));
        $outpatientPct = (int) round((($outpatientTotalCount ?? 0) / $totalServiceVisits) * 100);
        $checkupPct = max(0, 100 - $outpatientPct);
        $ringCircumference = 2 * 3.14159 * 42;
        $outpatientArc = ($outpatientPct / 100) * $ringCircumference;
    @endphp
    <div class="grid admin-dashboard">
        @include('partials.sakura-hero', [
            'greeting' => 'Welcome back, Admin!',
            'subtitle' => "Here's what's happening across Blossom Clinic operations today.",
            'badge' => now()->format('D, d M Y'),
            'actions' => [
                ['label' => 'Print Overall Report (1 Page)', 'url' => route('admin.reports.print-overall'), 'class' => 'btn-primary btn-small', 'icon' => 'printer'],
                ['label' => 'Clinic Reports', 'url' => route('admin.reports.index'), 'class' => 'btn-secondary btn-small', 'icon' => 'chart-no-axes-combined'],
            ],
        ])

        <section class="kpi-strip" aria-label="Clinic overview metrics">
            <article class="metric-card luxury-metric admin-profit-priority {{ $profitMonth < 0 ? 'is-loss' : 'is-profit' }}">
                <span class="metric-icon"><i data-lucide="{{ $profitMonth < 0 ? 'trending-down' : 'trending-up' }}"></i></span>
                <div><span class="muted">{{ $profitMonth < 0 ? 'Net loss this month' : 'Net profit this month' }}</span><strong class="metric-value">RM {{ number_format(abs($profitMonth), 2) }}</strong><small class="profit-comparison {{ $profitChangePercent !== null && $profitChangePercent < 0 ? 'is-down' : '' }}">@if($profitChangePercent !== null){{ $profitChangePercent > 0 ? '+' : '' }}{{ number_format($profitChangePercent, 1) }}% vs last month @else No previous-month comparison @endif</small></div>
            </article>
            <article class="metric-card luxury-metric kpi-card-highlight">
                <span class="metric-icon"><i data-lucide="banknote"></i></span>
                <div><strong class="metric-value">RM {{ number_format($revenueToday, 2) }}</strong><span class="muted">Collected today</span><small>{{ $todayPaymentsCount }} paid payment{{ $todayPaymentsCount === 1 ? '' : 's' }}</small></div>
            </article>
            <article class="metric-card luxury-metric metric-lilac">
                <span class="metric-icon"><i data-lucide="calendar-check-2"></i></span>
                <div><strong class="metric-value">{{ $todayAppointmentsCount }}</strong><span class="muted">Today's appointments</span><small>{{ $outpatientTodayCount ?? 0 }} Outpatient · {{ $medicalCheckupTodayCount ?? 0 }} Checkup</small></div>
            </article>
            <article class="metric-card luxury-metric metric-blue">
                <span class="metric-icon"><i data-lucide="list-ordered"></i></span>
                <div><strong class="metric-value">{{ $activeQueueCount }}</strong><span class="muted">Active queue</span><small>{{ $awaitingCheckinCount }} awaiting QR · {{ $completedTodayCount }} done</small></div>
            </article>
            <article class="metric-card luxury-metric metric-sage">
                <span class="metric-icon"><i data-lucide="users-round"></i></span>
                <div><strong class="metric-value">{{ $patientCount }} <span class="metric-divider">/</span> {{ $doctorCount }}</strong><span class="muted">Patients / doctors</span><small>RM {{ number_format($expenseMonth, 2) }} expenses ({{ $graphMonth }})</small></div>
            </article>
        </section>

        <section class="dashboard-grid admin-insight-grid">
            <article class="panel finance-panel">
                <div class="panel-title">
                    <div><span class="eyebrow">Cash management</span><h2>Financial performance</h2></div>
                    <div class="finance-actions">
                        <a class="btn btn-secondary btn-small" href="{{ route('admin.expenses.index') }}"><i data-lucide="receipt-text"></i> Manage expenses</a>
                        <a class="btn btn-secondary btn-small" href="{{ route('admin.payments.index') }}"><i data-lucide="arrow-up-right"></i> Payments</a>
                    </div>
                </div>

                <div class="finance-summary">
                    <div><span>Collected this month</span><strong>RM {{ number_format($revenueMonth, 2) }}</strong></div>
                    <div><span>Recorded expenses</span><strong>RM {{ number_format($expenseMonth, 2) }}</strong></div>
                    <div><span>Pending collection</span><strong>RM {{ number_format($pendingPaymentTotal, 2) }}</strong></div>
                </div>

                <div class="finance-chart-toolbar">
                    <div class="finance-period-tabs" role="tablist" aria-label="Choose financial chart period">
                        <button class="active" type="button" role="tab" aria-selected="true" data-period="day">Daily · 30 days</button>
                        <button type="button" role="tab" aria-selected="false" data-period="month">Monthly · 12 months</button>
                    </div>
                    <span>Choose a chart point to reveal its breakdown</span>
                </div>

                <div class="finance-chart" data-finance-chart>
                    <div class="finance-chart-canvas"><svg class="finance-chart-svg" role="img" aria-label="Daily clinic collections, recorded expenses, and net profit"></svg><div class="finance-chart-hits" aria-label="Select a chart period"></div></div>
                    <div class="finance-chart-labels" aria-hidden="true"></div>
                    <div class="finance-chart-legend" aria-label="Chart series">
                        <span><i class="legend-revenue"></i> Collected</span>
                        <span><i class="legend-expense"></i> Expenses</span>
                        <span><i class="legend-profit"></i> Net profit</span>
                    </div>
                    <div class="finance-chart-detail" aria-live="polite" aria-atomic="true"><span class="finance-detail-pointer" aria-hidden="true">i</span><span>Click any day or month on the chart to view its financial details.</span></div>
                </div>
                <div class="finance-readout" aria-label="Financial analysis">
                    <div><span>Net margin · {{ $graphMonth }}</span><strong>{{ $revenueMonth > 0 ? number_format($profitMonth / $revenueMonth * 100, 1) . '%' : '—' }}</strong><small>Net profit ÷ collected revenue. Recorded entries only.</small></div>
                    <div><span>Expense share · {{ $graphMonth }}</span><strong>{{ $revenueMonth > 0 ? number_format($expenseMonth / $revenueMonth * 100, 1) . '%' : '—' }}</strong><small>Recorded expenses ÷ collected revenue.</small></div>
                    <div><span>Average paid invoice · last 30 days</span><strong>{{ $dailyGraph->sum('transactions') > 0 ? 'RM ' . number_format($dailyGraph->sum('revenue') / $dailyGraph->sum('transactions'), 2) : '—' }}</strong><small>Across {{ $dailyGraph->sum('transactions') }} paid transactions.</small></div>
                </div>
                <p class="finance-note">Net profit is calculated as successful payments minus expenses entered in the expense ledger. It reflects recorded entries only.</p>
                <script type="application/json" id="finance-chart-data">@json(['day' => $dailyGraph->values(), 'month' => $monthlyGraph->values()])</script>
            </article>

            <div class="grid" style="gap:16px;">
                <article class="panel">
                    <div class="panel-title">
                        <div><span class="eyebrow">Visit mix</span><h2>Service distribution</h2></div>
                        <a class="text-link" href="{{ route('admin.appointments.index') }}">All visits &rarr;</a>
                    </div>
                    <div class="service-donut-wrap">
                        <svg width="112" height="112" viewBox="0 0 112 112" role="img" aria-label="Outpatient vs Medical Checkup distribution">
                            <circle cx="56" cy="56" r="42" fill="none" stroke="#fce2ee" stroke-width="16"></circle>
                            <circle cx="56" cy="56" r="42" fill="none" stroke="#d41c6b" stroke-width="16" stroke-dasharray="{{ number_format($outpatientArc, 2, '.', '') }} {{ number_format($ringCircumference, 2, '.', '') }}" stroke-linecap="round" transform="rotate(-90 56 56)"></circle>
                            <text x="56" y="54" text-anchor="middle" font-size="14" font-weight="800" fill="#2f1c28">{{ ($outpatientTotalCount ?? 0) + ($medicalCheckupTotalCount ?? 0) }}</text>
                            <text x="56" y="68" text-anchor="middle" font-size="9" fill="#7a5f6e">Visits</text>
                        </svg>
                        <div class="service-donut-legend">
                            <div class="service-donut-item">
                                <span><i class="service-dot" style="background:#d41c6b;"></i>Outpatient</span>
                                <strong>{{ $outpatientTotalCount ?? 0 }} ({{ $outpatientPct }}%)</strong>
                            </div>
                            <div class="service-donut-item">
                                <span><i class="service-dot" style="background:#f9a8d4;"></i>Medical Checkup</span>
                                <strong>{{ $medicalCheckupTotalCount ?? 0 }} ({{ $checkupPct }}%)</strong>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="panel operations-panel" data-admin-flow-url="{{ route('admin.dashboard.flow') }}">
                <div class="panel-title">
                    <div><span class="eyebrow">Live clinic pulse</span><h2>Today's care flow</h2></div>
                    <span class="live-indicator"><span></span> Today</span>
                </div>
                <div class="operations-ring-wrap">
                    <div class="completion-ring" style="--completion: {{ $completionRateToday }}%"><span><strong>{{ $completionRateToday }}%</strong><small>complete</small></span></div>
                    <div><strong>{{ $completedTodayCount }} of {{ $todayAppointmentsCount }}</strong><p class="muted">appointments completed today</p></div>
                </div>
                <div class="admin-queue-flow" aria-label="Today's queue states">
                    <div class="admin-flow-step"><span class="admin-flow-icon amber"><i data-lucide="scan-line"></i></span><strong>{{ $awaitingCheckinCount }}</strong><small>QR check-in</small></div>
                    <i class="flow-arrow" data-lucide="chevron-right"></i>
                    <div class="admin-flow-step"><span class="admin-flow-icon blue"><i data-lucide="hourglass"></i></span><strong>{{ $waitingCount }}</strong><small>Waiting</small></div>
                    <i class="flow-arrow" data-lucide="chevron-right"></i>
                    <div class="admin-flow-step"><span class="admin-flow-icon rose"><i data-lucide="stethoscope"></i></span><strong>{{ $calledCount + $inConsultationCount }}</strong><small>With doctor</small></div>
                    <i class="flow-arrow" data-lucide="chevron-right"></i>
                    <div class="admin-flow-step"><span class="admin-flow-icon sage"><i data-lucide="check-check"></i></span><strong>{{ $completedTodayCount }}</strong><small>Complete</small></div>
                </div>
                <div class="admin-live-summary" aria-label="Current consultation summary">
                    <span><strong data-flow-consulted>{{ $consultedTodayCount }}</strong> consulted today</span>
                    <span><strong data-flow-waiting>{{ $waitingCount }}</strong> waiting for a doctor</span>
                    <span><strong data-flow-consulting>{{ $calledCount + $inConsultationCount }}</strong> being called or consulted</span>
                </div>
                <div class="admin-consulting-list" data-flow-doctors aria-live="polite">
                    @forelse ($nowConsulting as $consultingQueue)
                        <div><strong>{{ $consultingQueue->queue_number ?? 'Queue pending' }}</strong>
                            <span>{{ $consultingQueue->appointment?->patient?->patient_name ?? 'Patient unavailable' }}</span>
                            <small>{{ $consultingQueue->appointment?->doctor?->doctor_name ?? 'Doctor pending' }} · {{ $consultingQueue->room ?? 'Room pending' }}</small>
                        </div>
                    @empty
                        <p class="muted">No consultation is active at the moment.</p>
                    @endforelse
                </div>
                <div class="operations-bottom"><span><i data-lucide="users-round"></i> {{ $graphPatients }} patient visits over the last 7 days</span><div class="action-bar"><a href="{{ route('admin.reports.print-overall') }}" style="margin-right:10px;">Print overall report <i data-lucide="printer"></i></a><a href="{{ route('admin.queue.index') }}">Manage queue <i data-lucide="arrow-right"></i></a></div></div>
            </article>
            </div>
        </section>

<section class="panel management-hub">
            <div class="panel-title">
                <div><span class="eyebrow">Connected care team</span><h2>Management hub</h2></div>
                <span class="muted">Patients, clinicians, appointments and payments in one place</span>
            </div>
            <div class="management-links">
                <a href="{{ route('admin.patients.index') }}"><span class="management-icon rose"><i data-lucide="users-round"></i></span><span><strong>Patient accounts</strong><small>{{ $patientCount }} profiles · records and care history</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('admin.doctors.index') }}"><span class="management-icon sage"><i data-lucide="user-round-check"></i></span><span><strong>Care team</strong><small>{{ $doctorCount }} doctors · rooms and workload</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('admin.appointments.index') }}"><span class="management-icon lilac"><i data-lucide="calendar-days"></i></span><span><strong>Appointments</strong><small>{{ $todayAppointmentsCount }} scheduled today</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('admin.queue.index') }}"><span class="management-icon blue"><i data-lucide="list-ordered"></i></span><span><strong>Clinic queue</strong><small>{{ $activeQueueCount }} active check-ins today</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('admin.payments.index') }}"><span class="management-icon amber"><i data-lucide="wallet-cards"></i></span><span><strong>Payment ledger</strong><small>RM {{ number_format($pendingPaymentTotal, 2) }} awaiting collection</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('admin.expenses.index') }}"><span class="management-icon rose"><i data-lucide="receipt-text"></i></span><span><strong>Expense ledger</strong><small>RM {{ number_format($expenseMonth, 2) }} logged this month</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
                <a href="{{ route('admin.reports.index') }}"><span class="management-icon rose"><i data-lucide="chart-no-axes-combined"></i></span><span><strong>Clinic reports</strong><small>Revenue, appointments and outcomes</small></span><i class="management-arrow" data-lucide="arrow-up-right"></i></a>
            </div>
        </section>

        <section class="dashboard-grid admin-detail-grid">
            <article class="panel">
                <div class="panel-title">
                    <div><span class="eyebrow">Arrival &amp; consultation</span><h2>Live queue</h2></div>
                    <a class="text-link" href="{{ route('admin.queue.index') }}">Full queue <i data-lucide="arrow-up-right"></i></a>
                </div>
                <div class="admin-live-queue">
                    @forelse ($queues as $queue)
                        <div class="admin-live-row">
                            <span class="queue-token">{{ $queue->queue_number ?? 'QR' }}</span>
                            <div class="admin-live-person"><strong>{{ $queue->appointment->patient->patient_name }}</strong><small>{{ $queue->appointment->doctor?->doctor_name ?? 'Unassigned clinician' }} · {{ $queue->room ?? 'Room pending' }}</small></div>
                            <span class="status-pill {{ in_array($queue->queue_status, ['called', 'in_consultation'], true) ? 'warning' : ($queue->queue_status === 'waiting' ? 'success' : '') }}">{{ $queue->queue_status === 'awaiting_scan' ? 'QR check-in' : str_replace('_', ' ', $queue->queue_status) }}</span>
                        </div>
                    @empty
                        <div class="empty-state"><i data-lucide="coffee"></i><strong>Clinic queue is clear</strong><span>No patients are waiting for check-in or consultation.</span></div>
                    @endforelse
                </div>
            </article>

            <article class="panel">
                <div class="panel-title">
                    <div><span class="eyebrow">Cash desk</span><h2>Recent payments</h2></div>
                    <a class="text-link" href="{{ route('admin.payments.index') }}">Payment ledger <i data-lucide="arrow-up-right"></i></a>
                </div>
                <div class="admin-payment-list">
                    @forelse ($payments as $payment)
                        <div class="admin-payment-row">
                            <span class="payment-symbol"><i data-lucide="receipt-text"></i></span>
                            <div class="admin-live-person"><strong>{{ $payment->appointment?->patient?->patient_name ?? 'Patient account' }}</strong><small>{{ $payment->updated_at?->format('M d · h:i A') ?? 'Date pending' }} · {{ $payment->payment_method }}</small></div>
                            <div class="admin-payment-amount"><strong>RM {{ number_format($payment->payment_amount, 2) }}</strong><span class="status-pill {{ $payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $payment->payment_status }}</span></div>
                        </div>
                    @empty
                        <div class="empty-state"><i data-lucide="receipt-text"></i><strong>No transactions yet</strong><span>New payment activity will appear here.</span></div>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="dashboard-grid admin-detail-grid">
            <article class="panel">
                <div class="panel-title">
                    <div><span class="eyebrow">Clinical team</span><h2>Doctor workload today</h2></div>
                    <a class="text-link" href="{{ route('admin.doctors.index') }}">Manage doctors <i data-lucide="arrow-up-right"></i></a>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table">
                        <thead><tr><th>Doctor</th><th>Room</th><th>Paid appointments</th><th>Completed</th></tr></thead>
                        <tbody>
                            @forelse ($doctorWorkload as $doctor)
                                <tr><td><strong>{{ $doctor->doctor_name }}</strong><br><span class="muted">{{ $doctor->specialization }}</span></td><td>{{ $doctor->room }}</td><td>{{ $doctor->appointments_count }}</td><td><span class="status-pill success">{{ $doctor->completed_today_count }}</span></td></tr>
                            @empty
                                <tr><td colspan="4">No doctors are registered yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="panel">
                <div class="panel-title">
                    <div><span class="eyebrow">Patient relationships</span><h2>Recently added patients</h2></div>
                    <a class="text-link" href="{{ route('admin.patients.index') }}">Manage patients <i data-lucide="arrow-up-right"></i></a>
                </div>
                <div class="recent-patient-list">
                    @forelse ($patients as $patient)
                        <a href="{{ route('admin.patients.show', $patient) }}" class="recent-patient-row">
                            <span class="patient-avatar-mini">{{ collect(explode(' ', $patient->patient_name))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('') }}</span>
                            <span><strong>{{ $patient->patient_name }}</strong><small>{{ $patient->email }} · Patient #{{ $patient->id }}</small></span>
                            <i data-lucide="chevron-right"></i>
                        </a>
                    @empty
                        <div class="empty-state"><i data-lucide="user-round"></i><strong>No patient accounts</strong><span>Create a patient profile to begin.</span></div>
                    @endforelse
                </div>
            </article>
        </section>

        <section class="panel">
            <div class="panel-title">
                <div><span class="eyebrow">Latest activity</span><h2>Recent appointments</h2></div>
                <a class="btn btn-secondary btn-small" href="{{ route('admin.appointments.index') }}"><i data-lucide="calendar-days"></i> Appointment register</a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Patient</th><th>Doctor</th><th>Visit date</th><th>Payment</th><th>Queue</th><th>Status</th><th>View</th></tr></thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            <tr>
                                <td><strong>{{ $appointment->patient?->patient_name ?? 'Patient unavailable' }}</strong><br><span class="muted">#{{ $appointment->patient_id }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}<br><span class="muted">{{ $appointment->appointment_time->format('h:i A') }}</span></td>
                                <td><span class="status-pill {{ $appointment->payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment?->payment_status ?? 'pending' }}</span></td>
                                <td>{{ $appointment->queue?->queue_number ?? 'Awaiting check-in' }}</td>
                                <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                                <td><a class="btn btn-secondary btn-small" href="{{ route('admin.appointments.show', $appointment) }}"><i data-lucide="arrow-up-right"></i> Details</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7">No appointments have been booked yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <script>
        (() => {
            const root = document.querySelector('[data-finance-chart]');
            const dataNode = document.getElementById('finance-chart-data');
            if (!root || !dataNode) return;

            const series = JSON.parse(dataNode.textContent);
            const svg = root.querySelector('.finance-chart-svg');
            const hitLayer = root.querySelector('.finance-chart-hits');
            const labels = root.querySelector('.finance-chart-labels');
            const detail = root.querySelector('.finance-chart-detail');
            const ns = 'http://www.w3.org/2000/svg';
            let period = 'day';

            const money = value => new Intl.NumberFormat('en-MY', { style: 'currency', currency: 'MYR' }).format(Number(value || 0));
            const addSvg = (tag, attrs) => {
                const node = document.createElementNS(ns, tag);
                Object.entries(attrs).forEach(([key, value]) => node.setAttribute(key, value));
                svg.appendChild(node);
                return node;
            };

            function render(nextPeriod) {
                period = nextPeriod;
                const rows = series[period] || [];
                const width = Math.max(420, Math.round(root.querySelector('.finance-chart-canvas').getBoundingClientRect().width));
                const height = 270;
                const inset = { left: 62, right: 22, top: 20, bottom: 24 };
                const values = rows.flatMap(row => [Number(row.revenue), Number(row.expenses), Number(row.profit)]);
                const low = Math.min(0, ...values);
                const high = Math.max(1, ...values);
                const range = Math.max(1, high - low);
                const xAt = index => inset.left + (width - inset.left - inset.right) * (rows.length < 2 ? 0.5 : index / (rows.length - 1));
                const yAt = value => inset.top + (height - inset.top - inset.bottom) * ((high - Number(value)) / range);

                svg.replaceChildren();
                svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
                svg.setAttribute('aria-label', period === 'day' ? 'Daily clinic collections, recorded expenses, and net profit' : 'Monthly clinic collections, recorded expenses, and net profit');
                [0, 0.25, 0.5, 0.75, 1].forEach(fraction => {
                    const y = inset.top + (height - inset.top - inset.bottom) * fraction;
                    addSvg('line', { x1: inset.left, y1: y, x2: width - inset.right, y2: y, class: 'finance-gridline' });
                    const tick = addSvg('text', { x: inset.left - 8, y: y + 4, 'text-anchor': 'end', fill: '#66505d', 'font-size': 11 });
                    tick.textContent = 'RM ' + (high - range * fraction).toFixed(0);
                });

                const barWidth = Math.max(3, Math.min(16, (width - inset.left - inset.right) / Math.max(1, rows.length) * .32));
                if (rows.length) {
                    const points = rows.map((row, index) => `${xAt(index)},${yAt(row.profit)}`).join(' ');
                    addSvg('polygon', { points: `${xAt(0)},${yAt(0)} ${points} ${xAt(rows.length - 1)},${yAt(0)}`, fill: '#168467', 'fill-opacity': '.13' });
                    rows.forEach((row, index) => {
                        [['revenue', '#d66c98', -barWidth], ['expenses', '#c48623', 1]].forEach(([key, color, offset]) => {
                            addSvg('rect', { x: xAt(index) + offset, y: Math.min(yAt(row[key]), yAt(0)), width: barWidth, height: Math.abs(yAt(row[key]) - yAt(0)), fill: color, rx: 2 });
                        });
                    });
                    addSvg('polyline', { points, fill: 'none', stroke: '#168467', 'stroke-width': 3 });
                    rows.forEach((row, index) => addSvg('circle', { cx: xAt(index), cy: yAt(row.profit), r: 3, fill: '#168467' }));
                }

                hitLayer.replaceChildren();
                labels.replaceChildren();
                const tickIndexes = new Set([0, rows.length - 1]);
                const interval = period === 'day' ? 5 : 1;
                rows.forEach((row, index) => {
                    const x = xAt(index);
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'finance-chart-hit';
                    button.style.left = `${(x / width) * 100}%`;
                    button.style.width = `${Math.max(12, Math.min(24, (width / Math.max(1, rows.length - 1)) * .86))}px`;
                    button.style.setProperty('--profit-position', `${(yAt(row.profit) / height) * 100}%`);
                    button.setAttribute('aria-label', `Show financial breakdown for ${row.date}`);
                    button.title = `View ${row.date}`;
                    button.addEventListener('click', () => showDetails(row, button));
                    button.addEventListener('focus', () => showDetails(row, button));
                    button.addEventListener('mouseenter', () => showDetails(row, button));
                    hitLayer.appendChild(button);

                    if (index % interval === 0 || index === rows.length - 1) tickIndexes.add(index);
                });
                [...tickIndexes].sort((a, b) => a - b).forEach(index => {
                    const label = document.createElement('span');
                    label.textContent = rows[index].label;
                    label.style.left = `${(xAt(index) / width) * 100}%`;
                    labels.appendChild(label);
                });
                detail.classList.remove('has-selection');
                detail.innerHTML = '<span class="finance-detail-pointer" aria-hidden="true">i</span><span>Click any day or month on the chart to view its financial details.</span>';
            }

            function showDetails(row, selectedButton) {
                hitLayer.querySelectorAll('.finance-chart-hit').forEach(button => button.classList.toggle('selected', button === selectedButton));
                detail.classList.add('has-selection');
                const periodLabel = period === 'day' ? 'Day' : 'Month';
                detail.innerHTML = `<div class="finance-detail-heading"><span>${periodLabel} breakdown</span><strong>${row.date}</strong></div>
                    <div class="finance-detail-values"><div><span>Collected</span><strong>${money(row.revenue)}</strong></div>
                    <div><span>Recorded expenses</span><strong>${money(row.expenses)}</strong></div>
                    <div class="net"><span>Net profit</span><strong>${money(row.profit)}</strong></div></div>
                    <small>${row.transactions} paid transaction${row.transactions === 1 ? '' : 's'} · ${row.expense_entries} expense entr${row.expense_entries === 1 ? 'y' : 'ies'}</small>`;
            }

            root.closest('.finance-panel').querySelectorAll('[data-period]').forEach(button => {
                button.addEventListener('click', () => {
                    root.closest('.finance-panel').querySelectorAll('[data-period]').forEach(tab => {
                        const active = tab === button;
                        tab.classList.toggle('active', active);
                        tab.setAttribute('aria-selected', active ? 'true' : 'false');
                    });
                    render(button.dataset.period);
                });
            });

            render('day');
            window.addEventListener('resize', () => render(period), { passive: true });
        })();
    </script>
@endsection
