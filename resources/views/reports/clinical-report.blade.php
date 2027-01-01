@php
    $role = $viewerRole ?? 'patient';
    $isStaffClinicalViewer = in_array($role, ['doctor', 'admin', 'staff'], true);
    $record = $appointment->medicalRecord;
    $screening = $appointment->screening;
    $badges = $screening ? $screening->clinicalStatusBadges() : [];
    $payment = $appointment->payment;
    $fee = (float) ($record?->consultation_fee ?? $payment?->payment_amount ?? ($appointment->isMedicalCheckup() ? 150.00 : 80.00));
    $followUp = $record?->follow_up_date
        ? $record->follow_up_date->format('d M Y')
        : ($record?->follow_up_at ? $record->follow_up_at->format('d M Y · h:i A') : 'None scheduled');
    $logoSrc = ($isPdf ?? false) && !empty($logoDataUri) ? $logoDataUri : asset('images/blossom-logo-pdf.png');
    $sealSrc = ($isPdf ?? false) && !empty($sealDataUri) ? $sealDataUri : asset('images/blossom-logo-pdf.png');
    $pdfCleanLabel = fn (string $label) => ($isPdf ?? false) ? trim(str_replace('✓', '', $label)) : $label;
@endphp

<section class="report-sheet print-report {{ !empty($isMultiSheet) ? 'is-multi-sheet' : '' }}">
    <div class="report-header report-header-wrap">
        <table class="layout-table">
            <tr>
                <td style="width:62%;vertical-align:middle;">
                    <table class="layout-table">
                        <tr>
                            <td class="report-logo-cell" style="width:58px;vertical-align:middle;padding-right:10px !important;">
                                <img src="{{ $logoSrc }}" alt="Blossom Clinic" width="48" height="48" class="report-logo-img" style="width:48px;height:48px;object-fit:contain;display:block;">
                            </td>
                            <td style="vertical-align:middle;">
                                <h2 class="report-title">Blossom Clinic · Clinical Report &amp; Invoice</h2>
                                <p class="report-subtitle">Blossom Clinic Healthcare Centre · No. 18, Jalan Harmoni · Official Patient Statement</p>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="width:38%;vertical-align:middle;" class="report-meta">
                    <div><strong>Invoice / Ref:</strong> INV-BC-{{ str_pad((string) $appointment->id, 5, '0', STR_PAD_LEFT) }}</div>
                    <div style="margin:1px 0;"><strong>Visit Type:</strong> <span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}" data-lock-tone="{{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></div>
                    <div class="muted">{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="report-table-box">
        <table class="data-table compact-table" data-no-table-search>
            <thead>
                <tr>
                    <th colspan="4">Patient, Clinician &amp; Visit Information</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="width:20%;"><strong>Patient Name</strong></td>
                    <td style="width:30%;">{{ $appointment->patient->patient_name }}</td>
                    <td style="width:20%;"><strong>Patient ID</strong></td>
                    <td style="width:30%;">BC-{{ $appointment->patient->id }} ({{ $appointment->patient->ic_number }})</td>
                </tr>
                <tr>
                    <td><strong>Phone / Email</strong></td>
                    <td>{{ $appointment->patient->phone_number }} · {{ $appointment->patient->email }}</td>
                    <td><strong>Queue Number</strong></td>
                    <td>{{ $appointment->queue?->queue_number ?? '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Attending Doctor</strong></td>
                    <td>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }}</td>
                    <td><strong>Department / Room</strong></td>
                    <td>{{ $appointment->doctor?->specialization ?? 'General Practice' }} ({{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Clinic Room' }})</td>
                </tr>
                <tr>
                    <td><strong>Symptoms / Reason</strong></td>
                    <td>{{ implode(', ', $appointment->symptom_details ?? []) ?: '—' }}{{ $appointment->reason ? ' — '.$appointment->reason : '' }}</td>
                    <td><strong>Follow-Up Date</strong></td>
                    <td><strong>{{ $followUp }}</strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="report-table-box">
        <table class="data-table compact-table" data-no-table-search>
            <thead>
                <tr>
                    <th>Measurement · Height</th>
                    <th>Measurement · Weight</th>
                    <th>Measurement · BMI</th>
                    @if ($role === 'admin')
                        <th>Recorded By (Staff)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $appointment->displayHeight() }}</td>
                    <td>{{ $appointment->weight_kg ? number_format((float) $appointment->weight_kg, 1).' kg' : 'Awaiting' }}</td>
                    <td>
                        @php
                            $reportBmiCat = \App\Support\BmiCategory::classify($appointment->bmi);
                            $reportBmiStyle = match ($reportBmiCat['code'] ?? '') {
                                'underweight' => 'background:#e0f2fe;border:1px solid #0284c7;color:#0369a1;',
                                'normal' => 'background:#dcfce7;border:1px solid #16a34a;color:#15803d;',
                                'overweight' => 'background:#fef9c3;border:1px solid #ca8a04;color:#854d0e;',
                                'obese_1' => 'background:#ffedd5;border:1px solid #ea580c;color:#9a3412;',
                                'obese_2' => 'background:#fee2e2;border:1px solid #dc2626;color:#991b1b;',
                                default => '',
                            };
                        @endphp
                        @if ($reportBmiCat)
                            <strong>{{ number_format((float) $appointment->bmi, 2) }}</strong>
                            <span class="bmi-pill {{ $reportBmiCat['class'] }}" style="display:inline-block;padding:1px 6px;border-radius:999px;font-size:9px;font-weight:700;margin-left:4px;{{ $reportBmiStyle }}">{{ $reportBmiCat['label'] }}</span>
                        @else
                            {{ $appointment->displayBmi() }}
                        @endif
                    </td>
                    @if ($role === 'admin')
                        <td>{{ $screening?->recorder?->name ?? 'Clinic Staff' }}</td>
                    @endif
                </tr>
            </tbody>
        </table>
    </div>

    @if ($appointment->isMedicalCheckup() || $screening)
        <div class="report-table-box">
            <table class="data-table compact-table" data-no-table-search>
                <thead>
                    <tr>
                        <th style="width:27%;">Vital Signs Panel</th>
                        <th style="width:23%;">{{ $isStaffClinicalViewer ? 'Clinical Status & Calculation' : 'Status' }}</th>
                        <th>{{ $isStaffClinicalViewer ? 'Clinical Findings / Result' : 'Patient Privacy Summary' }}</th>
                        @if ($isStaffClinicalViewer)
                            <th style="width:18%;">Notes / Recorded At</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @php
                        $pTemp = $screening ? $screening->patientPanelBadge('temperature') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                        $pVs = $screening ? $screening->patientPanelBadge('vital_signs') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                        $pBlood = $screening ? $screening->patientPanelBadge('blood_test') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                        $pUrine = $screening ? $screening->patientPanelBadge('urine_test') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                        $pEyes = $screening ? $screening->patientPanelBadge('eyes_test') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                        $pColour = $screening ? $screening->patientPanelBadge('colour_blindness') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                    @endphp
                    <tr>
                        <td>Temperature</td>
                        <td>
                            @if ($isStaffClinicalViewer && isset($badges['temperature']))
                                <span class="status-pill {{ $badges['temperature']['tone'] }}">{{ $pdfCleanLabel($badges['temperature']['label']) }}</span>
                                @if ($pTemp['status'] !== 'pending')
                                    <br><span class="status-pill {{ $pTemp['tone'] }}" data-lock-tone="{{ $pTemp['tone'] }}" style="margin-top:2px;">{{ $pdfCleanLabel($pTemp['label']) }}</span>
                                @endif
                            @else
                                <span class="status-pill {{ $pTemp['tone'] }}" data-lock-tone="{{ $pTemp['tone'] }}">{{ $pdfCleanLabel($pTemp['label']) }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($screening?->temperature_c !== null)
                                {{ number_format((float) $screening->temperature_c, 1) }} °C{{ ! $isStaffClinicalViewer ? ($pTemp['status'] === 'abnormal' ? ' · Abnormal' : ' · Normal') : '' }}
                            @else
                                Awaiting
                            @endif
                        </td>
                        @if ($isStaffClinicalViewer)
                            <td>{{ $screening?->temperature_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                        @endif
                    </tr>
                    @if ($appointment->isMedicalCheckup())
                        <tr>
                            <td>Vital Signs (BP · SpO2 · Heart Rate · Pulse · Pain Score)</td>
                            <td>
                                @if ($isStaffClinicalViewer && isset($badges['vital_signs']))
                                    <span class="status-pill {{ $badges['vital_signs']['tone'] }}">{{ $pdfCleanLabel($badges['vital_signs']['label']) }}</span>
                                    @if ($pVs['status'] !== 'pending')
                                        <br><span class="status-pill {{ $pVs['tone'] }}" data-lock-tone="{{ $pVs['tone'] }}" style="margin-top:2px;">{{ $pdfCleanLabel($pVs['label']) }}</span>
                                    @endif
                                @else
                                    <span class="status-pill {{ $pVs['tone'] }}" data-lock-tone="{{ $pVs['tone'] }}">{{ $pdfCleanLabel($pVs['label']) }}</span>
                                @endif
                            </td>
                            @if ($isStaffClinicalViewer)
                                <td>
                                    @if ($screening?->hasBloodPressure())
                                        BP: {{ $screening->bp_systolic }}/{{ $screening->bp_diastolic }} mmHg
                                        @if ($screening->spo2_percent !== null) · SpO2: {{ $screening->spo2_percent }}% @endif
                                        @if ($screening->heart_rate_bpm !== null) · HR: {{ $screening->heart_rate_bpm }} bpm @endif
                                        @if ($screening->pulse_bpm !== null) · Pulse: {{ $screening->pulse_bpm }} bpm @endif
                                        @if ($screening->pain_score !== null) · Pain: {{ $screening->pain_score }}/10 @endif
                                    @else
                                        Pending
                                    @endif
                                </td>
                                <td>{{ $screening?->bp_notes ?? ($screening?->bp_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $pVs['status'] === 'pending' ? 'Pending' : ($pVs['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor (Confidential)' : 'Normal · Confidential clinical details with Doctor') }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Blood Test (FBC · Blood Sugar Profile · Lipid Profile)</td>
                            <td>
                                @if ($isStaffClinicalViewer && isset($badges['blood_test']))
                                    <span class="status-pill {{ $badges['blood_test']['tone'] }}">{{ $pdfCleanLabel($badges['blood_test']['label']) }}</span>
                                    @if ($pBlood['status'] !== 'pending')
                                        <br><span class="status-pill {{ $pBlood['tone'] }}" data-lock-tone="{{ $pBlood['tone'] }}" style="margin-top:2px;">{{ $pdfCleanLabel($pBlood['label']) }}</span>
                                    @endif
                                @else
                                    <span class="status-pill {{ $pBlood['tone'] }}" data-lock-tone="{{ $pBlood['tone'] }}">{{ $pdfCleanLabel($pBlood['label']) }}</span>
                                @endif
                            </td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->hasBloodTest() ? 'FBC: '.($screening->blood_fbc_result ?? '—').' · Blood Sugar: '.($screening->blood_sugar_result ?? '—').' · Lipid: '.($screening->blood_lipid_result ?? '—') : 'Pending' }}</td>
                                <td>{{ $screening?->blood_test_notes ?? ($screening?->blood_test_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $pBlood['status'] === 'pending' ? 'Pending' : ($pBlood['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor (Confidential)' : 'Normal · Confidential clinical details with Doctor') }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Urine Test (Kidney Function)</td>
                            <td>
                                @if ($isStaffClinicalViewer && isset($badges['urine_test']))
                                    <span class="status-pill {{ $badges['urine_test']['tone'] }}">{{ $pdfCleanLabel($badges['urine_test']['label']) }}</span>
                                    @if ($pUrine['status'] !== 'pending')
                                        <br><span class="status-pill {{ $pUrine['tone'] }}" data-lock-tone="{{ $pUrine['tone'] }}" style="margin-top:2px;">{{ $pdfCleanLabel($pUrine['label']) }}</span>
                                    @endif
                                @else
                                    <span class="status-pill {{ $pUrine['tone'] }}" data-lock-tone="{{ $pUrine['tone'] }}">{{ $pdfCleanLabel($pUrine['label']) }}</span>
                                @endif
                            </td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->urine_result ?? 'Pending' }}</td>
                                <td>{{ $screening?->urine_notes ?? ($screening?->urine_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $pUrine['status'] === 'pending' ? 'Pending' : ($pUrine['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor (Confidential)' : 'Normal · Confidential clinical details with Doctor') }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Eye Test (Visual Acuity)</td>
                            <td>
                                @if ($isStaffClinicalViewer && isset($badges['eyes_test']))
                                    <span class="status-pill {{ $badges['eyes_test']['tone'] }}">{{ $pdfCleanLabel($badges['eyes_test']['label']) }}</span>
                                    @if ($pEyes['status'] !== 'pending')
                                        <br><span class="status-pill {{ $pEyes['tone'] }}" data-lock-tone="{{ $pEyes['tone'] }}" style="margin-top:2px;">{{ $pdfCleanLabel($pEyes['label']) }}</span>
                                    @endif
                                @else
                                    <span class="status-pill {{ $pEyes['tone'] }}" data-lock-tone="{{ $pEyes['tone'] }}">{{ $pdfCleanLabel($pEyes['label']) }}</span>
                                @endif
                            </td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->hasEyesTest() ? 'Left: '.$screening->eyes_left.' · Right: '.$screening->eyes_right : 'Pending' }}</td>
                                <td>{{ $screening?->eyes_notes ?? ($screening?->eyes_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $pEyes['status'] === 'pending' ? 'Pending' : ($pEyes['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor (Confidential)' : 'Normal · Confidential clinical details with Doctor') }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Eye Test (Colour Blindness)</td>
                            <td>
                                @if ($isStaffClinicalViewer && isset($badges['colour_blindness']))
                                    <span class="status-pill {{ $badges['colour_blindness']['tone'] }}">{{ $pdfCleanLabel($badges['colour_blindness']['label']) }}</span>
                                    @if ($pColour['status'] !== 'pending')
                                        <br><span class="status-pill {{ $pColour['tone'] }}" data-lock-tone="{{ $pColour['tone'] }}" style="margin-top:2px;">{{ $pdfCleanLabel($pColour['label']) }}</span>
                                    @endif
                                @else
                                    <span class="status-pill {{ $pColour['tone'] }}" data-lock-tone="{{ $pColour['tone'] }}">{{ $pdfCleanLabel($pColour['label']) }}</span>
                                @endif
                            </td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->colour_blindness_result ?? 'Pending' }}</td>
                                <td>{{ $screening?->colour_blindness_notes ?? ($screening?->colour_blindness_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $pColour['status'] === 'pending' ? 'Pending' : ($pColour['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor (Confidential)' : 'Normal · Confidential clinical details with Doctor') }}</td>
                            @endif
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    <div class="report-table-box">
        <table class="data-table compact-table" data-no-table-search>
            <thead>
                <tr>
                    <th style="width:27%;">Clinical &amp; Medication Section</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Assessment &amp; Diagnosis</strong></td>
                    <td>{{ $record?->diagnosis ?? '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Treatment Plan</strong></td>
                    <td>{{ $record?->treatment ?? '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Medication &amp; Dosage</strong></td>
                    <td>{{ $record?->medicine ?? 'No medication prescribed' }}</td>
                </tr>
                <tr>
                    <td><strong>Prescription Instructions</strong></td>
                    <td>{{ $record?->prescription_record ?? '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Doctor Remarks</strong></td>
                    <td>{{ $record?->notes ?? '—' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="report-table-box">
        <table class="data-table compact-table" data-no-table-search>
            <thead>
                <tr>
                    <th>Billing Description</th>
                    <th>Method / Channel</th>
                    <th>Payment Status</th>
                    @if ($role === 'admin')
                        <th>Gateway Ref / Audit</th>
                    @endif
                    <th style="text-align:right;">Amount (RM)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $appointment->serviceTypeLabel() }} Consultation, Screening &amp; Medication</td>
                    <td>{{ $payment?->payment_method ?? 'FPX Online Banking' }}@if($payment?->payment_channel) ({{ $payment->payment_channel }})@endif</td>
                    <td><span class="status-pill {{ $payment?->payment_status === 'paid' ? 'success' : 'warning' }}" data-lock-tone="{{ $payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ strtoupper($payment?->payment_status ?? 'PENDING') }}</span></td>
                    @if ($role === 'admin')
                        <td>{{ $payment?->gateway_transaction_id ?? $payment?->billplz_bill_id ?? 'SIM-'.$appointment->id }} · {{ $payment?->payment_date?->format('d M Y H:i') ?? 'Unpaid' }}</td>
                    @endif
                    <td style="text-align:right;"><strong>RM {{ number_format($fee, 2) }}</strong></td>
                </tr>
                <tr>
                    <td colspan="{{ $role === 'admin' ? 4 : 3 }}" style="text-align:right;"><strong>TOTAL {{ $payment?->payment_status === 'paid' ? 'PAID' : 'DUE' }}</strong></td>
                    <td style="text-align:right;"><strong>RM {{ number_format($fee, 2) }}</strong></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="report-sign-block report-sign-wrap">
        <table class="layout-table">
            <tr>
                <td class="report-sign-meta" style="width:62%;vertical-align:bottom;">
                    <strong>Verified Medical &amp; Billing Statement</strong><br>
                    <span>Generated by Blossom Clinic Portal · Record Date: {{ $record?->record_date?->format('d M Y') ?? today()->format('d M Y') }}</span>
                </td>
                <td style="width:38%;vertical-align:bottom;text-align:right;">
                    <table class="layout-table" style="width:auto;display:inline-table;">
                        <tr>
                            <td class="report-seal-cell" style="vertical-align:middle;padding-right:8px !important;width:48px;">
                                <img src="{{ $sealSrc }}" alt="Blossom Clinic Flower Seal" width="42" height="42" class="report-seal-img" style="width:42px;height:42px;object-fit:contain;display:block;">
                            </td>
                            <td class="report-seal-copy" style="vertical-align:middle;text-align:left;">
                                <strong style="color:#7a214b;">Blossom Clinic Flower Seal</strong><br>
                                <span>{{ $appointment->doctor?->doctor_name ?? 'Attending Physician' }}</span><br>
                                <span class="muted">Authorized Clinic Signature</span>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </div>
</section>
