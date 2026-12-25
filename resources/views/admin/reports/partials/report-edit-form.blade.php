@php
    $patient = $appointment->patient;
    $record = $appointment->medicalRecord;
    $scr = $appointment->screening;
    $payment = $appointment->payment;
    $selectedType = old('service_type', $appointment->service_type ?? 'outpatient');
    $isCheckup = $selectedType === 'medical_checkup';
    $defaultFee = (float) ($record?->consultation_fee ?? $payment?->payment_amount ?? ($isCheckup ? 150.00 : 80.00));
    $symptomsText = old('symptoms_text', implode(', ', $appointment->symptom_details ?? []));
    $slotWindowsList = $slotWindows ?? \App\Support\ClinicHours::SLOT_WINDOWS;
    $doctorsList = $doctors ?? collect();
@endphp

<form class="form-stack" method="POST" action="{{ $actionUrl }}" id="admin-full-report-edit-form">
    @csrf
    @method('PUT')

    <div class="kv-table-wrap">
        <table class="kv-table">
            <tbody>
                <tr class="kv-section-row">
                    <th colspan="4">1. Patient, Clinician &amp; Visit Information</th>
                </tr>
                <tr>
                    <th><label for="rep_patient_name">Patient Name</label></th>
                    <td><input id="rep_patient_name" name="patient_name" type="text" maxlength="120" value="{{ old('patient_name', $patient?->patient_name) }}" required></td>
                    <th><label for="rep_ic_number">IC Number</label></th>
                    <td><input id="rep_ic_number" name="ic_number" type="text" maxlength="30" value="{{ old('ic_number', $patient?->ic_number) }}" required></td>
                </tr>
                <tr>
                    <th><label for="rep_phone_number">Phone Number</label></th>
                    <td><input id="rep_phone_number" name="phone_number" type="text" maxlength="30" value="{{ old('phone_number', $patient?->phone_number) }}" required></td>
                    <th><label for="rep_patient_email">Patient Email</label></th>
                    <td><input id="rep_patient_email" name="patient_email" type="email" maxlength="255" value="{{ old('patient_email', $patient?->email) }}" required></td>
                </tr>
                <tr>
                    <th><label for="rep_service_type">Visit Type</label></th>
                    <td>
                        <select id="rep_service_type" name="service_type" required>
                            <option value="outpatient" @selected($selectedType === 'outpatient')>Outpatient</option>
                            <option value="medical_checkup" @selected($selectedType === 'medical_checkup')>Medical Checkup</option>
                        </select>
                    </td>
                    <th><label for="rep_appointment_date">Visit Date</label></th>
                    <td><input id="rep_appointment_date" name="appointment_date" type="date" value="{{ old('appointment_date', $appointment->appointment_date?->toDateString()) }}" required></td>
                </tr>
                <tr>
                    <th><label for="rep_slot_window">Slot Window</label></th>
                    <td>
                        <select id="rep_slot_window" name="slot_window">
                            <option value="">Default</option>
                            @foreach ($slotWindowsList as $key => $meta)
                                <option value="{{ $key }}" @selected(old('slot_window', $appointment->resolvedSlotWindow()) === $key)>{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </td>
                    <th><label for="rep_doctor_id">Attending Doctor</label></th>
                    <td>
                        <select id="rep_doctor_id" name="doctor_id">
                            <option value="">Assigned by queue</option>
                            @foreach ($doctorsList as $doc)
                                <option value="{{ $doc->id }}" @selected((string) old('doctor_id', $appointment->doctor_id) === (string) $doc->id)>{{ $doc->doctor_name }} ({{ $doc->room }})</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="rep_queue_number">Queue Number</label></th>
                    <td><input id="rep_queue_number" name="queue_number" type="text" maxlength="20" value="{{ old('queue_number', $appointment->queue?->queue_number) }}"></td>
                    <th><label for="rep_queue_room">Room</label></th>
                    <td><input id="rep_queue_room" name="queue_room" type="text" maxlength="60" value="{{ old('queue_room', $appointment->queue?->room ?? $appointment->doctor?->room) }}"></td>
                </tr>
                <tr>
                    <th><label for="rep_symptoms_text">Symptoms</label></th>
                    <td><input id="rep_symptoms_text" name="symptoms_text" type="text" maxlength="500" value="{{ $symptomsText }}" placeholder="Comma separated (optional)"></td>
                    <th><label for="rep_reason">Reason</label></th>
                    <td><input id="rep_reason" name="reason" type="text" maxlength="255" value="{{ old('reason', $appointment->reason) }}"></td>
                </tr>
                <tr>
                    <th><label for="rep_follow_up_date">Follow-Up Date</label></th>
                    <td><input id="rep_follow_up_date" name="follow_up_date" type="date" value="{{ old('follow_up_date', $record?->follow_up_date?->toDateString() ?? $record?->follow_up_at?->toDateString()) }}"></td>
                    <th><label for="rep_record_date">Record Date</label></th>
                    <td><input id="rep_record_date" name="record_date" type="date" value="{{ old('record_date', $record?->record_date?->toDateString() ?? $appointment->appointment_date?->toDateString()) }}"></td>
                </tr>

                <tr class="kv-section-row">
                    <th colspan="4">2. Measurement (Height, Weight &amp; BMI)</th>
                </tr>
                <tr>
                    <th><label for="rep_height_cm">Height (cm)</label></th>
                    <td><input id="rep_height_cm" name="height_cm" type="number" step="0.1" min="40" max="250" value="{{ old('height_cm', $appointment->height_cm) }}"></td>
                    <th><label for="rep_weight_kg">Weight (kg)</label></th>
                    <td><input id="rep_weight_kg" name="weight_kg" type="number" step="0.1" min="2" max="350" value="{{ old('weight_kg', $appointment->weight_kg) }}"></td>
                </tr>
                <tr>
                    <th>Calculated BMI</th>
                    <td id="rep_bmi_preview">{{ $appointment->bmi ?? '—' }}</td>
                    <th>Recorded By</th>
                    <td>{{ $scr?->recorder?->name ?? 'Clinic Staff' }}</td>
                </tr>

                <tr class="kv-section-row">
                    <th colspan="4">3. Edit Vital Signs &amp; Normal/Abnormal Status</th>
                </tr>
                <tr>
                    <th><label for="rep_temperature_c">Temperature (°C)</label></th>
                    <td><input id="rep_temperature_c" name="temperature_c" type="number" step="0.1" min="30" max="45" value="{{ old('temperature_c', $scr?->temperature_c) }}"></td>
                    <th><label for="rep_temperature_status">Temp Status</label></th>
                    <td>
                        <select id="rep_temperature_status" name="temperature_status">
                            <option value="normal" @selected(old('temperature_status', $scr?->resolvedPanelStatus('temperature') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('temperature_status', $scr?->resolvedPanelStatus('temperature')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="rep_spo2">SpO2 (%)</label></th>
                    <td><input id="rep_spo2" name="spo2_percent" type="number" min="50" max="100" value="{{ old('spo2_percent', $scr?->spo2_percent) }}"></td>
                    <th><label for="rep_pain_score">Pain Score (0–10)</label></th>
                    <td><input id="rep_pain_score" name="pain_score" type="number" min="0" max="10" value="{{ old('pain_score', $scr?->pain_score) }}"></td>
                </tr>
                <tr>
                    <th><label for="rep_bp_sys">BP Systolic</label></th>
                    <td><input id="rep_bp_sys" name="blood_pressure_systolic" type="number" min="50" max="260" value="{{ old('blood_pressure_systolic', $scr?->bp_systolic) }}"></td>
                    <th><label for="rep_bp_dia">BP Diastolic</label></th>
                    <td><input id="rep_bp_dia" name="blood_pressure_diastolic" type="number" min="30" max="180" value="{{ old('blood_pressure_diastolic', $scr?->bp_diastolic) }}"></td>
                </tr>
                <tr>
                    <th><label for="rep_heart_rate">Heart Rate (bpm)</label></th>
                    <td><input id="rep_heart_rate" name="heart_rate_bpm" type="number" min="30" max="220" value="{{ old('heart_rate_bpm', $scr?->heart_rate_bpm) }}"></td>
                    <th><label for="rep_pulse_bpm">Pulse Rate (bpm)</label></th>
                    <td><input id="rep_pulse_bpm" name="pulse_bpm" type="number" min="30" max="220" value="{{ old('pulse_bpm', $scr?->pulse_bpm) }}"></td>
                </tr>
                <tr>
                    <th><label for="rep_bp_notes">Vital Signs Notes</label></th>
                    <td><input id="rep_bp_notes" name="bp_notes" type="text" maxlength="255" value="{{ old('bp_notes', $scr?->bp_notes) }}"></td>
                    <th><label for="rep_vital_signs_status">Vital Signs Status</label></th>
                    <td>
                        <select id="rep_vital_signs_status" name="vital_signs_status">
                            <option value="normal" @selected(old('vital_signs_status', $scr?->resolvedPanelStatus('vital_signs') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('vital_signs_status', $scr?->resolvedPanelStatus('vital_signs')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>

                <tr class="kv-section-row" data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th colspan="4">Blood Test (FBC · Sugar · Lipid)</th>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_blood_fbc">FBC</label></th>
                    <td><input id="rep_blood_fbc" name="blood_fbc_result" type="text" maxlength="120" value="{{ old('blood_fbc_result', $scr?->blood_fbc_result) }}"></td>
                    <th><label for="rep_blood_sugar">Sugar Profile</label></th>
                    <td><input id="rep_blood_sugar" name="blood_sugar_result" type="text" maxlength="120" value="{{ old('blood_sugar_result', $scr?->blood_sugar_result) }}"></td>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_blood_lipid">Lipid Profile</label></th>
                    <td><input id="rep_blood_lipid" name="blood_lipid_result" type="text" maxlength="120" value="{{ old('blood_lipid_result', $scr?->blood_lipid_result) }}"></td>
                    <th><label for="rep_blood_status">Blood Status</label></th>
                    <td>
                        <select id="rep_blood_status" name="blood_test_status">
                            <option value="normal" @selected(old('blood_test_status', $scr?->resolvedPanelStatus('blood_test') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('blood_test_status', $scr?->resolvedPanelStatus('blood_test')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_blood_notes">Blood Notes</label></th>
                    <td colspan="3"><input id="rep_blood_notes" name="blood_test_notes" type="text" maxlength="255" value="{{ old('blood_test_notes', $scr?->blood_test_notes) }}"></td>
                </tr>

                <tr class="kv-section-row" data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th colspan="4">Urine Test (Kidney Function)</th>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_urine_result">Kidney Result</label></th>
                    <td><input id="rep_urine_result" name="urine_test_result" type="text" maxlength="120" value="{{ old('urine_test_result', $scr?->urine_result) }}"></td>
                    <th><label for="rep_urine_status">Urine Status</label></th>
                    <td>
                        <select id="rep_urine_status" name="urine_test_status">
                            <option value="normal" @selected(old('urine_test_status', $scr?->resolvedPanelStatus('urine_test') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('urine_test_status', $scr?->resolvedPanelStatus('urine_test')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_urine_notes">Urine Notes</label></th>
                    <td colspan="3"><input id="rep_urine_notes" name="urine_test_notes" type="text" maxlength="255" value="{{ old('urine_test_notes', $scr?->urine_notes) }}"></td>
                </tr>

                <tr class="kv-section-row" data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th colspan="4">Eye Test &amp; Colour Blindness</th>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_eyes_left">Eye Test · Left</label></th>
                    <td><input id="rep_eyes_left" name="eyes_test_left" type="text" maxlength="60" value="{{ old('eyes_test_left', $scr?->eyes_left) }}"></td>
                    <th><label for="rep_eyes_right">Eye Test · Right</label></th>
                    <td><input id="rep_eyes_right" name="eyes_test_right" type="text" maxlength="60" value="{{ old('eyes_test_right', $scr?->eyes_right) }}"></td>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_eyes_notes">Eye Notes</label></th>
                    <td><input id="rep_eyes_notes" name="eyes_test_notes" type="text" maxlength="255" value="{{ old('eyes_test_notes', $scr?->eyes_notes) }}"></td>
                    <th><label for="rep_eyes_status">Eye Status</label></th>
                    <td>
                        <select id="rep_eyes_status" name="eyes_test_status">
                            <option value="normal" @selected(old('eyes_test_status', $scr?->resolvedPanelStatus('eyes_test') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('eyes_test_status', $scr?->resolvedPanelStatus('eyes_test')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_colour_result">Colour Blindness</label></th>
                    <td><input id="rep_colour_result" name="colour_blindness_result" type="text" maxlength="120" value="{{ old('colour_blindness_result', $scr?->colour_blindness_result) }}"></td>
                    <th><label for="rep_colour_status">Colour Status</label></th>
                    <td>
                        <select id="rep_colour_status" name="colour_blindness_status">
                            <option value="normal" @selected(old('colour_blindness_status', $scr?->resolvedPanelStatus('colour_blindness') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('colour_blindness_status', $scr?->resolvedPanelStatus('colour_blindness')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>
                <tr data-checkup-row @if(!$isCheckup) hidden @endif>
                    <th><label for="rep_colour_notes">Colour Notes</label></th>
                    <td colspan="3"><input id="rep_colour_notes" name="colour_blindness_notes" type="text" maxlength="255" value="{{ old('colour_blindness_notes', $scr?->colour_blindness_notes) }}"></td>
                </tr>

                <tr class="kv-section-row">
                    <th colspan="4">4. Clinical &amp; Medication Section</th>
                </tr>
                <tr>
                    <th><label for="rep_diagnosis">Diagnosis</label></th>
                    <td colspan="3"><input id="rep_diagnosis" name="diagnosis" type="text" maxlength="255" value="{{ old('diagnosis', $record?->diagnosis) }}" required></td>
                </tr>
                <tr>
                    <th><label for="rep_treatment">Treatment Plan</label></th>
                    <td colspan="3"><textarea id="rep_treatment" name="treatment" rows="2" maxlength="2000" required>{{ old('treatment', $record?->treatment) }}</textarea></td>
                </tr>
                <tr>
                    <th><label for="rep_medicine">Medication &amp; Dosage</label></th>
                    <td colspan="3"><textarea id="rep_medicine" name="medicine" rows="2" maxlength="2000">{{ old('medicine', $record?->medicine) }}</textarea></td>
                </tr>
                <tr>
                    <th><label for="rep_prescription">Prescription Instructions</label></th>
                    <td colspan="3"><textarea id="rep_prescription" name="prescription_record" rows="2" maxlength="4000">{{ old('prescription_record', $record?->prescription_record) }}</textarea></td>
                </tr>
                <tr>
                    <th><label for="rep_notes">Doctor Remarks</label></th>
                    <td colspan="3"><textarea id="rep_notes" name="notes" rows="2" maxlength="4000">{{ old('notes', $record?->notes) }}</textarea></td>
                </tr>

                <tr class="kv-section-row">
                    <th colspan="4">5. Billing &amp; Payment Information</th>
                </tr>
                <tr>
                    <th><label for="rep_fee">Consultation Fee (RM)</label></th>
                    <td><input id="rep_fee" name="consultation_fee" type="number" step="0.01" min="0" max="10000" value="{{ old('consultation_fee', number_format($defaultFee, 2, '.', '')) }}" required></td>
                    <th><label for="rep_payment_status">Payment Status</label></th>
                    <td>
                        <select id="rep_payment_status" name="payment_status">
                            @foreach (['pending', 'paid', 'failed', 'refunded', 'cancelled'] as $st)
                                <option value="{{ $st }}" @selected(old('payment_status', $payment?->payment_status ?? 'pending') === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="rep_payment_method">Payment Method</label></th>
                    <td><input id="rep_payment_method" name="payment_method" type="text" maxlength="80" value="{{ old('payment_method', $payment?->payment_method ?? 'FPX Online Banking') }}"></td>
                    <th><label for="rep_gateway_ref">Gateway Ref</label></th>
                    <td><input id="rep_gateway_ref" name="gateway_reference" type="text" maxlength="120" value="{{ old('gateway_reference', $payment?->gateway_reference) }}"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="kv-action-bar">
        <button class="btn btn-primary btn-compact" type="submit">
            <i data-lucide="save" aria-hidden="true"></i> Save
        </button>
        <button class="btn btn-secondary btn-compact" type="button" data-cancel-screening-edit>
            <i data-lucide="x" aria-hidden="true"></i> Cancel
        </button>
    </div>
</form>

<script>
    (() => {
        const typeSelect = document.getElementById('rep_service_type');
        const checkupRows = Array.from(document.querySelectorAll('#admin-full-report-edit-form [data-checkup-row]'));
        if (typeSelect) {
            const syncTypeRows = () => {
                const isCheckup = typeSelect.value === 'medical_checkup';
                checkupRows.forEach((row) => { row.hidden = !isCheckup; });
            };
            typeSelect.addEventListener('change', syncTypeRows);
            syncTypeRows();
        }
        const hInput = document.getElementById('rep_height_cm');
        const wInput = document.getElementById('rep_weight_kg');
        const bmiCell = document.getElementById('rep_bmi_preview');
        const updateBmi = () => {
            if (!hInput || !wInput || !bmiCell) return;
            const h = parseFloat(hInput.value);
            const w = parseFloat(wInput.value);
            bmiCell.textContent = (h > 0 && w > 0) ? (w / Math.pow(h / 100, 2)).toFixed(2) : '—';
        };
        hInput?.addEventListener('input', updateBmi);
        wInput?.addEventListener('input', updateBmi);
    })();
</script>
