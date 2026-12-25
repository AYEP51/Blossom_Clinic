@php
    $scr = $appointment->screening;
    $isCheckup = $appointment->isMedicalCheckup();
@endphp

<form class="form-stack" method="POST" action="{{ $actionUrl }}">
    @csrf
    @if (($method ?? 'PUT') !== 'POST')
        @method($method ?? 'PUT')
    @endif

    <div class="kv-table-wrap">
        <table class="kv-table">
            <tbody>
                <tr class="kv-section-row">
                    <th colspan="4">Vital Signs · Temp, BP, SpO2, HR, Pulse &amp; Pain Score</th>
                </tr>
                <tr>
                    <th><label for="edit_temperature_c">Temperature (°C)</label></th>
                    <td><input id="edit_temperature_c" name="temperature_c" type="number" step="0.1" min="30" max="45" value="{{ old('temperature_c', $scr?->temperature_c) }}" required></td>
                    <th><label for="edit_temperature_status">Temp Status</label></th>
                    <td>
                        <select id="edit_temperature_status" name="temperature_status">
                            <option value="normal" @selected(old('temperature_status', $scr?->resolvedPanelStatus('temperature') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('temperature_status', $scr?->resolvedPanelStatus('temperature')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="edit_spo2">SpO2 (%)</label></th>
                    <td><input id="edit_spo2" name="spo2_percent" type="number" min="50" max="100" value="{{ old('spo2_percent', $scr?->spo2_percent) }}"></td>
                    <th><label for="edit_pain_score">Pain Score (0–10)</label></th>
                    <td><input id="edit_pain_score" name="pain_score" type="number" min="0" max="10" value="{{ old('pain_score', $scr?->pain_score) }}"></td>
                </tr>
                <tr>
                    <th><label for="edit_bp_sys">BP Systolic</label></th>
                    <td><input id="edit_bp_sys" name="blood_pressure_systolic" type="number" min="50" max="260" value="{{ old('blood_pressure_systolic', $scr?->bp_systolic) }}" @required($isCheckup)></td>
                    <th><label for="edit_bp_dia">BP Diastolic</label></th>
                    <td><input id="edit_bp_dia" name="blood_pressure_diastolic" type="number" min="30" max="180" value="{{ old('blood_pressure_diastolic', $scr?->bp_diastolic) }}" @required($isCheckup)></td>
                </tr>
                <tr>
                    <th><label for="edit_heart_rate">Heart Rate (bpm)</label></th>
                    <td><input id="edit_heart_rate" name="heart_rate_bpm" type="number" min="30" max="220" value="{{ old('heart_rate_bpm', $scr?->heart_rate_bpm) }}"></td>
                    <th><label for="edit_pulse_bpm">Pulse Rate (bpm)</label></th>
                    <td><input id="edit_pulse_bpm" name="pulse_bpm" type="number" min="30" max="220" value="{{ old('pulse_bpm', $scr?->pulse_bpm) }}"></td>
                </tr>
                <tr>
                    <th><label for="edit_bp_notes">Vital Signs Notes</label></th>
                    <td><input id="edit_bp_notes" name="bp_notes" type="text" maxlength="255" value="{{ old('bp_notes', $scr?->bp_notes) }}"></td>
                    <th><label for="edit_vital_signs_status">Vital Signs Status</label></th>
                    <td>
                        <select id="edit_vital_signs_status" name="vital_signs_status">
                            <option value="normal" @selected(old('vital_signs_status', $scr?->resolvedPanelStatus('vital_signs') ?? 'normal') === 'normal')>Normal</option>
                            <option value="abnormal" @selected(old('vital_signs_status', $scr?->resolvedPanelStatus('vital_signs')) === 'abnormal')>Abnormal</option>
                        </select>
                    </td>
                </tr>

                @if ($isCheckup)
                    <tr class="kv-section-row">
                        <th colspan="4">Blood Test (FBC · Sugar · Lipid)</th>
                    </tr>
                    <tr>
                        <th><label for="edit_blood_fbc">FBC</label></th>
                        <td><input id="edit_blood_fbc" name="blood_fbc_result" type="text" maxlength="120" value="{{ old('blood_fbc_result', $scr?->blood_fbc_result) }}" required></td>
                        <th><label for="edit_blood_sugar">Sugar Profile</label></th>
                        <td><input id="edit_blood_sugar" name="blood_sugar_result" type="text" maxlength="120" value="{{ old('blood_sugar_result', $scr?->blood_sugar_result) }}"></td>
                    </tr>
                    <tr>
                        <th><label for="edit_blood_lipid">Lipid Profile</label></th>
                        <td><input id="edit_blood_lipid" name="blood_lipid_result" type="text" maxlength="120" value="{{ old('blood_lipid_result', $scr?->blood_lipid_result) }}" required></td>
                        <th><label for="edit_blood_test_status">Blood Status</label></th>
                        <td>
                            <select id="edit_blood_test_status" name="blood_test_status">
                                <option value="normal" @selected(old('blood_test_status', $scr?->resolvedPanelStatus('blood_test') ?? 'normal') === 'normal')>Normal</option>
                                <option value="abnormal" @selected(old('blood_test_status', $scr?->resolvedPanelStatus('blood_test')) === 'abnormal')>Abnormal</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="edit_blood_notes">Blood Notes</label></th>
                        <td colspan="3"><input id="edit_blood_notes" name="blood_test_notes" type="text" maxlength="255" value="{{ old('blood_test_notes', $scr?->blood_test_notes) }}"></td>
                    </tr>

                    <tr class="kv-section-row">
                        <th colspan="4">Urine Test (Kidney Function)</th>
                    </tr>
                    <tr>
                        <th><label for="edit_urine_result">Kidney Result</label></th>
                        <td><input id="edit_urine_result" name="urine_test_result" type="text" maxlength="120" value="{{ old('urine_test_result', $scr?->urine_result) }}" required></td>
                        <th><label for="edit_urine_test_status">Urine Status</label></th>
                        <td>
                            <select id="edit_urine_test_status" name="urine_test_status">
                                <option value="normal" @selected(old('urine_test_status', $scr?->resolvedPanelStatus('urine_test') ?? 'normal') === 'normal')>Normal</option>
                                <option value="abnormal" @selected(old('urine_test_status', $scr?->resolvedPanelStatus('urine_test')) === 'abnormal')>Abnormal</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="edit_urine_notes">Urine Notes</label></th>
                        <td colspan="3"><input id="edit_urine_notes" name="urine_test_notes" type="text" maxlength="255" value="{{ old('urine_test_notes', $scr?->urine_notes) }}"></td>
                    </tr>

                    <tr class="kv-section-row">
                        <th colspan="4">Eye Test &amp; Colour Blindness</th>
                    </tr>
                    <tr>
                        <th><label for="edit_eyes_left">Eye Test · Left</label></th>
                        <td><input id="edit_eyes_left" name="eyes_test_left" type="text" maxlength="60" value="{{ old('eyes_test_left', $scr?->eyes_left) }}" required></td>
                        <th><label for="edit_eyes_right">Eye Test · Right</label></th>
                        <td><input id="edit_eyes_right" name="eyes_test_right" type="text" maxlength="60" value="{{ old('eyes_test_right', $scr?->eyes_right) }}" required></td>
                    </tr>
                    <tr>
                        <th><label for="edit_eyes_notes">Eye Notes</label></th>
                        <td><input id="edit_eyes_notes" name="eyes_test_notes" type="text" maxlength="255" value="{{ old('eyes_test_notes', $scr?->eyes_notes) }}"></td>
                        <th><label for="edit_eyes_test_status">Eye Status</label></th>
                        <td>
                            <select id="edit_eyes_test_status" name="eyes_test_status">
                                <option value="normal" @selected(old('eyes_test_status', $scr?->resolvedPanelStatus('eyes_test') ?? 'normal') === 'normal')>Normal</option>
                                <option value="abnormal" @selected(old('eyes_test_status', $scr?->resolvedPanelStatus('eyes_test')) === 'abnormal')>Abnormal</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="edit_colour_result">Colour Blindness</label></th>
                        <td><input id="edit_colour_result" name="colour_blindness_result" type="text" maxlength="120" value="{{ old('colour_blindness_result', $scr?->colour_blindness_result) }}" required></td>
                        <th><label for="edit_colour_blindness_status">Colour Status</label></th>
                        <td>
                            <select id="edit_colour_blindness_status" name="colour_blindness_status">
                                <option value="normal" @selected(old('colour_blindness_status', $scr?->resolvedPanelStatus('colour_blindness') ?? 'normal') === 'normal')>Normal</option>
                                <option value="abnormal" @selected(old('colour_blindness_status', $scr?->resolvedPanelStatus('colour_blindness')) === 'abnormal')>Abnormal</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="edit_colour_notes">Colour Notes</label></th>
                        <td colspan="3"><input id="edit_colour_notes" name="colour_blindness_notes" type="text" maxlength="255" value="{{ old('colour_blindness_notes', $scr?->colour_blindness_notes) }}"></td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    <div class="kv-action-bar">
        <button class="btn btn-primary btn-compact" type="submit">
            <i data-lucide="save" aria-hidden="true"></i> Save
        </button>
        <button class="btn btn-secondary btn-compact" type="button" data-cancel-screening-edit onclick="if(!document.getElementById('screening-edit-drawer')){window.history.back();}">
            <i data-lucide="x" aria-hidden="true"></i> Cancel
        </button>
    </div>
</form>
