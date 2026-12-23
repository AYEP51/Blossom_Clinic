@php
    $scr = $appointment->screening;
    $isCheckup = $appointment->isMedicalCheckup();
@endphp

<form class="form-stack" method="POST" action="{{ $actionUrl }}">
    @csrf
    @if (($method ?? 'PUT') !== 'POST')
        @method($method ?? 'PUT')
    @endif

    <div class="form-grid">
        <div class="field">
            <label for="edit_temperature_c">Body Temperature (°C)</label>
            <input id="edit_temperature_c" name="temperature_c" type="number" step="0.1" min="30" max="45" value="{{ old('temperature_c', $scr?->temperature_c) }}" required>
        </div>
        <div class="field">
            <label for="edit_spo2">SpO2 (%)</label>
            <input id="edit_spo2" name="spo2_percent" type="number" min="50" max="100" value="{{ old('spo2_percent', $scr?->spo2_percent) }}">
        </div>
        <div class="field">
            <label for="edit_bp_sys">BP Systolic (mmHg)</label>
            <input id="edit_bp_sys" name="blood_pressure_systolic" type="number" min="50" max="260" value="{{ old('blood_pressure_systolic', $scr?->bp_systolic) }}" @required($isCheckup)>
        </div>
        <div class="field">
            <label for="edit_bp_dia">BP Diastolic (mmHg)</label>
            <input id="edit_bp_dia" name="blood_pressure_diastolic" type="number" min="30" max="180" value="{{ old('blood_pressure_diastolic', $scr?->bp_diastolic) }}" @required($isCheckup)>
        </div>
        <div class="field">
            <label for="edit_heart_rate">Heart Rate (bpm)</label>
            <input id="edit_heart_rate" name="heart_rate_bpm" type="number" min="30" max="220" value="{{ old('heart_rate_bpm', $scr?->heart_rate_bpm) }}">
        </div>
        <div class="field">
            <label for="edit_pulse_bpm">Pulse Rate (bpm)</label>
            <input id="edit_pulse_bpm" name="pulse_bpm" type="number" min="30" max="220" value="{{ old('pulse_bpm', $scr?->pulse_bpm) }}">
        </div>
        <div class="field">
            <label for="edit_pain_score">Pain Score (0–10)</label>
            <input id="edit_pain_score" name="pain_score" type="number" min="0" max="10" value="{{ old('pain_score', $scr?->pain_score) }}">
        </div>
        <div class="field">
            <label for="edit_bp_notes">Vital Signs Notes</label>
            <input id="edit_bp_notes" name="bp_notes" type="text" maxlength="255" value="{{ old('bp_notes', $scr?->bp_notes) }}">
        </div>

        @if ($isCheckup)
            <div class="field">
                <label for="edit_blood_fbc">Blood Test · FBC</label>
                <input id="edit_blood_fbc" name="blood_fbc_result" type="text" maxlength="120" value="{{ old('blood_fbc_result', $scr?->blood_fbc_result) }}" required>
            </div>
            <div class="field">
                <label for="edit_blood_sugar">Blood Test · Sugar Profile</label>
                <input id="edit_blood_sugar" name="blood_sugar_result" type="text" maxlength="120" value="{{ old('blood_sugar_result', $scr?->blood_sugar_result) }}">
            </div>
            <div class="field">
                <label for="edit_blood_lipid">Blood Test · Lipid Profile</label>
                <input id="edit_blood_lipid" name="blood_lipid_result" type="text" maxlength="120" value="{{ old('blood_lipid_result', $scr?->blood_lipid_result) }}" required>
            </div>
            <div class="field">
                <label for="edit_blood_notes">Blood Test Notes</label>
                <input id="edit_blood_notes" name="blood_test_notes" type="text" maxlength="255" value="{{ old('blood_test_notes', $scr?->blood_test_notes) }}">
            </div>
            <div class="field">
                <label for="edit_urine_result">Urine Test (Kidney Function)</label>
                <input id="edit_urine_result" name="urine_test_result" type="text" maxlength="120" value="{{ old('urine_test_result', $scr?->urine_result) }}" required>
            </div>
            <div class="field">
                <label for="edit_urine_notes">Urine Test Notes</label>
                <input id="edit_urine_notes" name="urine_test_notes" type="text" maxlength="255" value="{{ old('urine_test_notes', $scr?->urine_notes) }}">
            </div>
            <div class="field">
                <label for="edit_eyes_left">Eye Test · Left</label>
                <input id="edit_eyes_left" name="eyes_test_left" type="text" maxlength="60" value="{{ old('eyes_test_left', $scr?->eyes_left) }}" required>
            </div>
            <div class="field">
                <label for="edit_eyes_right">Eye Test · Right</label>
                <input id="edit_eyes_right" name="eyes_test_right" type="text" maxlength="60" value="{{ old('eyes_test_right', $scr?->eyes_right) }}" required>
            </div>
            <div class="field">
                <label for="edit_eyes_notes">Eye Test Notes</label>
                <input id="edit_eyes_notes" name="eyes_test_notes" type="text" maxlength="255" value="{{ old('eyes_test_notes', $scr?->eyes_notes) }}">
            </div>
            <div class="field">
                <label for="edit_colour_result">Colour Blindness</label>
                <input id="edit_colour_result" name="colour_blindness_result" type="text" maxlength="120" value="{{ old('colour_blindness_result', $scr?->colour_blindness_result) }}" required>
            </div>
            <div class="field">
                <label for="edit_colour_notes">Colour Blindness Notes</label>
                <input id="edit_colour_notes" name="colour_blindness_notes" type="text" maxlength="255" value="{{ old('colour_blindness_notes', $scr?->colour_blindness_notes) }}">
            </div>
        @endif
    </div>

    <div>
        <button class="btn btn-primary btn-small" type="submit">
            <i data-lucide="save" aria-hidden="true"></i> Save Updated Vital Signs &amp; Screening
        </button>
    </div>
</form>
