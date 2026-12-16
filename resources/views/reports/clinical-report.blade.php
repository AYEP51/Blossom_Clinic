@php
    $role = $viewerRole ?? 'patient';
    $isStaffClinicalViewer = in_array($role, ['doctor', 'admin'], true);
    $record = $appointment->medicalRecord;
    $screening = $appointment->screening;
    $payment = $appointment->payment;
    $fee = (float) ($record?->consultation_fee ?? $payment?->payment_amount ?? ($appointment->isMedicalCheckup() ? 150.00 : 80.00));
    $followUp = $record?->follow_up_date
        ? $record->follow_up_date->format('d M Y')
        : ($record?->follow_up_at ? $record->follow_up_at->format('d M Y · h:i A') : 'None scheduled');
@endphp

<section class="report-sheet print-report" style="border:1px solid #ead4df;border-radius:16px;padding:22px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:2px solid #f4d7e5;padding-bottom:14px;margin-bottom:14px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;">
            <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic" style="width:46px;height:46px;">
            <div>
                <h2 style="margin:0;color:#7a214b;">Blossom Clinic · Clinical Report &amp; Invoice</h2>
                <p class="muted" style="margin:2px 0 0;font-size:.82rem;">Blossom Clinic Healthcare Centre · No. 18, Jalan Harmoni · Official Patient Statement</p>
            </div>
        </div>
        <div style="text-align:right;font-size:.85rem;">
            <div><strong>Invoice / Ref:</strong> INV-BC-{{ str_pad((string) $appointment->id, 5, '0', STR_PAD_LEFT) }}</div>
            <div><strong>Visit Type:</strong> <span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></div>
            <div class="muted">{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</div>
        </div>
    </div>

    <div class="table-wrap" style="margin-bottom:14px;">
        <table class="data-table compact-table" style="width:100%;border-collapse:collapse;">
            <thead>
                <tr>
                    <th colspan="4">Patient, Clinician &amp; Visit Information</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Patient Name</strong></td>
                    <td>{{ $appointment->patient->patient_name }}</td>
                    <td><strong>Patient ID</strong></td>
                    <td>BC-{{ $appointment->patient->id }} ({{ $appointment->patient->ic_number }})</td>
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

    <div class="table-wrap" style="margin-bottom:14px;">
        <table class="data-table compact-table" style="width:100%;border-collapse:collapse;">
            <thead>
                <tr>
                    <th>Height</th>
                    <th>Weight</th>
                    <th>BMI</th>
                    <th>Temperature</th>
                    @if ($role === 'admin')
                        <th>Recorded By (Staff)</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $appointment->displayHeight() }}</td>
                    <td>{{ $appointment->weight_kg ? number_format((float) $appointment->weight_kg, 1).' kg' : 'Not recorded' }}</td>
                    <td>{{ $appointment->displayBmi() }}</td>
                    <td>{{ $screening?->temperature_c !== null ? number_format((float) $screening->temperature_c, 1).' °C' : 'Not recorded' }}</td>
                    @if ($role === 'admin')
                        <td>{{ $screening?->recorder?->name ?? 'Clinic Staff' }}</td>
                    @endif
                </tr>
            </tbody>
        </table>
    </div>

    @if ($appointment->isMedicalCheckup() || $screening)
        <div class="table-wrap" style="margin-bottom:14px;">
            <table class="data-table compact-table" style="width:100%;border-collapse:collapse;">
                <thead>
                    <tr>
                        <th>Screening Stage</th>
                        <th>Status</th>
                        <th>{{ $isStaffClinicalViewer ? 'Clinical Findings / Result' : 'Patient Privacy Summary' }}</th>
                        @if ($isStaffClinicalViewer)
                            <th>Notes / Recorded At</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Temperature</td>
                        <td><span class="status-pill {{ $screening?->hasTemperature() ? 'success' : 'warning' }}">{{ $screening?->hasTemperature() ? '✓ Completed' : 'Pending' }}</span></td>
                        <td>{{ $screening?->temperature_c !== null ? number_format((float) $screening->temperature_c, 1).' °C' : '—' }}</td>
                        @if ($isStaffClinicalViewer)
                            <td>{{ $screening?->temperature_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                        @endif
                    </tr>
                    @if ($appointment->isMedicalCheckup())
                        <tr>
                            <td>Blood Pressure</td>
                            <td><span class="status-pill {{ $screening?->hasBloodPressure() ? 'success' : 'warning' }}">{{ $screening?->hasBloodPressure() ? '✓ Completed' : 'Pending' }}</span></td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->hasBloodPressure() ? $screening->bp_systolic.'/'.$screening->bp_diastolic.' mmHg'.($screening->pulse_bpm ? ' (Pulse '.$screening->pulse_bpm.' bpm)' : '') : 'Pending' }}</td>
                                <td>{{ $screening?->bp_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            @else
                                <td>{{ $screening?->hasBloodPressure() ? '✓ Completed (Confidential — Doctor & Admin review)' : 'Pending' }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Urine Test</td>
                            <td><span class="status-pill {{ $screening?->hasUrineTest() ? 'success' : 'warning' }}">{{ $screening?->hasUrineTest() ? '✓ Completed' : 'Pending' }}</span></td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->urine_result ?? 'Pending' }}</td>
                                <td>{{ $screening?->urine_notes ?? ($screening?->urine_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $screening?->hasUrineTest() ? '✓ Completed (Confidential — Doctor & Admin review)' : 'Pending' }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Eyes Test</td>
                            <td><span class="status-pill {{ $screening?->hasEyesTest() ? 'success' : 'warning' }}">{{ $screening?->hasEyesTest() ? '✓ Completed' : 'Pending' }}</span></td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->hasEyesTest() ? 'Left: '.$screening->eyes_left.' · Right: '.$screening->eyes_right : 'Pending' }}</td>
                                <td>{{ $screening?->eyes_notes ?? ($screening?->eyes_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $screening?->hasEyesTest() ? '✓ Completed (Confidential — Doctor & Admin review)' : 'Pending' }}</td>
                            @endif
                        </tr>
                        <tr>
                            <td>Colour Blindness</td>
                            <td><span class="status-pill {{ $screening?->hasColourBlindnessTest() ? 'success' : 'warning' }}">{{ $screening?->hasColourBlindnessTest() ? '✓ Completed' : 'Pending' }}</span></td>
                            @if ($isStaffClinicalViewer)
                                <td>{{ $screening?->colour_blindness_result ?? 'Pending' }}</td>
                                <td>{{ $screening?->colour_blindness_notes ?? ($screening?->colour_blindness_recorded_at?->format('d M Y h:i A') ?? '—') }}</td>
                            @else
                                <td>{{ $screening?->hasColourBlindnessTest() ? '✓ Completed (Confidential — Doctor & Admin review)' : 'Pending' }}</td>
                            @endif
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    <div class="table-wrap" style="margin-bottom:14px;">
        <table class="data-table compact-table" style="width:100%;border-collapse:collapse;">
            <thead>
                <tr>
                    <th style="width:24%;">Clinical &amp; Medicine Section</th>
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
                    <td><strong>Medicine &amp; Dosage</strong></td>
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

    <div class="table-wrap" style="margin-bottom:18px;">
        <table class="data-table compact-table" style="width:100%;border-collapse:collapse;">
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
                    <td>{{ $appointment->serviceTypeLabel() }} Consultation, Screening &amp; Medicine</td>
                    <td>{{ $payment?->payment_method ?? 'FPX Online Banking' }}@if($payment?->payment_channel) ({{ $payment->payment_channel }})@endif</td>
                    <td><span class="status-pill {{ $payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ strtoupper($payment?->payment_status ?? 'PENDING') }}</span></td>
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

    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:20px;border-top:1px dashed #dfbfd0;padding-top:14px;flex-wrap:wrap;">
        <div style="font-size:.82rem;color:#6c5361;">
            <strong>Verified Medical &amp; Billing Statement</strong><br>
            <span>Generated by Blossom Clinic Portal · Record Date: {{ $record?->record_date?->format('d M Y') ?? today()->format('d M Y') }}</span>
        </div>
        <div style="display:flex;align-items:center;gap:12px;">
            <svg viewBox="0 0 80 80" width="54" height="54" aria-hidden="true">
                <g transform="translate(40 40)">
                    <g fill="#f48fb1" fill-opacity="0.88" stroke="#c2185b" stroke-width="1.2">
                        <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(0)" />
                        <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(72)" />
                        <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(144)" />
                        <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(216)" />
                        <ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(288)" />
                    </g>
                    <circle cx="0" cy="0" r="7.5" fill="#fde047" stroke="#b45309" stroke-width="1.2" />
                </g>
            </svg>
            <div style="border-top:1px solid #9d5c7c;padding-top:4px;min-width:190px;text-align:center;">
                <strong style="display:block;color:#7a214b;font-family:Georgia,serif;font-style:italic;">Blossom Clinic</strong>
                <span class="muted" style="font-size:.75rem;">{{ $appointment->doctor?->doctor_name ?? 'Authorized Clinic Signature' }}</span>
            </div>
        </div>
    </div>
</section>
