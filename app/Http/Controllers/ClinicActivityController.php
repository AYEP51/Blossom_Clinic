<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Support\BmiCategory;
use App\Support\PrototypeHeight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClinicActivityController extends Controller
{
    public function latestVitals(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->role, ['patient', 'doctor', 'admin'], true), 403);
        abort_if($request->has('appointment_id'), 404);
        $selectedVisit = null;
        if ($request->filled('visit')) {
            $selectedVisit = \App\Support\RouteIdCipher::decode('appointments', (string) $request->query('visit'));
            abort_unless($selectedVisit !== null, 404);
        }
        $query = Appointment::with(['patient', 'screening'])->whereDate('appointment_date', today())
            ->where('appointment_status', '!=', 'cancelled');
        if ($selectedVisit) {
            $query->whereKey($selectedVisit);
        }
        if ($user->role === 'patient') {
            abort_unless($user->patient, 403);
            $query->where('patient_id', $user->patient->id)->orderByDesc('id');
        } elseif ($user->role === 'doctor') {
            abort_unless($user->doctor, 403);
            $query->where('doctor_id', $user->doctor->id)->orderByDesc('id');
            if (! $selectedVisit) {
                $query->where(fn ($visit) => $visit->whereNotNull('vitals_recorded_at')
                    ->orWhereNotNull('prototype_recorded_at'));
            }
        } else {
            $query->where(fn ($visit) => $visit->whereNotNull('vitals_recorded_at')
                ->orWhereNotNull('prototype_recorded_at'))->orderByDesc('id');
        }
        $appointment = $query->first();
        $station = DB::table('iot_stations')->find(1);
        $demoHeight = $station && $station->height_prototype_mode && $station->sensor_active
            && $station->last_sensor_seen_at
            && \Carbon\Carbon::parse($station->last_sensor_seen_at)->gt(now()->subSeconds(50))
                ? PrototypeHeight::demoCentimetres($station->live_height_cm) : null;
        if ($demoHeight !== null && $station->appointment_id) {
            $demoVisit = Appointment::with('patient')->find($station->appointment_id);
            if ($demoVisit?->appointment_date?->isToday()
                && (! $selectedVisit || $demoVisit->id === $selectedVisit)
                && ($user->role === 'admin'
                    || ($user->role === 'patient' && $demoVisit->patient_id === $user->patient?->id)
                    || ($user->role === 'doctor' && $demoVisit->doctor_id === $user->doctor?->id))) {
                $appointment = $demoVisit;
            } else {
                $demoHeight = null;
            }
        } else {
            $demoHeight = null;
        }
        return response()->json(['appointment' => $appointment ? [
            'id' => $appointment->id,
            'patient_name' => $user->role === 'patient' ? null : $appointment->patient->patient_name,
            'height_cm' => $appointment->height_cm === null ? null : (float) $appointment->height_cm,
            'height_source' => $appointment->height_source,
            'weight_kg' => $appointment->weight_kg === null ? null : (float) $appointment->weight_kg,
            'bmi' => $appointment->bmi === null ? null : (float) $appointment->bmi,
            'bmi_category' => $appointment->bmiCategory(),
            'temperature_c' => $appointment->screening?->temperature_c === null ? null : (float) $appointment->screening->temperature_c,
            'recorded_at' => $appointment->vitals_recorded_at?->toIso8601String(),
            'prototype_demo_height_cm' => $demoHeight ?? ($appointment->prototype_demo_height_cm === null ? null : (float) $appointment->prototype_demo_height_cm),
            'prototype_object_height_cm' => $appointment->prototype_object_height_cm === null ? null : (float) $appointment->prototype_object_height_cm,
            'prototype_recorded_at' => $appointment->prototype_recorded_at?->toIso8601String(),
        ] : null]);
    }

    public function index(Request $request)
    {
        $items = DB::table('clinic_notifications')->where('user_id', $request->user()->id);
        return response()->json([
            'items' => (clone $items)->orderByDesc('id')->limit(30)->get(),
            'unread' => (clone $items)->whereNull('read_at')->count(),
        ]);
    }

    public function read(Request $request)
    {
        DB::table('clinic_notifications')->where('user_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['ok' => true]);
    }

    public function vitals(Request $request)
    {
        $data = $request->validate([
            'qr_code' => ['required', 'string', 'max:42'],
            'height_cm' => ['required', 'numeric', 'between:50,230'],
            'weight_kg' => ['sometimes', 'nullable', 'numeric', 'between:2,350'],
            'station_id' => ['required', 'integer', 'in:1'],
        ]);

        return DB::transaction(function () use ($data) {
            $appointment = Appointment::whereHas('qrCode', fn ($query) => $query
                ->where('qr_code', strtoupper(trim($data['qr_code'])))
                ->where('status', 'checked_in'))->lockForUpdate()->firstOrFail();
            abort_unless($appointment->appointment_date->isToday()
                && in_array($appointment->queue?->queue_status, ['waiting', 'called', 'in_consultation'], true),
                409, 'An active checked-in visit is required.');

            $station = DB::table('iot_stations')->where('id', $data['station_id'])->lockForUpdate()->first();
            abort_unless($station && (int) $station->appointment_id === $appointment->id && $station->sensor_active,
                409, 'Activate sensors for this patient at the staff station first.');
            abort_if($station->height_prototype_mode, 409, 'Prototype object readings cannot be saved as patient measurements.');

            $height = (float) $data['height_cm'];
            $weight = isset($data['weight_kg']) ? (float) $data['weight_kg'] : null;
            $bmi = $weight === null ? null : round($weight / (($height / 100) ** 2), 2);
            $appointment->update([
                'height_cm' => $height, 'height_source' => 'measured',
                'weight_kg' => $weight, 'bmi' => $bmi,
                'prototype_object_height_cm' => null, 'prototype_demo_height_cm' => null,
                'prototype_recorded_at' => null,
                'vitals_recorded_at' => now(),
            ]);
            DB::table('iot_stations')->where('id', $data['station_id'])->update([
                'sensor_active' => false, 'status' => 'done',
                'measured_at' => now(), 'updated_at' => now(),
            ]);
            return response()->json([
                'message' => 'Measurements saved', 'appointment_id' => $appointment->id,
                'height_cm' => $height, 'weight_kg' => $weight, 'bmi' => $bmi,
                'bmi_category' => BmiCategory::classify($bmi),
            ]);
        });
    }

    public function prototypeHeight(Request $request)
    {
        $data = $request->validate([
            'qr_code' => ['required', 'string', 'max:42'],
            'object_height_cm' => ['required', 'numeric', 'between:1.5,25'],
            'object_weight_kg' => ['sometimes', 'nullable', 'numeric', 'between:0.005,20'],
            'station_id' => ['required', 'integer', 'in:1'],
        ]);

        return DB::transaction(function () use ($data) {
            $appointment = Appointment::whereHas('qrCode', fn ($query) => $query
                ->where('qr_code', strtoupper(trim($data['qr_code'])))
                ->where('status', 'checked_in'))->lockForUpdate()->firstOrFail();
            abort_unless($appointment->appointment_date->isToday()
                && in_array($appointment->queue?->queue_status, ['waiting', 'called', 'in_consultation'], true),
                409, 'An active checked-in visit is required.');

            $station = DB::table('iot_stations')->where('id', $data['station_id'])->lockForUpdate()->first();
            abort_unless($station && (int) $station->appointment_id === $appointment->id
                && $station->sensor_active && $station->height_prototype_mode,
                409, 'Activate prototype height measurement after scanning this patient QR.');

            $objectHeight = round((float) $data['object_height_cm'], 1);
            $demoHeight = PrototypeHeight::demoCentimetres($objectHeight);
            abort_unless($demoHeight !== null, 422, 'Object height is outside the prototype range.');
            abort_if($appointment->height_source === 'measured', 409,
                'A measured patient height already exists for this visit.');

            $objectWeight = isset($data['object_weight_kg']) ? round((float) $data['object_weight_kg'], 3) : null;
            $demoWeight = $objectWeight !== null ? PrototypeHeight::demoKilograms($objectWeight) : null;
            $demoBmi = $demoWeight !== null ? round($demoWeight / (($demoHeight / 100) ** 2), 2) : null;

            $updates = [
                'height_cm' => $demoHeight,
                'height_source' => 'prototype_scaled',
                'prototype_object_height_cm' => $objectHeight,
                'prototype_demo_height_cm' => $demoHeight,
                'prototype_recorded_at' => now(),
                'vitals_recorded_at' => now(),
            ];
            if ($demoWeight !== null) {
                $updates['weight_kg'] = $demoWeight;
                $updates['bmi'] = $demoBmi;
            }
            $appointment->update($updates);
            DB::table('iot_stations')->where('id', $data['station_id'])->update([
                'sensor_active' => false, 'status' => 'done',
                'measured_at' => now(), 'updated_at' => now(),
            ]);
            return response()->json([
                'message' => $demoWeight !== null
                    ? 'Height, weight & BMI saved in the patient record.'
                    : 'Prototype height estimate saved in patient height with source label.',
                'appointment_id' => $appointment->id,
                'height_cm' => $demoHeight,
                'height_source' => 'prototype_scaled',
                'weight_kg' => $demoWeight,
                'bmi' => $demoBmi,
                'bmi_category' => BmiCategory::classify($demoBmi),
                'object_weight_kg' => $objectWeight,
                'prototype_object_height_cm' => $objectHeight,
                'prototype_demo_height_cm' => $demoHeight,
            ]);
        });
    }
}
