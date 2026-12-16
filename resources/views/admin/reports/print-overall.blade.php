<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic · Single-Page Overall Admin Report</title>
    <style>
        @page { size: A4 landscape; margin: 7mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            color: #2f1f29;
            background: #fff;
            font-size: 9.2px;
            line-height: 1.28;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 14px;
            background: #fff2f7;
            border-bottom: 1px solid #ecc6d7;
            margin-bottom: 8px;
        }
        .toolbar a, .toolbar button {
            border: 1px solid #c986a5;
            background: #9b275b;
            color: #fff;
            text-decoration: none;
            padding: 5px 11px;
            border-radius: 7px;
            font-weight: 700;
            font-size: 11px;
            cursor: pointer;
        }
        .toolbar a { background: #fff; color: #7a214b; }
        .sheet {
            max-width: 100%;
            margin: 0 auto;
            padding: 4px 10px 6px;
        }
        .head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e6a8c3;
            padding-bottom: 5px;
            margin-bottom: 6px;
        }
        .head-left { display: flex; align-items: center; gap: 8px; }
        .head h1 { margin: 0; font-size: 14px; color: #7a214b; }
        .muted { color: #6f5563; }
        .kpi-strip {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 5px;
            margin-bottom: 6px;
        }
        .kpi-box {
            border: 1px solid #ead1dd;
            border-radius: 6px;
            padding: 4px 7px;
            background: #fff9fc;
        }
        .kpi-box span { display: block; font-size: 7.8px; text-transform: uppercase; letter-spacing: .04em; color: #7b5d6d; }
        .kpi-box strong { font-size: 11px; color: #7a214b; }
        .split-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr 1fr;
            gap: 6px;
            margin-bottom: 6px;
        }
        h2 {
            margin: 0 0 3px;
            font-size: 9.8px;
            color: #7a214b;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        th, td {
            border: 1px solid #e6d1dc;
            padding: 2.5px 4.5px;
            text-align: left;
            vertical-align: top;
            white-space: nowrap;
        }
        td.wrap { white-space: normal; }
        th {
            background: #fdf1f6;
            color: #6d2649;
            font-weight: 700;
            font-size: 8.2px;
        }
        .num { text-align: right; }
        .footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px dashed #dfbfd0;
        }
        @media print {
            .toolbar { display: none; }
            .sheet { padding: 0; }
            body { zoom: 0.96; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <a href="{{ route('admin.reports.index', request()->query()) }}">&larr; Back to Admin Reports</a>
            <span class="muted" style="margin-left:8px;font-size:11px;">Single-Page Landscape Auto-Fit Overall Report</span>
        </div>
        <button type="button" onclick="window.print()">Print Overall Report (1 Page)</button>
    </div>

    <main class="sheet">
        <header class="head">
            <div class="head-left">
                <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic" style="width:28px;height:28px;">
                <div>
                    <h1>Blossom Clinic · Comprehensive Overall Report (Single-Page Print Edition)</h1>
                    <div class="muted">
                        Filter Role: <strong>{{ strtoupper($roleFilter ?? 'ALL') }}</strong>
                        · Visit Type: <strong>{{ $serviceType ? strtoupper(str_replace('_', ' ', $serviceType)) : 'ALL' }}</strong>
                        @if (!empty($userName)) · Name: <strong>{{ $userName }}</strong>@endif
                        @if (!empty($dateFrom) || !empty($dateTo)) · Range: <strong>{{ $dateFrom ?: 'Start' }} to {{ $dateTo ?: 'Today' }}</strong>@endif
                    </div>
                </div>
            </div>
            <div style="text-align:right;">
                <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}<br>
                <span class="muted">Records shown: {{ $completedReports->count() }}</span>
            </div>
        </header>

        <section class="kpi-strip">
            <div class="kpi-box"><span>Total Paid Revenue</span><strong>RM {{ number_format($paidTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Clinic Expenses</span><strong>RM {{ number_format($expensesTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Net Clinic Profit</span><strong>RM {{ number_format($netProfitTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Outpatient Reports</span><strong>{{ $outpatientCount }}</strong></div>
            <div class="kpi-box"><span>Medical Checkups</span><strong>{{ $medicalCheckupCount }}</strong></div>
            <div class="kpi-box"><span>Active Clinicians / Staff</span><strong>{{ $doctorReports->count() }} Dr / {{ $staffReports->count() }} Staff</strong></div>
        </section>

        <section class="split-grid">
            @if (in_array($roleFilter ?? 'all', ['all', 'doctor'], true))
                <div>
                    <h2>Doctors Summary (by Name)</h2>
                    <table>
                        <thead>
                            <tr><th>Doctor</th><th class="num">Outp.</th><th class="num">Checkup</th><th class="num">Follow-Up</th><th class="num">Revenue (RM)</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($doctorReports as $doc)
                                <tr>
                                    <td><strong>{{ $doc['name'] }}</strong> ({{ $doc['room'] }})</td>
                                    <td class="num">{{ $doc['outpatient_count'] }}</td>
                                    <td class="num">{{ $doc['checkup_count'] }}</td>
                                    <td class="num">{{ $doc['follow_ups_count'] }}</td>
                                    <td class="num">{{ number_format($doc['revenue'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5">No doctor records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if (in_array($roleFilter ?? 'all', ['all', 'staff'], true))
                <div>
                    <h2>Staff Screening Summary (by Name)</h2>
                    <table>
                        <thead>
                            <tr><th>Staff</th><th class="num">Saved</th><th class="num">Temp</th><th class="num">Checkup</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($staffReports as $staff)
                                <tr>
                                    <td><strong>{{ $staff['name'] }}</strong></td>
                                    <td class="num">{{ $staff['screenings_recorded'] }}</td>
                                    <td class="num">{{ $staff['temperatures_recorded'] }}</td>
                                    <td class="num">{{ $staff['checkups_screened'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">No staff records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif

            @if (in_array($roleFilter ?? 'all', ['all', 'admin'], true))
                <div>
                    <h2>Admin Operations Summary (by Name)</h2>
                    <table>
                        <thead>
                            <tr><th>Admin</th><th class="num">Outp.</th><th class="num">Checkup</th><th class="num">Profit (RM)</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($adminReports as $adm)
                                <tr>
                                    <td><strong>{{ $adm['name'] }}</strong></td>
                                    <td class="num">{{ $adm['outpatient_total'] }}</td>
                                    <td class="num">{{ $adm['checkup_total'] }}</td>
                                    <td class="num">{{ number_format($adm['net_profit'], 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">No admin records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section>
            <h2>Consultation, Clinical Screening &amp; Invoice Ledger (Admin Full View)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Staff</th>
                        <th>Vitals (H / W / BMI / T)</th>
                        <th>Screening Summary (BP / Urine / Eyes / Colour)</th>
                        <th>Diagnosis &amp; Medicine</th>
                        <th>Follow-Up</th>
                        <th class="num">Fee (RM)</th>
                        <th>Pay Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($completedReports->take(28) as $appt)
                        @php($scr = $appt->screening)
                        @php($rec = $appt->medicalRecord)
                        <tr>
                            <td>{{ $appt->appointment_date->format('d/m/y') }}</td>
                            <td>{{ $appt->isMedicalCheckup() ? 'Checkup' : 'Outpatient' }}</td>
                            <td>{{ $appt->patient->patient_name }}</td>
                            <td>{{ $appt->doctor?->doctor_name ?? '—' }}</td>
                            <td>{{ $scr?->recorder?->name ?? '—' }}</td>
                            <td>{{ $appt->height_cm ? round((float)$appt->height_cm).'cm' : '—' }} / {{ $appt->weight_kg ? round((float)$appt->weight_kg,1).'kg' : '—' }} / {{ $appt->bmi ?? '—' }} / {{ $scr?->temperature_c ? $scr->temperature_c.'°C' : '—' }}</td>
                            <td class="wrap">
                                @if ($appt->isMedicalCheckup() && $scr)
                                    BP {{ $scr->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic : '—' }} ·
                                    Urine {{ $scr->urine_result ?? '—' }} ·
                                    Eyes {{ $scr->hasEyesTest() ? $scr->eyes_left.'/'.$scr->eyes_right : '—' }} ·
                                    Colour {{ $scr->colour_blindness_result ?? '—' }}
                                @else
                                    Outpatient (Temp {{ $scr?->temperature_c ? $scr->temperature_c.'°C' : '—' }})
                                @endif
                            </td>
                            <td class="wrap">{{ \Illuminate\Support\Str::limit(($rec?->diagnosis ?? '—').' | '.($rec?->medicine ?? '—'), 56) }}</td>
                            <td>{{ $rec?->follow_up_date?->format('d/m/y') ?? $rec?->follow_up_at?->format('d/m/y') ?? '—' }}</td>
                            <td class="num">{{ number_format((float) ($rec?->consultation_fee ?? $appt->payment?->payment_amount ?? 80), 2) }}</td>
                            <td>{{ strtoupper($appt->payment?->payment_status ?? 'PENDING') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11">No consultation records matched the selected filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <footer class="footer">
            <div class="muted">Blossom Clinic Confidential Overall Administrative Statement · Compact A4 Landscape Format (1 Page). @if($completedReports->count() > 28) Displaying latest 28 of {{ $completedReports->count() }} records to fit 1 page. Use date filters for specific batches. @endif</div>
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
