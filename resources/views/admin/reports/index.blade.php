@extends('layouts.app')

@section('title', 'Admin Report - Blossom Clinic')
@section('eyebrow', 'Admin / Report')
@section('page_title', 'Clinic Report')

@section('content')
    {{-- Admin report page: print/download consultation reports and review income. --}}
    <div class="grid">
        <section class="admin-grid">
            <div class="metric-card"><span class="metric-icon">D</span><div><div class="metric-value">RM {{ number_format($incomeToday, 2) }}</div><span class="muted">Income Today</span></div></div>
            <div class="metric-card"><span class="metric-icon">M</span><div><div class="metric-value">RM {{ number_format($incomeMonth, 2) }}</div><span class="muted">Income This Month</span></div></div>
            <div class="metric-card"><span class="metric-icon">Y</span><div><div class="metric-value">RM {{ number_format($incomeYear, 2) }}</div><span class="muted">Income This Year</span></div></div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Payment For Each Doctor</h2>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Total Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paymentByDoctor as $doctor => $total)
                                <tr>
                                    <td>{{ $doctor }}</td>
                                    <td>RM {{ number_format($total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2">No paid payment records.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">
                    <h2>Doctor Patient Handling</h2>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Patients Completed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($patientsHandledByDoctor as $doctor => $count)
                                <tr>
                                    <td>{{ $doctor }}</td>
                                    <td>{{ $count }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2">No completed appointments yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <div>
                    <h2>Role &amp; Visit Filters</h2>
                    <p class="muted">Filter reports by Role (Doctor / Staff / Admin), User Name, Visit Type (Outpatient / Medical Checkup), or Date Range.</p>
                </div>
                <div class="action-bar">
                    <a class="btn btn-primary" href="{{ route('admin.reports.print-overall', request()->query()) }}"><i data-lucide="printer"></i> Print Overall Report (1 Page)</a>
                    <a class="btn btn-secondary" href="{{ route('admin.reports.print') }}"><i data-lucide="files"></i> Print Individual Sheets</a>
                </div>
            </div>
            <form class="search-form" method="GET" action="{{ route('admin.reports.index') }}">
                <select name="role" aria-label="Filter role">
                    <option value="all" @selected(($roleFilter ?? 'all') === 'all')>All Roles (Doctor, Staff, Admin)</option>
                    <option value="doctor" @selected(($roleFilter ?? '') === 'doctor')>Doctors</option>
                    <option value="staff" @selected(($roleFilter ?? '') === 'staff')>Staff</option>
                    <option value="admin" @selected(($roleFilter ?? '') === 'admin')>Admins</option>
                </select>
                <select name="service_type" aria-label="Filter visit type">
                    <option value="">All Visit Types</option>
                    <option value="outpatient" @selected(($serviceType ?? '') === 'outpatient')>Outpatient ({{ $outpatientCount ?? 0 }})</option>
                    <option value="medical_checkup" @selected(($serviceType ?? '') === 'medical_checkup')>Medical Checkup ({{ $medicalCheckupCount ?? 0 }})</option>
                </select>
                <input name="user_name" value="{{ $userName ?? '' }}" placeholder="Search by user name (Doctor, Staff, Patient)">
                <input name="date_from" type="date" value="{{ $dateFrom ?? '' }}" aria-label="From date">
                <input name="date_to" type="date" value="{{ $dateTo ?? '' }}" aria-label="To date">
                <button class="btn btn-secondary" type="submit"><i data-lucide="filter"></i> Apply Filter</button>
                @if (($roleFilter ?? 'all') !== 'all' || ($serviceType ?? null) || ($userName ?? '') !== '' || ($dateFrom ?? null) || ($dateTo ?? null))
                    <a class="text-link" href="{{ route('admin.reports.index') }}">Reset</a>
                @endif
            </form>
        </section>

        @if (in_array($roleFilter ?? 'all', ['all', 'doctor'], true))
            <section class="panel">
                <div class="panel-title">
                    <h2>Doctor Performance Report (by Doctor Name)</h2>
                    <span class="status-pill">{{ $doctorReports->count() }} doctors</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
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
            <section class="panel">
                <div class="panel-title">
                    <h2>Staff Clinical Screening Report (by Staff Name)</h2>
                    <span class="status-pill">{{ $staffReports->count() }} staff</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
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
            <section class="panel">
                <div class="panel-title">
                    <h2>Admin Clinic Operations Overview (by Admin Name)</h2>
                    <span class="status-pill">{{ $adminReports->count() }} admin</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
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

        <section class="panel">
            <div class="panel-title">
                <h2>Full Consultation &amp; Screening Reports (Admin Full Access)</h2>
                <span class="status-pill">{{ $completedReports->count() }} reports</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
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
                                <td>
                                    <strong>RM {{ number_format((float) ($rec?->consultation_fee ?? $appointment->payment?->payment_amount ?? 80), 2) }}</strong><br>
                                    <span class="status-pill {{ $appointment->payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment?->payment_status ?? 'pending' }}</span>
                                </td>
                                <td>{{ $rec?->follow_up_date?->format('M d, Y') ?? $rec?->follow_up_at?->format('M d, Y') ?? '—' }}</td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small" href="{{ route('admin.reports.print-one', $appointment) }}"><i data-lucide="printer"></i> Print</a>
                                    <a class="btn btn-primary btn-small" href="{{ route('admin.reports.download-one', $appointment) }}"><i data-lucide="download"></i> Download</a>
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
