@extends('layouts.app')

@section('title', 'Payment Record - Blossom Clinic')
@section('eyebrow', 'Admin / Payment Record')
@section('page_title', 'Payment Record')

@section('content')
    <div class="grid">
        <section class="kpi-strip kpi-strip-slim kpi-strip-5" data-live-summary="payments-kpis">
            <div class="metric-card is-paid-glow">
                <span class="metric-icon"><i data-lucide="badge-check"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($paidTotal, 2) }}</div>
                    <span class="muted">Period Paid Revenue</span>
                    <small>{{ $payments->where('payment_status', 'paid')->count() }} paid · {{ $uniquePatientCount }} patients</small>
                </div>
            </div>
            <div class="metric-card kpi-glow-amber">
                <span class="metric-icon"><i data-lucide="receipt-text"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($periodExpensesTotal, 2) }}</div>
                    <span class="muted">Period Expenses</span>
                    <small>{{ $periodExpenses->count() }} ledger entries</small>
                </div>
            </div>
            <div class="metric-card {{ $periodNetProfit < 0 ? 'kpi-glow-coral' : 'kpi-glow-teal' }}">
                <span class="metric-icon"><i data-lucide="{{ $periodNetProfit < 0 ? 'trending-down' : 'trending-up' }}"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($periodNetProfit, 2) }}</div>
                    <span class="muted">{{ $periodNetProfit < 0 ? 'Period Net Loss' : 'Period Net Profit' }}</span>
                    <small>Margin: {{ $periodMarginPct !== null ? number_format($periodMarginPct, 1) . '%' : '—' }}</small>
                </div>
            </div>
            <div class="metric-card is-pending-glow">
                <span class="metric-icon"><i data-lucide="clock-alert"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($pendingTotal, 2) }}</div>
                    <span class="muted">Pending Invoices</span>
                    <small>Failed: RM {{ number_format($failedTotal, 2) }}</small>
                </div>
            </div>
            <div class="metric-card kpi-glow-violet">
                <span class="metric-icon"><i data-lucide="calendar-range"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($incomeMonth, 0) }}</div>
                    <span class="muted">This Month / Year</span>
                    <small>Today: RM {{ number_format($incomeToday, 2) }} · Yr: RM {{ number_format($incomeYear, 0) }}</small>
                </div>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <div>
                    <h2>Manage Payment Record &amp; Profit Report</h2>
                    <p class="muted" style="margin:2px 0 0;font-size:.76rem;">
                        @if ($dateFrom || $dateTo)
                            Showing period <strong>{{ $dateFrom ?: 'Start' }} &rarr; {{ $dateTo ?: 'Today' }}</strong>
                        @else
                            Showing <strong>all recorded dates</strong>
                        @endif
                        · Outpatient A: RM {{ number_format($outpatientPaidTotal, 2) }} · Checkup B: RM {{ number_format($checkupPaidTotal, 2) }}
                    </p>
                </div>
                <div class="action-bar">
                    <span class="status-pill pill-compact">{{ $payments->count() }} transactions</span>
                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.payments.export', request()->query()) }}" download data-no-loader title="Export CSV" aria-label="Export CSV"><i data-lucide="download" aria-hidden="true"></i></a>
                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.payments.print', request()->query()) }}" title="Print Payment &amp; Profit Report" aria-label="Print Payment &amp; Profit Report"><i data-lucide="printer" aria-hidden="true"></i></a>
                </div>
            </div>

            <form class="search-form search-unified search-inline-bar" method="GET" action="{{ route('admin.payments.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search #Pay, #Pt, patient, IC, doctor, bank, ref, queue, date, status, or amount...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Apply</button>
                    @if ($search || ($statusFilter ?? '') || ($serviceType ?? '') || ($appointmentStatus ?? '') || ($methodFilter ?? '') || ($doctorFilter ?? '') || ($dateFrom ?? null) || ($dateTo ?? null) || ($selectedMonth ?? ''))
                        <a class="text-link" href="{{ route('admin.payments.index') }}">Clear</a>
                    @endif
                </div>
                <div class="search-filters-row">
                    <label class="filter-date-field"><span>Month</span><input type="month" name="month" value="{{ $selectedMonth ?? '' }}" aria-label="Filter month"></label>
                    <select name="status" aria-label="Filter payment status">
                        <option value="">All pay statuses</option>
                        <option value="paid" @selected(($statusFilter ?? '') === 'paid')>Paid</option>
                        <option value="pending" @selected(($statusFilter ?? '') === 'pending')>Pending</option>
                        <option value="failed" @selected(($statusFilter ?? '') === 'failed')>Failed</option>
                        <option value="cancelled" @selected(($statusFilter ?? '') === 'cancelled')>Cancelled</option>
                        <option value="refunded" @selected(($statusFilter ?? '') === 'refunded')>Refunded</option>
                    </select>
                    <select name="service_type" aria-label="Filter visit type">
                        <option value="">All visit types</option>
                        <option value="outpatient" @selected(($serviceType ?? '') === 'outpatient')>Outpatient (A)</option>
                        <option value="medical_checkup" @selected(($serviceType ?? '') === 'medical_checkup')>Medical Checkup (B)</option>
                    </select>
                    <select name="appointment_status" aria-label="Filter visit status">
                        <option value="">All visit statuses</option>
                        <option value="completed" @selected(($appointmentStatus ?? '') === 'completed')>Completed</option>
                        <option value="payment_required" @selected(($appointmentStatus ?? '') === 'payment_required')>Payment Required</option>
                        <option value="in_consultation" @selected(($appointmentStatus ?? '') === 'in_consultation')>In Consultation</option>
                        <option value="waiting" @selected(($appointmentStatus ?? '') === 'waiting')>Waiting</option>
                        <option value="cancelled" @selected(($appointmentStatus ?? '') === 'cancelled')>Cancelled</option>
                    </select>
                    <select name="doctor_id" aria-label="Filter doctor">
                        <option value="">All doctors</option>
                        @foreach (($doctorsList ?? collect()) as $doc)
                            <option value="{{ $doc->id }}" @selected((string) ($doctorFilter ?? '') === (string) $doc->id)>{{ $doc->doctor_name }}</option>
                        @endforeach
                    </select>
                    <select name="payment_method" aria-label="Filter bank or method">
                        <option value="">All banks / methods</option>
                        @foreach (($availableMethods ?? collect()) as $m)
                            <option value="{{ $m }}" @selected(($methodFilter ?? '') === $m)>{{ $m }}</option>
                        @endforeach
                    </select>
                    <label class="filter-date-field"><span>Start</span><input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" aria-label="Start date"></label>
                    <label class="filter-date-field"><span>End</span><input type="date" name="date_to" value="{{ $dateTo ?? '' }}" aria-label="End date"></label>
                </div>
            </form>

            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>#Pay</th>
                            <th>#Appt</th>
                            <th>#Pt</th>
                            <th>Patient &amp; IC</th>
                            <th>Queue / Type</th>
                            <th>Doctor</th>
                            <th>Bank / Method</th>
                            <th>Date</th>
                            <th>Amount (RM)</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $payment)
                            <tr>
                                <td><strong>#{{ $payment->id }}</strong></td>
                                <td>#{{ $payment->appointment_id }}</td>
                                <td><strong>#{{ $payment->appointment?->patient?->id ?? '—' }}</strong></td>
                                <td>
                                    <strong>{{ $payment->appointment?->patient?->patient_name ?? 'Patient' }}</strong><br>
                                    <span class="muted">{{ $payment->appointment?->patient?->ic_number ?? '—' }}</span>
                                </td>
                                <td>
                                    <strong>{{ $payment->appointment?->queue?->queue_number ?? 'No queue' }}</strong><br>
                                    <span class="status-pill pill-compact {{ $payment->appointment?->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $payment->appointment?->isMedicalCheckup() ? 'Checkup B' : 'Outp. A' }}</span>
                                </td>
                                <td>{{ $payment->appointment?->doctor?->doctor_name ?? 'Next available' }}</td>
                                <td>{{ $payment->payment_method }}</td>
                                <td>{{ ($payment->payment_date ?? $payment->appointment?->appointment_date)?->format('d M Y') ?? '—' }}</td>
                                <td><strong>RM {{ number_format($payment->payment_amount, 2) }}</strong></td>
                                @php($payTone = match ($payment->payment_status) { 'paid' => 'success', 'pending' => 'warning', 'failed', 'cancelled' => 'danger', 'refunded' => 'violet', default => '' })
                                <td><span class="status-pill pill-compact {{ $payTone }}">{{ ucfirst($payment->payment_status) }}</span></td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.payments.show', $payment) }}" title="View Details" aria-label="View Details"><i data-lucide="eye" aria-hidden="true"></i></a>
                                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.payments.edit', $payment) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                                    <form class="delete-form" method="POST" action="{{ route('admin.payments.destroy', $payment) }}" onsubmit="return confirm('Delete this payment record permanently?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-small btn-icon-only" type="submit" title="Delete" aria-label="Delete"><i data-lucide="trash-2" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr data-empty-row><td colspan="11">No payment records matched your filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
