@extends('layouts.app')

@section('title', 'Queue Detail - Blossom Clinic')
@section('eyebrow', 'Doctor / Patient Queue')
@section('page_title', 'Patient Queue Detail')

@section('content')
    {{-- Doctor consultation form: records diagnosis, treatment, medicine, and notes. --}}
    <div class="grid">
        @if (!($operationsOpen ?? true))
            <section class="slim-alert-ribbon is-rose">
                <span class="slim-alert-icon"><i data-lucide="moon" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><strong>Clinic Operations Closed (After 10:00 PM – 8:00 AM)</strong> · <span class="muted">All 8:00 – 10:00 PM queue patients are finished. Editing and completing consultations are disabled until 8:00 AM.</span></div>
            </section>
        @elseif ($isAfterHoursFinish ?? $isGraceWindow ?? false)
            <section class="slim-alert-ribbon is-amber">
                <span class="slim-alert-icon"><i data-lucide="clock-alert" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><strong>After-Hours Completion Mode (Past 10:00 PM)</strong> · <span class="muted">Complete remaining 8:00 – 10:00 PM consultations only until all are finished.</span></div>
            </section>
        @endif

        <section class="panel panel-slim">
            <div class="panel-title">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h2 style="margin:0;">{{ $appointment->patient->patient_name }}</h2>
                    <span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
                </div>
                <a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.index') }}"><i data-lucide="arrow-left"></i> Back</a>
            </div>
            @php($scr = $appointment->screening)
            <div class="detail-grid">
                <div class="detail-item"><span>Height</span><strong>{{ $appointment->displayHeight() }}</strong></div>
                <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ?? 'Not recorded' }} {{ $appointment->weight_kg ? 'kg' : '' }}</strong></div>
                <div class="detail-item"><span>BMI</span><strong>{{ $appointment->displayBmi() }}</strong></div>
                <div class="detail-item"><span>Temperature</span><strong>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</strong></div>
                <div class="detail-item"><span>Queue</span><strong>{{ $queue->queue_number ?? 'Pending' }}</strong></div>
                <div class="detail-item"><span>Patient ID</span><strong>#{{ $appointment->patient->id }}</strong></div>
                <div class="detail-item"><span>Status</span><strong>{{ str_replace('_', ' ', $queue->queue_status) }}</strong></div>
                <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment?->payment_status ?? 'pending' }}@if($appointment->payment) (RM {{ number_format((float) $appointment->payment->payment_amount, 2) }})@endif</strong></div>
                <div class="detail-item"><span>Appointment</span><strong>{{ $appointment->appointment_date->format('M d, Y') }} · {{ $appointment->slotWindowLabel() }}</strong></div>
                <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '-' }}</strong></div>
            </div>
        </section>

        @if ($appointment->isMedicalCheckup())
            @php($badges = $scr ? $scr->clinicalStatusBadges() : [])
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Medical Checkup Vital Signs, Blood Test (FBC / Sugar / Lipid) &amp; Screening</h2>
                    <span class="status-pill pill-compact">{{ $scr ? $scr->clinicalSummary()['completed_count'] : 0 }} / 6 panels saved</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Checkup Screening Panel</th>
                                <th>Clinical Status</th>
                                <th>Clinical Result</th>
                                <th>Details / Notes</th>
                                <th>Recorded</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Temperature</strong></td>
                                <td>
                                    @php($pBadgeTemp = $scr?->patientPanelBadge('temperature'))
                                    <span class="status-pill pill-compact {{ $badges['temperature']['tone'] ?? 'warning' }}">{{ $badges['temperature']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeTemp && $pBadgeTemp['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeTemp['tone'] }}" data-lock-tone="{{ $pBadgeTemp['tone'] }}" style="margin-top:3px;">{{ $pBadgeTemp['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</td>
                                <td>—</td>
                                <td>{{ $scr?->temperature_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Vital Signs · BP, SpO2, HR, Pulse &amp; Pain</strong></td>
                                <td>
                                    @php($pBadgeVs = $scr?->patientPanelBadge('vital_signs'))
                                    <span class="status-pill pill-compact {{ $badges['vital_signs']['tone'] ?? 'warning' }}">{{ $badges['vital_signs']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeVs && $pBadgeVs['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeVs['tone'] }}" data-lock-tone="{{ $pBadgeVs['tone'] }}" style="margin-top:3px;">{{ $pBadgeVs['label'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    BP: {{ $scr?->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic.' mmHg' : 'Pending' }}{{ $scr?->spo2_percent !== null ? ' · SpO2: '.$scr->spo2_percent.'%' : '' }}
                                </td>
                                <td>
                                    {{ implode(' · ', array_filter([
                                        $scr?->heart_rate_bpm !== null ? 'HR '.$scr->heart_rate_bpm.' bpm' : null,
                                        $scr?->pulse_bpm !== null ? 'Pulse '.$scr->pulse_bpm.' bpm' : null,
                                        $scr?->pain_score !== null ? 'Pain '.$scr->pain_score.'/10' : null,
                                        $scr?->bp_notes ?: null,
                                    ])) ?: '—' }}
                                </td>
                                <td>{{ ($scr?->bp_recorded_at ?? $scr?->temperature_recorded_at)?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Blood Test (FBC · Blood Sugar Profile · Lipid Profile)</strong></td>
                                <td>
                                    @php($pBadgeBlood = $scr?->patientPanelBadge('blood_test'))
                                    <span class="status-pill pill-compact {{ $badges['blood_test']['tone'] ?? 'warning' }}">{{ $badges['blood_test']['label'] ?? '0/3 Pending' }}</span>
                                    @if ($pBadgeBlood && $pBadgeBlood['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeBlood['tone'] }}" data-lock-tone="{{ $pBadgeBlood['tone'] }}" style="margin-top:3px;">{{ $pBadgeBlood['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr?->hasBloodTest() ? 'FBC: '.($scr->blood_fbc_result ?? '—').' · Sugar: '.($scr->blood_sugar_result ?? '—').' · Lipid: '.($scr->blood_lipid_result ?? '—') : 'Pending' }}</td>
                                <td>{{ $scr?->blood_test_notes ?? '—' }}</td>
                                <td>{{ $scr?->blood_test_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Urine Test (Kidney Function)</strong></td>
                                <td>
                                    @php($pBadgeUrine = $scr?->patientPanelBadge('urine_test'))
                                    <span class="status-pill pill-compact {{ $badges['urine_test']['tone'] ?? 'warning' }}">{{ $badges['urine_test']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeUrine && $pBadgeUrine['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeUrine['tone'] }}" data-lock-tone="{{ $pBadgeUrine['tone'] }}" style="margin-top:3px;">{{ $pBadgeUrine['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr?->urine_result ?? 'Pending' }}</td>
                                <td>{{ $scr?->urine_notes ?? '—' }}</td>
                                <td>{{ $scr?->urine_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Eye Test (Visual Acuity)</strong></td>
                                <td>
                                    @php($pBadgeEyes = $scr?->patientPanelBadge('eyes_test'))
                                    <span class="status-pill pill-compact {{ $badges['eyes_test']['tone'] ?? 'warning' }}">{{ $badges['eyes_test']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeEyes && $pBadgeEyes['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeEyes['tone'] }}" data-lock-tone="{{ $pBadgeEyes['tone'] }}" style="margin-top:3px;">{{ $pBadgeEyes['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr?->hasEyesTest() ? 'Left: '.$scr->eyes_left.' · Right: '.$scr->eyes_right : 'Pending' }}</td>
                                <td>{{ $scr?->eyes_notes ?? '—' }}</td>
                                <td>{{ $scr?->eyes_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Eye Test (Colour Blindness)</strong></td>
                                <td>
                                    @php($pBadgeColour = $scr?->patientPanelBadge('colour_blindness'))
                                    <span class="status-pill pill-compact {{ $badges['colour_blindness']['tone'] ?? 'warning' }}">{{ $badges['colour_blindness']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeColour && $pBadgeColour['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeColour['tone'] }}" data-lock-tone="{{ $pBadgeColour['tone'] }}" style="margin-top:3px;">{{ $pBadgeColour['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr?->colour_blindness_result ?? 'Pending' }}</td>
                                <td>{{ $scr?->colour_blindness_notes ?? '—' }}</td>
                                <td>{{ $scr?->colour_blindness_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="panel panel-slim">
            <details>
                <summary class="btn btn-secondary btn-small" style="display:inline-flex;cursor:pointer;list-style:none;">
                    <i data-lucide="file-pen-line" aria-hidden="true"></i> Edit Vital Signs &amp; Screening Data
                </summary>
                <div style="margin-top:12px;">
                    @include('partials.screening-edit-form', [
                        'appointment' => $appointment,
                        'actionUrl' => route('doctor.appointments.screening.update', $appointment),
                    ])
                </div>
            </details>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Medicine & Consultation Record</h2>
                @if ($record)
                    <span class="status-pill success">Existing record</span>
                @endif
            </div>

            @if (in_array($queue->queue_status, ['called', 'in_consultation']))
                <form class="completion-form" method="POST" action="{{ route('doctor.appointments.complete', $appointment) }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label>Diagnosis</label>
                            <input name="diagnosis" value="{{ old('diagnosis', $record->diagnosis ?? 'Acute post-viral fatigue') }}" required>
                        </div>
                        <div class="field">
                            <label>Medication</label>
                            <input name="medicine" value="{{ old('medicine', $record->medicine ?? 'Medication A 500mg, Medication B 100mg') }}">
                        </div>
                        <div class="field full">
                            <label>Treatment</label>
                            <textarea name="treatment" required>{{ old('treatment', $record->treatment ?? 'Recommended rest, hydration, and follow-up if symptoms persist.') }}</textarea>
                        </div>
                        <?php
                            $currentFee = (float) old('consultation_fee', $record?->consultation_fee ?? $appointment->payment?->payment_amount ?? ($appointment->isMedicalCheckup() ? 150.00 : 80.00));
                            $isCheckupVisit = $appointment->isMedicalCheckup();
                            $billingPackages = [
                                'Outpatient Packages' => [
                                    ['key' => 'outpatient_basic', 'label' => 'Standard Outpatient Consultation', 'price' => 50.00],
                                    ['key' => 'outpatient_meds', 'label' => 'Outpatient Consultation + Basic Medicine', 'price' => 80.00],
                                    ['key' => 'outpatient_full', 'label' => 'Outpatient Consultation + Full Prescription', 'price' => 110.00],
                                    ['key' => 'outpatient_proc', 'label' => 'Outpatient + Nebulizer / Wound Dressing', 'price' => 135.00],
                                    ['key' => 'outpatient_spec', 'label' => 'Extended Specialist Review', 'price' => 160.00],
                                ],
                                'Medical Checkup Packages' => [
                                    ['key' => 'checkup_basic', 'label' => 'Basic Medical Checkup (Vitals + Review)', 'price' => 120.00],
                                    ['key' => 'checkup_std', 'label' => 'Standard Checkup + Blood & Urine Panel', 'price' => 150.00],
                                    ['key' => 'checkup_comp', 'label' => 'Comprehensive Checkup (FBC, Sugar, Lipid, Urine, Eye)', 'price' => 220.00],
                                    ['key' => 'checkup_exec', 'label' => 'Executive Full Screening + Detailed Report', 'price' => 300.00],
                                ],
                            ];
                            $defaultPackageKey = $isCheckupVisit ? 'checkup_std' : 'outpatient_meds';
                            $matchedPackageKey = 'custom';
                            foreach ($billingPackages as $groupItems) {
                                foreach ($groupItems as $pkg) {
                                    if (abs($pkg['price'] - $currentFee) < 0.001) {
                                        $matchedPackageKey = $pkg['key'];
                                        if ($pkg['key'] === $defaultPackageKey) {
                                            break 2;
                                        }
                                    }
                                }
                            }
                            $billingAddons = [
                                ['label' => 'Extra Medication Pack', 'price' => 25.00],
                                ['label' => 'Rapid Glucose / Blood Screening', 'price' => 20.00],
                                ['label' => 'Urine / Kidney Strip Check', 'price' => 15.00],
                                ['label' => 'Medical Certificate (MC) / Official Letter', 'price' => 10.00],
                                ['label' => 'Injection / Dressing Procedure', 'price' => 35.00],
                            ];
                        ?>
                        <div class="billing-calc-box" data-billing-calculator>
                            <div class="billing-calc-head">
                                <strong><i data-lucide="receipt-text" aria-hidden="true"></i> Consultation &amp; Package Pricing (MYR)</strong>
                                <span class="status-pill pill-compact {{ $isCheckupVisit ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }} · {{ $queue->queue_number ?? 'Pending' }}</span>
                            </div>
                            <div class="form-grid">
                                <div class="field">
                                    <label for="billing_package">Select Consultation / Treatment Package</label>
                                    <select id="billing_package" name="billing_package">
                                        @foreach ($billingPackages as $groupLabel => $groupItems)
                                            <optgroup label="{{ $groupLabel }}">
                                                @foreach ($groupItems as $pkg)
                                                    <option value="{{ $pkg['key'] }}" data-price="{{ number_format($pkg['price'], 2, '.', '') }}" @selected($matchedPackageKey === $pkg['key'])>
                                                        {{ $pkg['label'] }} — RM {{ number_format($pkg['price'], 2) }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                        <option value="custom" data-price="" @selected($matchedPackageKey === 'custom')>Custom Amount (Enter RM manually)</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="consultation_fee">Consultation &amp; Treatment Fee (RM)</label>
                                    <input id="consultation_fee" name="consultation_fee" type="number" step="0.01" min="0" max="10000" value="{{ number_format($currentFee, 2, '.', '') }}" required>
                                    <p class="muted" style="margin:2px 0 0;font-size:.72rem;">Patient invoice amount will be billed at this exact RM total.</p>
                                </div>
                            </div>
                            <div>
                                <span class="muted" style="display:block;font-size:.72rem;font-weight:700;margin-bottom:5px;">Optional Add-Ons (automatically added to Total Payment Due)</span>
                                <div class="billing-addon-grid">
                                    @foreach ($billingAddons as $addon)
                                        <label class="billing-addon-item">
                                            <span class="billing-addon-left">
                                                <input type="checkbox" class="billing-addon-check" data-addon-price="{{ number_format($addon['price'], 2, '.', '') }}" data-addon-label="{{ $addon['label'] }}">
                                                <span>{{ $addon['label'] }}</span>
                                            </span>
                                            <span class="billing-addon-price">+RM {{ number_format($addon['price'], 2) }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div class="billing-total-bar" aria-live="polite">
                                <div>
                                    <span>Total Payment Due (Sent to Patient Invoice)</span>
                                    <small id="billing_breakdown_text">Package RM {{ number_format($currentFee, 2) }} + Add-ons RM 0.00</small>
                                </div>
                                <strong id="billing_total_display">RM {{ number_format($currentFee, 2) }}</strong>
                            </div>
                        </div>
                        <script>
                            (function () {
                                const pkgSelect = document.getElementById('billing_package');
                                const feeInput = document.getElementById('consultation_fee');
                                const totalDisplay = document.getElementById('billing_total_display');
                                const breakdownText = document.getElementById('billing_breakdown_text');
                                const addonChecks = Array.from(document.querySelectorAll('.billing-addon-check'));
                                if (!pkgSelect || !feeInput || !totalDisplay || !breakdownText) return;

                                const fmt = (num) => 'RM ' + (Math.max(0, Number(num) || 0)).toFixed(2);

                                const recalcFromSelection = () => {
                                    const selected = pkgSelect.options[pkgSelect.selectedIndex];
                                    const pkgPriceAttr = selected ? selected.getAttribute('data-price') : '';
                                    if (pkgSelect.value === 'custom' || pkgPriceAttr === '') {
                                        const customVal = Math.max(0, parseFloat(feeInput.value) || 0);
                                        totalDisplay.textContent = fmt(customVal);
                                        breakdownText.textContent = 'Custom manual amount · ' + fmt(customVal);
                                        return;
                                    }
                                    const pkgPrice = parseFloat(pkgPriceAttr) || 0;
                                    const addonsTotal = addonChecks.reduce((sum, chk) => {
                                        return sum + (chk.checked ? (parseFloat(chk.getAttribute('data-addon-price')) || 0) : 0);
                                    }, 0);
                                    const grandTotal = pkgPrice + addonsTotal;
                                    feeInput.value = grandTotal.toFixed(2);
                                    totalDisplay.textContent = fmt(grandTotal);
                                    breakdownText.textContent = 'Package ' + fmt(pkgPrice) + ' + Add-ons ' + fmt(addonsTotal);
                                };

                                pkgSelect.addEventListener('change', recalcFromSelection);
                                addonChecks.forEach((chk) => {
                                    chk.addEventListener('change', () => {
                                        if (pkgSelect.value === 'custom') {
                                            const base = Math.max(0, parseFloat(feeInput.value) || 0);
                                            const delta = parseFloat(chk.getAttribute('data-addon-price')) || 0;
                                            const updated = Math.max(0, base + (chk.checked ? delta : -delta));
                                            feeInput.value = updated.toFixed(2);
                                            totalDisplay.textContent = fmt(updated);
                                            breakdownText.textContent = 'Custom amount + Add-on adjusted · ' + fmt(updated);
                                            return;
                                        }
                                        recalcFromSelection();
                                    });
                                });
                                feeInput.addEventListener('input', () => {
                                    pkgSelect.value = 'custom';
                                    addonChecks.forEach((chk) => { chk.checked = false; });
                                    const customVal = Math.max(0, parseFloat(feeInput.value) || 0);
                                    totalDisplay.textContent = fmt(customVal);
                                    breakdownText.textContent = 'Custom manual amount · ' + fmt(customVal);
                                });
                            })();
                        </script>
                        <div class="field">
                            <label for="follow_up_date">Follow-Up Appointment Date (Optional)</label>
                            <input id="follow_up_date" name="follow_up_date" type="date" value="{{ old('follow_up_date', $record?->follow_up_date?->format('Y-m-d') ?? $record?->follow_up_at?->format('Y-m-d') ?? '') }}">
                            <p class="muted">Leave blank if no follow-up is required. Choosing a date triggers an alert on the patient's dashboard.</p>
                        </div>
                        <div class="field">
                            <label>Prescription Record</label>
                            <input name="prescription_record" value="{{ old('prescription_record', $record->prescription_record ?? 'Medication A once daily and Medication B once daily.') }}">
                        </div>
                        <div class="field full">
                            <label>Doctor Notes</label>
                            <textarea name="notes">{{ old('notes', $record->notes ?? 'Patient reviewed for selected symptoms and treatment plan explained.') }}</textarea>
                        </div>
                    </div>
                    <div class="action-bar" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button class="btn btn-primary" type="submit"><i data-lucide="file-check-2"></i> Save Record & Complete Patient</button>
                        <a class="btn btn-secondary" href="{{ route('doctor.queue.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
                    </div>
                </form>
            @else
                <p class="muted">
                    @if ($queue->queue_status === 'waiting')
                        Call this patient first to assign the consultation to {{ $doctor->room }} and open the medicine form.
                    @else
                        This consultation is completed. The record is available in History Report.
                    @endif
                </p>
            @endif
        </section>
    </div>
@endsection
