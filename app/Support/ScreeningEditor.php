<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentScreening;
use Illuminate\Http\Request;

class ScreeningEditor
{
    public static function saveFromRequest(Request $request, Appointment $appointment): AppointmentScreening
    {
        $isCheckup = $appointment->isMedicalCheckup();
        $rules = [
            'temperature_c' => ['required', 'numeric', 'between:30,45'],
            'temperature_status' => ['nullable', 'in:normal,abnormal'],
            'blood_pressure_systolic' => [$isCheckup ? 'required' : 'nullable', 'integer', 'between:50,260'],
            'blood_pressure_diastolic' => [$isCheckup ? 'required' : 'nullable', 'integer', 'between:30,180'],
            'vital_signs_status' => ['nullable', 'in:normal,abnormal'],
            'spo2_percent' => ['nullable', 'integer', 'between:50,100'],
            'heart_rate_bpm' => ['nullable', 'integer', 'between:30,220'],
            'pulse_bpm' => ['nullable', 'integer', 'between:30,220'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'bp_notes' => ['nullable', 'string', 'max:255'],
        ];

        if ($isCheckup) {
            $rules += [
                'blood_fbc_result' => ['required', 'string', 'max:120'],
                'blood_sugar_result' => ['nullable', 'string', 'max:120'],
                'blood_lipid_result' => ['required', 'string', 'max:120'],
                'blood_test_status' => ['nullable', 'in:normal,abnormal'],
                'blood_test_notes' => ['nullable', 'string', 'max:255'],
                'urine_test_result' => ['required', 'string', 'max:120'],
                'urine_test_status' => ['nullable', 'in:normal,abnormal'],
                'urine_test_notes' => ['nullable', 'string', 'max:255'],
                'eyes_test_left' => ['required', 'string', 'max:60'],
                'eyes_test_right' => ['required', 'string', 'max:60'],
                'eyes_test_status' => ['nullable', 'in:normal,abnormal'],
                'eyes_test_notes' => ['nullable', 'string', 'max:255'],
                'colour_blindness_result' => ['required', 'string', 'max:120'],
                'colour_blindness_status' => ['nullable', 'in:normal,abnormal'],
                'colour_blindness_notes' => ['nullable', 'string', 'max:255'],
            ];
        }

        $data = $request->validate($rules);
        $now = now();

        $payload = [
            'temperature_c' => $data['temperature_c'],
            'temperature_recorded_at' => $now,
            'spo2_percent' => $data['spo2_percent'] ?? null,
            'heart_rate_bpm' => $data['heart_rate_bpm'] ?? null,
            'pulse_bpm' => $data['pulse_bpm'] ?? null,
            'pain_score' => $data['pain_score'] ?? null,
            'bp_notes' => $data['bp_notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ];
        if (array_key_exists('temperature_status', $data)) {
            $payload['temperature_status'] = $data['temperature_status'] ?: null;
        }

        if (($data['blood_pressure_systolic'] ?? null) !== null && ($data['blood_pressure_diastolic'] ?? null) !== null) {
            $payload['bp_systolic'] = $data['blood_pressure_systolic'];
            $payload['bp_diastolic'] = $data['blood_pressure_diastolic'];
            $payload['bp_recorded_at'] = $now;
            if (array_key_exists('vital_signs_status', $data)) {
                $payload['vital_signs_status'] = $data['vital_signs_status'] ?: null;
            }
        }

        if ($isCheckup) {
            $payload += [
                'blood_fbc_result' => $data['blood_fbc_result'],
                'blood_sugar_result' => $data['blood_sugar_result'] ?? null,
                'blood_lipid_result' => $data['blood_lipid_result'],
                'blood_test_notes' => $data['blood_test_notes'] ?? null,
                'blood_test_recorded_at' => $now,
                'urine_result' => $data['urine_test_result'],
                'urine_notes' => $data['urine_test_notes'] ?? null,
                'urine_recorded_at' => $now,
                'eyes_left' => $data['eyes_test_left'],
                'eyes_right' => $data['eyes_test_right'],
                'eyes_notes' => $data['eyes_test_notes'] ?? null,
                'eyes_recorded_at' => $now,
                'colour_blindness_result' => $data['colour_blindness_result'],
                'colour_blindness_notes' => $data['colour_blindness_notes'] ?? null,
                'colour_blindness_recorded_at' => $now,
            ];
            foreach (['blood_test_status', 'urine_test_status', 'eyes_test_status', 'colour_blindness_status'] as $statusField) {
                if (array_key_exists($statusField, $data)) {
                    $payload[$statusField] = $data[$statusField] ?: null;
                }
            }
        }

        return AppointmentScreening::updateOrCreate(
            ['appointment_id' => $appointment->id],
            $payload
        );
    }
}
