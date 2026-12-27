@extends('layouts.app')

@section('title', 'Admin Report - Blossom Clinic')
@section('eyebrow', 'Admin / Report')
@section('page_title', 'Clinic Report')

@section('content')
    {{-- Admin report page: print/download consultation reports and review income. --}}
    <div class="grid">
        <section class="admin-grid kpi-strip-slim">
            <div class="metric-card is-paid-glow"><span class="metric-icon"><i data-lucide="calendar-days"></i></span><div><div class="metric-value">RM {{ number_format($incomeToday, 2) }}</div><span class="muted">Income Today</span></div></div>
            <div class="metric-card kpi-glow-teal"><span class="metric-icon"><i data-lucide="calendar-range"></i></span><div><div class="metric-value">RM {{ number_format($incomeMonth, 2) }}</div><span class="muted">Income This Month</span></div></div>
            <div class="metric-card kpi-glow-violet"><span class="metric-icon"><i data-lucide="trending-up"></i></span><div><div class="metric-value">RM {{ number_format($incomeYear, 2) }}</div><span class="muted">Income This Year</span></div></div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <div>
                    <h2>Role &amp; Visit Filters</h2>
                    <p class="muted" style="margin:2px 0 0;font-size:.74rem;">Filter reports by Role, User Name, Visit Type, or Date Range.</p>
                </div>
                <div class="action-bar">
                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.reports.export', request()->query()) }}" download data-no-loader title="Export Filtered CSV" aria-label="Export Filtered CSV"><i data-lucide="download" aria-hidden="true"></i></a>
                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.reports.print-overall', request()->query()) }}" title="Print Overall Report (1 Page)" aria-label="Print Overall Report (1 Page)"><i data-lucide="printer" aria-hidden="true"></i></a>
                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.reports.print') }}" title="Print Individual Sheets" aria-label="Print Individual Sheets"><i data-lucide="files" aria-hidden="true"></i></a>
                </div>
            </div>
            <form class="search-form search-unified search-inline-bar" method="GET" action="{{ route('admin.reports.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="user_name" value="{{ $userName ?? '' }}" placeholder="Search name, doctor, status (paid/pending), date, temp, height, weight, BMI, queue, or diagnosis...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Apply</button>
                    @if (($roleFilter ?? 'all') !== 'all' || ($serviceType ?? null) || ($userName ?? '') !== '' || ($paymentStatus ?? '') !== '' || ($appointmentStatus ?? '') !== '' || ($doctorFilter ?? '') !== '' || ($clinicalFlag ?? '') !== '' || ($dateFrom ?? null) || ($dateTo ?? null))
                        <a class="text-link" href="{{ route('admin.reports.index') }}">Reset</a>
                    @endif
                </div>
                <div class="search-filters-row">
                    <select name="role" aria-label="Filter role">
                        <option value="all" @selected(($roleFilter ?? 'all') === 'all')>All Roles</option>
                        <option value="doctor" @selected(($roleFilter ?? '') === 'doctor')>Doctors</option>
                        <option value="staff" @selected(($roleFilter ?? '') === 'staff')>Staff</option>
                        <option value="admin" @selected(($roleFilter ?? '') === 'admin')>Admins</option>
                    </select>
                    <select name="service_type" aria-label="Filter visit type">
                        <option value="">All Visit Types</option>
                        <option value="outpatient" @selected(($serviceType ?? '') === 'outpatient')>Outpatient ({{ $outpatientCount ?? 0 }})</option>
                        <option value="medical_checkup" @selected(($serviceType ?? '') === 'medical_checkup')>Medical Checkup ({{ $medicalCheckupCount ?? 0 }})</option>
                    </select>
                    <select name="payment_status" aria-label="Filter payment status">
                        <option value="">All Pay Status</option>
                        <option value="paid" @selected(($paymentStatus ?? '') === 'paid')>Paid</option>
                        <option value="pending" @selected(($paymentStatus ?? '') === 'pending')>Pending</option>
                        <option value="cancelled" @selected(($paymentStatus ?? '') === 'cancelled')>Cancelled</option>
                        <option value="failed" @selected(($paymentStatus ?? '') === 'failed')>Failed</option>
                        <option value="refunded" @selected(($paymentStatus ?? '') === 'refunded')>Refunded</option>
                    </select>
                    <select name="appointment_status" aria-label="Filter visit status">
                        <option value="">All Visit Status</option>
                        <option value="completed" @selected(($appointmentStatus ?? '') === 'completed')>Completed</option>
                        <option value="payment_required" @selected(($appointmentStatus ?? '') === 'payment_required')>Payment Required</option>
                        <option value="in_consultation" @selected(($appointmentStatus ?? '') === 'in_consultation')>In Consultation</option>
                        <option value="waiting" @selected(($appointmentStatus ?? '') === 'waiting')>Waiting</option>
                        <option value="cancelled" @selected(($appointmentStatus ?? '') === 'cancelled')>Cancelled</option>
                    </select>
                    <select name="doctor_id" aria-label="Filter doctor">
                        <option value="">All Doctors</option>
                        @foreach (($doctorsList ?? collect()) as $doc)
                            <option value="{{ $doc->id }}" @selected((string) ($doctorFilter ?? '') === (string) $doc->id)>{{ $doc->doctor_name }}</option>
                        @endforeach
                    </select>
                    <select name="clinical_flag" aria-label="Filter clinical flag">
                        <option value="">All Findings</option>
                        <option value="abnormal" @selected(($clinicalFlag ?? '') === 'abnormal')>Abnormal ({{ $abnormalReportsCount ?? 0 }})</option>
                        <option value="normal" @selected(($clinicalFlag ?? '') === 'normal')>Normal Only</option>
                        <option value="follow_up" @selected(($clinicalFlag ?? '') === 'follow_up')>Has Follow-Up ({{ $followUpReportsCount ?? 0 }})</option>
                    </select>
                    <label class="filter-date-field"><span>Start</span><input name="date_from" type="date" value="{{ $dateFrom ?? '' }}" aria-label="Start date"></label>
                    <label class="filter-date-field"><span>End</span><input name="date_to" type="date" value="{{ $dateTo ?? '' }}" aria-label="End date"></label>
                </div>
            </form>
        </section>

        @if (in_array($roleFilter ?? 'all', ['all', 'doctor'], true))
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Payment For Each Doctor &amp; Clinical Performance</h2>
                    <span class="status-pill pill-compact">{{ $doctorReports->count() }} doctors</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Doctor Name</th>
                                <th>Specialization</th>
                                <th>Room</th>
                                <th>Outpatient</th>
                                <th>Medical Checkup</th>
                                <th>Total Visits</th>
                                <th>Follow-Ups Set</th>
                                <th>Paid Revenue (RM)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($doctorReports as $doc)
                                <tr>
                                    <td><strong>{{ $doc['name'] }}</strong><br><span class="muted">{{ $doc['email'] }}</span></td>
                                    <td>{{ $doc['specialization'] }}</td>
                                    <td>{{ $doc['room'] }}</td>
                                    <td>{{ $doc['outpatient_count'] }}</td>
                                    <td>{{ $doc['checkup_count'] }}</td>
                                    <td>{{ $doc['total_visits'] }}</td>
                                    <td>{{ $doc['follow_ups_count'] }}</td>
                                    <td><strong>RM {{ number_format($doc['revenue'], 2) }}</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="8">No matching doctor report data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if (in_array($roleFilter ?? 'all', ['all', 'staff'], true))
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Staff Clinical Screening Report (by Staff Name)</h2>
                    <span class="status-pill pill-compact">{{ $staffReports->count() }} staff</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Staff Name</th>
                                <th>Email</th>
                                <th>Total Screenings Saved</th>
                                <th>Temperatures Recorded</th>
                                <th>Full Checkups Screened</th>
                                <th>Latest Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($staffReports as $staff)
                                <tr>
                                    <td><strong>{{ $staff['name'] }}</strong></td>
                                    <td>{{ $staff['email'] }}</td>
                                    <td>{{ $staff['screenings_recorded'] }}</td>
                                    <td>{{ $staff['temperatures_recorded'] }}</td>
                                    <td>{{ $staff['checkups_screened'] }}</td>
                                    <td>{{ $staff['last_recorded_at'] ? \Carbon\Carbon::parse($staff['last_recorded_at'])->format('M d, Y h:i A') : '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No matching staff report data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if (in_array($roleFilter ?? 'all', ['all', 'admin'], true))
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Admin Clinic Operations Overview (by Admin Name)</h2>
                    <span class="status-pill pill-compact">{{ $adminReports->count() }} admin</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Admin Name</th>
                                <th>Email</th>
                                <th>Outpatient Visits</th>
                                <th>Medical Checkups</th>
                                <th>Total Revenue</th>
                                <th>Expenses</th>
                                <th>Net Profit</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($adminReports as $adm)
                                <tr>
                                    <td><strong>{{ $adm['name'] }}</strong></td>
                                    <td>{{ $adm['email'] }}</td>
                                    <td>{{ $adm['outpatient_total'] }}</td>
                                    <td>{{ $adm['checkup_total'] }}</td>
                                    <td>RM {{ number_format($adm['paid_revenue'], 2) }}</td>
                                    <td>RM {{ number_format($adm['expenses_total'], 2) }}</td>
                                    <td><strong>RM {{ number_format($adm['net_profit'], 2) }}</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="7">No matching admin report data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Full Consultation &amp; Screening Reports (Admin Full Access)</h2>
                <span class="status-pill pill-compact">{{ $completedReports->count() }} reports</span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Visit Type</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Staff Screener</th>
                            <th>Temp / Checkup</th>
                            <th>Fee &amp; Payment</th>
                            <th>Follow-Up</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($completedReports as $appointment)
                            @php($scr = $appointment->screening)
                            @php($rec = $appointment->medicalRecord)
                            <tr>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                                <td><span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></td>
                                <td>{{ $appointment->patient->patient_name }}</td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $scr?->recorder?->name ?? 'Clinic Staff' }}</td>
                                <td>
                                    {{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}
                                    @if ($appointment->isMedicalCheckup() && $scr)
                                        <br><span class="muted">BP {{ $scr->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic : '—' }} · {{ $scr->completedCount() }}/5</span>
                                    @endif
                                </td>
                                @php($rptPayStatus = $appointment->payment?->payment_status ?? 'pending')
                                @php($rptPayTone = match ($rptPayStatus) { 'paid' => 'success', 'pending' => 'warning', 'failed', 'cancelled' => 'danger', 'refunded' => 'violet', default => '' })
                                <td>
                                    <strong>RM {{ number_format((float) ($rec?->consultation_fee ?? $appointment->payment?->payment_amount ?? 80), 2) }}</strong><br>
                                    <span class="status-pill pill-compact {{ $rptPayTone }}">{{ ucfirst($rptPayStatus) }}</span>
                                </td>
                                <td>{{ $rec?->follow_up_date?->format('M d, Y') ?? $rec?->follow_up_at?->format('M d, Y') ?? '—' }}</td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.reports.print-one', $appointment) }}" title="View Report" aria-label="View Report"><i data-lucide="eye" aria-hidden="true"></i></a>
                                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.reports.download-one', $appointment) }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9">No reports generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
