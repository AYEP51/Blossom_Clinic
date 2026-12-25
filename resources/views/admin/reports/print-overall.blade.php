<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic · Comprehensive Overall Report</title>
    <style>
        @page { size: A4 landscape; margin: 5mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            color: #2f1f29;
            background: #fff;
            font-size: 8.6px;
            line-height: 1.28;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            background: #fff2f7;
            border-bottom: 1.5px solid #ecc6d7;
            margin-bottom: 8px;
            font-size: 11px;
        }
        .toolbar form { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 0; }
        .toolbar label { display: inline-flex; align-items: center; gap: 4px; font-weight: 700; color: #6d2649; font-size: 10.5px; }
        .toolbar input, .toolbar select {
            border: 1px solid #d9b2c5; border-radius: 6px; padding: 4px 6px;
            font-size: 10.5px; background: #fff; color: #2f1f29;
        }
        .toolbar a, .toolbar button {
            border: 1px solid #c986a5; background: #9b275b; color: #fff;
            text-decoration: none; padding: 5px 10px; border-radius: 7px;
            font-weight: 700; font-size: 10.5px; cursor: pointer; white-space: nowrap;
        }
        .toolbar a.ghost, .toolbar button.ghost { background: #fff; color: #7a214b; }
        .sheet { max-width: 100%; margin: 0 auto; padding: 4px 10px 8px; }
        .head {
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 2px solid #e6a8c3; padding-bottom: 5px; margin-bottom: 6px;
        }
        .head-left { display: flex; align-items: center; gap: 8px; }
        .head h1 { margin: 0; font-size: 13.5px; color: #7a214b; }
        .muted { color: #6f5563; }
        .kpi-strip {
            display: grid; grid-template-columns: repeat(8, minmax(0, 1fr));
            gap: 4px; margin-bottom: 6px;
        }
        .kpi-box { border: 1px solid #ead1dd; border-radius: 6px; padding: 4px 6px; background: #fff9fc; }
        .kpi-box.is-profit { background: #ecfdf5; border-color: #6ee7b7; }
        .kpi-box.is-loss { background: #fef2f2; border-color: #fca5a5; }
        .kpi-box span { display: block; font-size: 7.2px; text-transform: uppercase; letter-spacing: .04em; color: #7b5d6d; }
        .kpi-box strong { font-size: 10.2px; color: #7a214b; font-variant-numeric: tabular-nums; }
        .kpi-box.is-profit strong { color: #065f46; }
        .kpi-box.is-loss strong { color: #991b1b; }
        .split-grid { display: grid; grid-template-columns: 1.25fr 1fr 1fr; gap: 6px; margin-bottom: 6px; }
        section { margin-bottom: 6px; }
        h2 {
            margin: 0 0 3px; font-size: 9.2px; color: #7a214b;
            text-transform: uppercase; letter-spacing: .04em;
        }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; }
        tr { page-break-inside: avoid; }
        th, td {
            border: 1px solid #e6d1dc; padding: 2.5px 4px;
            text-align: left; vertical-align: top;
        }
        td.nowrap, th.nowrap { white-space: nowrap; }
        td.wrap { white-space: normal; word-break: break-word; max-width: 170px; }
        th { background: #fdf1f6; color: #6d2649; font-weight: 700; font-size: 7.8px; }
        tfoot td, .summary-total-row td { background: #fff4f9; font-weight: 800; color: #4f1833; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .footer {
            display: flex; justify-content: space-between; align-items: flex-end;
            margin-top: 8px; padding-top: 5px; border-top: 1px dashed #dfbfd0;
            page-break-inside: avoid;
        }
        .table-scroll { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .master-table td.scr-cell { min-width: 190px; max-width: 310px; white-space: normal; line-height: 1.28; }
        .master-table .scr-line { display: block; margin-bottom: 1.5px; }
        .master-table .scr-line b { color: #6d2649; font-weight: 700; }
        .master-table .meta-sub { display: block; color: #6f5563; font-size: 7.4px; line-height: 1.22; }
        .master-table .pay-pill { display: inline-block; padding: 1px 5px; border-radius: 999px; font-size: 6.8px; font-weight: 800; border: 1px solid #d9b2c5; background: #fff4f9; color: #7a214b; }
        .master-table .pay-pill.is-paid { background: #ecfdf5; border-color: #86efac; color: #166534; }
        .master-table .pay-pill.is-pending { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
        @media screen and (max-width: 767px) {
            body { font-size: 7.6px; }
            .toolbar { padding: 6px 8px; gap: 5px; font-size: 10px; }
            .toolbar input, .toolbar select, .toolbar a, .toolbar button { font-size: 9.5px; padding: 3px 6px; }
            .sheet { padding: 4px 5px 8px; }
            .head h1 { font-size: 11px; }
            .kpi-strip { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 3px; }
            .kpi-box { padding: 3px 4px; }
            .kpi-box span { font-size: 6.2px; }
            .kpi-box strong { font-size: 8.6px; }
            .split-grid { grid-template-columns: 1fr; gap: 5px; }
            .table-scroll table { min-width: 560px; table-layout: auto; }
            .table-scroll .master-table { min-width: 820px; table-layout: auto; }
            th, td { font-size: 7.2px; padding: 3px 4px; word-break: normal; overflow-wrap: break-word; }
            td.nowrap, th.nowrap { white-space: nowrap; }
        }
        @media print {
            .toolbar { display: none !important; }
            .table-scroll { overflow: visible !important; }
            .table-scroll table, .table-scroll .master-table { min-width: 0 !important; width: 100% !important; table-layout: auto !important; }
            html, body { width: 100%; margin: 0; padding: 0; font-size: 7.2px; line-height: 1.24; }
            .sheet { width: 100%; max-width: 100%; margin: 0; padding: 0; }
            .kpi-strip { grid-template-columns: repeat(8, minmax(0, 1fr)) !important; gap: 4px !important; }
            .split-grid { grid-template-columns: 1.25fr 1fr 1fr !important; gap: 6px !important; }
            th, td { padding: 2px 3.5px !important; font-size: 6.8px !important; }
            th { font-size: 6.7px !important; }
            .master-table td.scr-cell { min-width: 0 !important; max-width: 240px !important; }
            .master-table .meta-sub { font-size: 6.4px !important; }
            tr { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @php
        $thisMonthStart = today()->startOfMonth()->toDateString();
        $thisMonthEnd = today()->endOfMonth()->toDateString();
        $lastMonthStart = today()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd = today()->subMonthNoOverflow()->endOfMonth()->toDateString();
        $threeMoStart = today()->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $thisYearStart = today()->startOfYear()->toDateString();
        $todayStr = today()->toDateString();
        $totalAllBookings = isset($allAppointments) ? $allAppointments->count() : $completedReports->count();
        $cancelledCount = isset($allAppointments) ? $allAppointments->where('appointment_status', 'cancelled')->count() : 0;
        $uniquePts = $completedReports->pluck('patient_id')->filter()->unique()->count();
    @endphp

    <div class="toolbar">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <a class="ghost" href="{{ route('admin.reports.index', request()->query()) }}">&larr; Back to Reports</a>
            <a class="ghost" href="{{ route('admin.reports.print-overall') }}">All Time</a>
            <a class="ghost" href="{{ route('admin.reports.print-overall', ['date_from' => $thisMonthStart, 'date_to' => $thisMonthEnd]) }}">This Month</a>
            <a class="ghost" href="{{ route('admin.reports.print-overall', ['date_from' => $lastMonthStart, 'date_to' => $lastMonthEnd]) }}">Last Month</a>
            <a class="ghost" href="{{ route('admin.reports.print-overall', ['date_from' => $threeMoStart, 'date_to' => $todayStr]) }}">Last 3 Mo</a>
            <a class="ghost" href="{{ route('admin.reports.print-overall', ['date_from' => $thisYearStart, 'date_to' => $todayStr]) }}">This Year</a>
        </div>
        <form method="GET" action="{{ route('admin.reports.print-overall') }}">
            <label>From <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"></label>
            <label>To <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"></label>
            <select name="service_type" aria-label="Visit type">
                <option value="">All Types</option>
                <option value="outpatient" @selected(($serviceType ?? '') === 'outpatient')>Outpatient (A)</option>
                <option value="medical_checkup" @selected(($serviceType ?? '') === 'medical_checkup')>Medical Checkup (B)</option>
            </select>
            <select name="role" aria-label="Role">
                <option value="all" @selected(($roleFilter ?? 'all') === 'all')>All Roles</option>
                <option value="doctor" @selected(($roleFilter ?? '') === 'doctor')>Doctors</option>
                <option value="staff" @selected(($roleFilter ?? '') === 'staff')>Staff</option>
                <option value="admin" @selected(($roleFilter ?? '') === 'admin')>Admins</option>
            </select>
            <input name="user_name" value="{{ $userName ?? '' }}" placeholder="Filter name..." style="width:110px;">
            <button type="submit" class="ghost">Apply Range</button>
            <button type="button" onclick="window.print()" title="Print Report" aria-label="Print Report" style="width:30px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:999px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg></button>
        </form>
    </div>

    <main class="sheet">
        <header class="head">
            <div class="head-left">
                <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic" width="96" height="32" style="width:96px;height:32px;display:block;">
                <div>
                    <h1>Blossom Clinic · Comprehensive Administrative Report (Single-Page Print Edition)</h1>
                    <div class="muted">
                        Date Range: <strong>{{ $dateFrom ?: 'Beginning' }} &rarr; {{ $dateTo ?: 'Today' }}</strong>
                        · Role: <strong>{{ strtoupper($roleFilter ?? 'ALL') }}</strong>
                        · Visit Type: <strong>{{ $serviceType ? strtoupper(str_replace('_', ' ', $serviceType)) : 'ALL' }}</strong>
                        @if (!empty($userName)) · Name: <strong>{{ $userName }}</strong>@endif
                    </div>
                </div>
            </div>
            <div style="text-align:right;">
                <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}<br>
                <span class="muted">Report Ref: BC-ADM-{{ now()->format('Ymd-Hi') }}</span>
            </div>
        </header>

        <section class="kpi-strip">
            <div class="kpi-box"><span>Unique Patients</span><strong>{{ $uniquePts }}</strong></div>
            <div class="kpi-box"><span>Total Bookings</span><strong>{{ $totalAllBookings }} ({{ $cancelledCount }} cancel)</strong></div>
            <div class="kpi-box"><span>Outpatient / Checkup</span><strong>{{ $outpatientCount }} A / {{ $medicalCheckupCount }} B</strong></div>
            <div class="kpi-box"><span>Paid Revenue</span><strong>RM {{ number_format($paidTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Total Expenses</span><strong>RM {{ number_format($expensesTotal, 2) }}</strong></div>
            <div class="kpi-box {{ $netProfitTotal < 0 ? 'is-loss' : 'is-profit' }}"><span>Net Profit / Loss</span><strong>RM {{ number_format($netProfitTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Profit Margin</span><strong>{{ $profitMarginPct !== null ? number_format($profitMarginPct, 1) . '%' : '—' }}</strong></div>
            <div class="kpi-box"><span>Pending Collection</span><strong>RM {{ number_format($pendingTotal ?? 0, 2) }}</strong></div>
        </section>

        <section class="split-grid">
            @if (in_array($roleFilter ?? 'all', ['all', 'doctor'], true))
                <div>
                    <h2>Doctors Performance Summary</h2>
                    <table>
                        <thead>
                            <tr><th>#ID</th><th>Doctor (Room)</th><th class="num">Outp.</th><th class="num">Checkup</th><th class="num">FU</th><th class="num">Revenue (RM)</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($doctorReports as $doc)
                                <tr>
                                    <td class="nowrap">#{{ $doc['id'] ?? '—' }}</td>
                                    <td><strong>{{ $doc['name'] }}</strong> ({{ $doc['room'] }})</td>
                                    <td class="num">{{ $doc['outpatient_count'] }}</td>
                                    <td class="num">{{ $doc['checkup_count'] }}</td>
                                    <td class="num">{{ $doc['follow_ups_count'] }}</td>
                                    <td class="num">{{ number_format($doc['revenue'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No doctor records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if (in_array($roleFilter ?? 'all', ['all', 'staff'], true))
                <div>
                    <h2>Staff Screening Summary</h2>
                    <table>
                        <thead>
                            <tr><th>#ID</th><th>Staff</th><th class="num">Saved</th><th class="num">Temp</th><th class="num">Checkup</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($staffReports as $staff)
                                <tr>
                                    <td class="nowrap">#{{ $staff['id'] ?? '—' }}</td>
                                    <td><strong>{{ $staff['name'] }}</strong></td>
                                    <td class="num">{{ $staff['screenings_recorded'] }}</td>
                                    <td class="num">{{ $staff['temperatures_recorded'] }}</td>
                                    <td class="num">{{ $staff['checkups_screened'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No staff records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if (in_array($roleFilter ?? 'all', ['all', 'admin'], true))
                <div>
                    <h2>Admin Operations Summary</h2>
                    <table>
                        <thead>
                            <tr><th>#ID</th><th>Admin</th><th class="num">Outp.</th><th class="num">Checkup</th><th class="num">Net Profit (RM)</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($adminReports as $adm)
                                <tr>
                                    <td class="nowrap">#{{ $adm['id'] ?? '—' }}</td>
                                    <td><strong>{{ $adm['name'] }}</strong></td>
                                    <td class="num">{{ $adm['outpatient_total'] }}</td>
                                    <td class="num">{{ $adm['checkup_total'] }}</td>
                                    <td class="num">{{ number_format($adm['net_profit'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No admin records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if (!empty($expensesList) && $expensesList->isNotEmpty())
            <section>
                <h2>Recorded Expense Ledger in Selected Period ({{ $expensesList->count() }} entries)</h2>
                <table>
                    <thead>
                        <tr><th>#Exp ID</th><th>Date</th><th>Category</th><th>Expense Title &amp; Notes</th><th>Recorded By</th><th class="num">Amount (RM)</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($expensesList as $exp)
                            <tr>
                                <td class="nowrap">#{{ $exp->id }}</td>
                                <td class="nowrap">{{ $exp->expense_date->format('d/m/Y') }}</td>
                                <td class="nowrap">{{ $exp->category }}</td>
                                <td><strong>{{ $exp->title }}</strong>@if($exp->notes) — <span class="muted">{{ $exp->notes }}</span>@endif</td>
                                <td class="nowrap">{{ $exp->recordedBy?->name ?? 'Clinic admin' }}</td>
                                <td class="num">{{ number_format((float) $exp->amount, 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="summary-total-row">
                            <td colspan="5" class="num">TOTAL PERIOD EXPENSES</td>
                            <td class="num">RM {{ number_format($expensesTotal, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        @endif

        <section>
            <h2>Full Patient Consultation, Clinical Screening &amp; Invoice Master Table ({{ $completedReports->count() }} records)</h2>
            <div class="table-scroll">
            <table class="master-table">
                <thead>
                    <tr>
                        <th class="nowrap">IDs</th>
                        <th class="nowrap">Date &amp; Slot</th>
                        <th class="nowrap">Queue / Type</th>
                        <th>Patient &amp; IC</th>
                        <th>Clinicians</th>
                        <th class="nowrap">Vitals (H/W/BMI/T)</th>
                        <th>Clinical Screening (BP · SpO2 · Blood · Kidney · Eye)</th>
                        <th>Diagnosis, Medication &amp; Follow-Up</th>
                        <th class="num">Payment &amp; Fee (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($completedReports as $appt)
                        @php($scr = $appt->screening)
                        @php($rec = $appt->medicalRecord)
                        @php($payStatus = strtolower($appt->payment?->payment_status ?? 'pending'))
                        <tr>
                            <td class="nowrap"><strong>#{{ $appt->id }}</strong><span class="meta-sub">Pt #{{ $appt->patient_id }}</span></td>
                            <td class="nowrap"><strong>{{ $appt->appointment_date->format('d/m/Y') }}</strong><span class="meta-sub">{{ $appt->slotWindowLabel() }}</span></td>
                            <td class="nowrap"><strong>{{ $appt->queue?->queue_number ?? '—' }}</strong><span class="meta-sub">{{ $appt->isMedicalCheckup() ? 'Checkup B' : 'Outp. A' }}</span></td>
                            <td><strong>{{ $appt->patient->patient_name }}</strong><span class="meta-sub">{{ $appt->patient->ic_number }}</span></td>
                            <td class="nowrap">{{ $appt->doctor?->doctor_name ?? '—' }}<span class="meta-sub">Staff: {{ $scr?->recorder?->name ?? '—' }}</span></td>
                            <td class="nowrap">
                                {{ $appt->height_cm ? round((float)$appt->height_cm).'cm' : '—' }} / {{ $appt->weight_kg ? round((float)$appt->weight_kg,1).'kg' : '—' }}
                                <span class="meta-sub">BMI {{ $appt->bmi ?? '—' }} · {{ $scr?->temperature_c ? $scr->temperature_c.'°C' : '—' }}</span>
                            </td>
                            <td class="scr-cell">
                                @if ($appt->isMedicalCheckup() && $scr)
                                    <span class="scr-line"><b>BP/SpO2:</b> {{ $scr->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic : '—' }}@if($scr->spo2_percent !== null) · {{ $scr->spo2_percent }}%@endif</span>
                                    <span class="scr-line"><b>Blood:</b> FBC {{ $scr->blood_fbc_result ?? '—' }} · Sugar {{ $scr->blood_sugar_result ?? '—' }} · Lipid {{ $scr->blood_lipid_result ?? '—' }}</span>
                                    <span class="scr-line"><b>Kidney:</b> {{ $scr->urine_result ?? '—' }} · <b>Eye:</b> {{ $scr->hasEyesTest() ? $scr->eyes_left.'/'.$scr->eyes_right : '—' }} ({{ $scr->colour_blindness_result ?? '—' }})</span>
                                @else
                                    <span class="scr-line">Outpatient · Temp {{ $scr?->temperature_c ? $scr->temperature_c.'°C' : '—' }}</span>
                                @endif
                            </td>
                            <td class="wrap">
                                <strong>{{ $rec?->diagnosis ?? '—' }}</strong>
                                @if($rec?->medicine)<span class="meta-sub">Rx: {{ $rec->medicine }}</span>@endif
                                @if($rec?->follow_up_date || $rec?->follow_up_at)<span class="meta-sub">FU: {{ ($rec->follow_up_date ?? $rec->follow_up_at)->format('d/m/Y') }}</span>@endif
                            </td>
                            <td class="num">
                                <strong>{{ number_format((float) ($rec?->consultation_fee ?? $appt->payment?->payment_amount ?? 0), 2) }}</strong>
                                <span class="meta-sub"><span class="pay-pill {{ $payStatus === 'paid' ? 'is-paid' : 'is-pending' }}">{{ strtoupper($payStatus) }}</span> {{ $appt->payment?->payment_method ?? '—' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">No consultation records matched the selected date range and filter.</td></tr>
                    @endforelse
                    <tr class="summary-total-row">
                        <td colspan="8" class="num">TOTAL PAID REVENUE (COLLECTED)</td>
                        <td class="num">RM {{ number_format($paidTotal, 2) }}</td>
                    </tr>
                    <tr class="summary-total-row">
                        <td colspan="8" class="num">LESS: TOTAL RECORDED EXPENSES</td>
                        <td class="num">- RM {{ number_format($expensesTotal, 2) }}</td>
                    </tr>
                    <tr class="summary-total-row">
                        <td colspan="8" class="num">NET CLINIC {{ $netProfitTotal < 0 ? 'LOSS' : 'PROFIT' }} ({{ $profitMarginPct !== null ? number_format($profitMarginPct, 1).'% margin' : 'N/A' }})</td>
                        <td class="num">RM {{ number_format($netProfitTotal, 2) }}</td>
                    </tr>
                </tbody>
            </table>
            </div>
        </section>

        <footer class="footer">
            <div class="muted">
                <strong>Blossom Clinic</strong> · Confidential Overall Administrative Statement · All {{ $completedReports->count() }} matching records included (IDs, Clinical Details, Invoices, Expense Ledger &amp; Net Profit).
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <svg viewBox="0 0 80 80" width="28" height="28" aria-hidden="true">
                    <g transform="translate(40 40)">
                        <g fill="#f48fb1" fill-opacity="0.9" stroke="#c2185b" stroke-width="1.3">
                            <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(0)" />
                            <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(72)" />
                            <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(144)" />
                            <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(216)" />
                            <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(288)" />
                        </g>
                        <circle cx="0" cy="0" r="7.5" fill="#fde047" stroke="#b45309" stroke-width="1.2" />
                    </g>
                </svg>
                <div style="border-top:1px solid #9d5c7c;padding-top:2px;min-width:140px;text-align:center;">
                    <strong style="color:#7a214b;font-family:Georgia,serif;font-style:italic;">Blossom Clinic</strong><br>
                    <span class="muted">Authorized Admin Seal</span>
                </div>
            </div>
        </footer>
    </main>
</body>
</html>
