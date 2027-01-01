<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentScreening;
use App\Models\User;
use App\Services\ClinicNoShowService;
use App\Services\ClinicStationMaintenance;
use App\Support\ClinicHours;
use App\Support\LocalCameraBridge;
use App\Support\PrototypeHeight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class StaffStationController extends Controller
{
    public function dashboard(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        LocalCameraBridge::ensureRunning($request);
        return view('staff.dashboard', ['cameraUrl' => config('services.iot_camera.preview_url')]);
    }

    public function status(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['staff', 'admin'], true), 403);
        app(ClinicNoShowService::class)->expireDue();
        if ($request->user()->role === 'staff') LocalCameraBridge::ensureRunning($request);
        $station = DB::table('iot_stations')->find(1);
        if (app(ClinicStationMaintenance::class)->resetPreviousDay($station)) {
            $station = DB::table('iot_stations')->find(1);
        }
        $klNow = ClinicHours::now();
        $todayDate = $klNow->toDateString();
        $operationsOpen = ClinicHours::isOperationsOpen();
        $isGraceWindow = ClinicHours::isGraceWindow();

        $todayBookings = $operationsOpen
            ? Appointment::with(['patient', 'doctor', 'payment', 'queue', 'screening', 'qrCode'])
                ->whereDate('appointment_date', $todayDate)
                ->where('appointment_status', '!=', 'cancelled')
                ->orderByDesc('appointment_time')
                ->orderByDesc('id')
                ->get()
                ->filter(function (Appointment $visit) use ($klNow, $isGraceWindow) {
                    $qStatus = $visit->queue?->queue_status;
                    if (in_array($qStatus, ['called', 'in_consultation', 'completed'], true)
                        || in_array($visit->appointment_status, ['in_consultation', 'payment_required', 'completed'], true)) {
                        return true;
                    }
                    if ($isGraceWindow && $visit->resolvedSlotWindow() !== '20:00-22:00') {
                        return false;
                    }
                    return $klNow->lt($visit->checkInDeadline()->addMinutes(30));
                })
                ->values()
            : collect();

        $appointment = ($operationsOpen && $station?->appointment_id)
            ? $todayBookings->firstWhere('id', (int) $station->appointment_id) : null;

        if ($station?->appointment_id && ! $appointment) {
            DB::table('iot_stations')->where('id', 1)->update([
                'appointment_id' => null,
                'sensor_active' => false,
                'qr_visible' => false,
                'status' => $station->camera_active ? 'ready' : ($station->status === 'paused' ? 'paused' : 'ready'),
                'updated_at' => now(),
            ]);
            $station = DB::table('iot_stations')->find(1);
        }

        $nowServing = $todayBookings->filter(fn ($visit) => $visit->queue?->called_at?->isToday()
            && in_array($visit->queue->queue_status, ['called', 'in_consultation'], true))
            ->sortByDesc(fn ($visit) => $visit->queue->called_at)->first()?->queue?->queue_number;
        $latestQueue = $todayBookings->filter(fn ($visit) => $visit->queue?->check_in_time?->isToday()
            && filled($visit->queue->queue_number))
            ->sortByDesc(fn ($visit) => $visit->queue->check_in_time)->first()?->queue?->queue_number;

        $previewPath = $this->previewFrameFilePath();
        $localFileFresh = is_file($previewPath) && (time() - (int) @filemtime($previewPath)) < 25;
        $cachedFrame = $localFileFresh ? null : Cache::get('iot_station_1_preview_frame');
        $cachedFresh = is_array($cachedFrame)
            && ! empty($cachedFrame['b64'])
            && isset($cachedFrame['at'])
            && (now()->timestamp - (int) $cachedFrame['at']) < 25;
        $dbFrameFresh = ! $localFileFresh && ! $cachedFresh
            && ! empty($station->preview_frame_base64)
            && ! empty($station->preview_frame_at)
            && \Carbon\Carbon::parse($station->preview_frame_at)->gt(now()->subSeconds(25));
        $cloudFrameAvailable = $localFileFresh || $cachedFresh || $dbFrameFresh;

        $cameraSeenFresh = $station->last_camera_seen_at && \Carbon\Carbon::parse($station->last_camera_seen_at)->gt(now()->subSeconds(90));
        $liveStreamUrl = $cameraSeenFresh ? $this->sanitizeLiveStreamUrl($station->live_stream_url ?? null) : null;

        return response()->json([
            'status' => $station->status,
            'operations_open' => $operationsOpen,
            'grace_window' => $isGraceWindow,
            'camera_active' => (bool) $station->camera_active,
            'sensor_active' => (bool) $station->sensor_active,
            'camera_online' => $localFileFresh || $cachedFresh || $cameraSeenFresh,
            'cloud_frame_available' => $cloudFrameAvailable,
            'live_stream_url' => $liveStreamUrl,
            'sensor_online' => $station->last_sensor_seen_at && \Carbon\Carbon::parse($station->last_sensor_seen_at)->gt(now()->subSeconds(50)),
            'height_calibrated' => (bool) $station->height_calibrated,
            'height_prototype_mode' => (bool) $station->height_prototype_mode,
            'qr_visible' => (bool) $station->qr_visible,
            'weight_connected' => (bool) $station->weight_connected,
            'weight_calibrated' => (bool) $station->weight_calibrated,
            'live_height_cm' => $station->live_height_cm,
            'prototype_demo_height_cm' => $station->height_prototype_mode && $station->last_sensor_seen_at
                && \Carbon\Carbon::parse($station->last_sensor_seen_at)->gt(now()->subSeconds(50))
                    ? PrototypeHeight::demoCentimetres($station->live_height_cm) : null,
            'prototype_demo_weight_kg' => $station->height_prototype_mode && $station->weight_connected && $station->last_sensor_seen_at
                && \Carbon\Carbon::parse($station->last_sensor_seen_at)->gt(now()->subSeconds(50))
                    ? PrototypeHeight::demoKilograms($station->live_weight_kg) : null,
            'live_weight_kg' => $station->live_weight_kg,
            'now_serving' => $nowServing,
            'latest_queue_number' => $latestQueue,
            'slot_windows' => array_values(ClinicHours::slotWindowSummary($todayDate)),
            'today_bookings' => $todayBookings
                ->map(fn ($visit) => [
                    'appointment_id' => $visit->id,
                    'appointment_route_key' => $visit->getRouteKey(),
                    'service_type' => $visit->service_type ?? 'outpatient',
                    'service_type_label' => $visit->serviceTypeLabel(),
                    'queue' => $visit->queue?->queue_number,
                    'name' => $visit->patient?->patient_name ?? 'Patient unavailable',
                    'appointment_date' => $visit->appointment_date?->format('d M Y'),
                    'appointment_time' => $visit->appointment_time ? \Carbon\Carbon::parse($visit->appointment_time)->format('h:i A') : null,
                    'slot_window' => $visit->resolvedSlotWindow(),
                    'slot_short' => ClinicHours::shortLabel($visit->resolvedSlotWindow() ?? ''),
                    'slot' => $visit->slotWindowLabel(),
                    'date_time_label' => ($visit->appointment_date?->format('d M Y') ?? '') . ' · ' . $visit->slotWindowLabel(),
                    'arrived_at' => $visit->queue?->check_in_time?->format('h:i A'),
                    'height_cm' => $visit->height_cm,
                    'height_source' => $visit->height_source,
                    'prototype_demo_height_cm' => $visit->prototype_demo_height_cm,
                    'weight_kg' => $visit->weight_kg,
                    'bmi' => $visit->bmi,
                    'bmi_category' => $visit->bmiCategory(),
                    'screening' => $visit->screening?->clinicalSummary(),
                    'scan_status' => $visit->missed_check_in_at ? 'Cancelled · missed check-in' : ($visit->appointment_status === 'cancelled' ? 'Cancelled' : ($visit->queue?->check_in_time ? 'QR scanned' : 'Awaiting QR')),
                    'sensor_status' => $visit->vitals_recorded_at ? ($visit->weight_kg !== null ? 'Height, weight & BMI saved' : 'Height saved') : 'Awaiting sensor',
                    'doctor_name' => $visit->doctor?->doctor_name,
                    'room' => $visit->queue?->room ?? $visit->doctor?->room,
                    'queue_status' => $visit->queue?->queue_status,
                    'care_status' => $visit->careStatus(),
                    'payment_status' => $visit->payment?->payment_status,
                    'completed_at' => $visit->queue?->completed_at?->format('h:i A'),
                    'can_resume' => $operationsOpen
                        && $visit->queue?->check_in_time?->isToday()
                        && in_array($visit->queue?->queue_status, ['waiting', 'called'], true)
                        && $visit->height_cm === null && ! $station->appointment_id,
                    'can_select' => $operationsOpen
                        && ($visit->queue?->check_in_time !== null || $visit->qrCode?->status === 'checked_in')
                        && $visit->appointment_status !== 'cancelled',
                    'can_edit_page' => $operationsOpen
                        && $visit->appointment_status !== 'cancelled'
                        && ($visit->queue?->check_in_time !== null || $visit->qrCode?->status === 'checked_in'),
                ])->values(),
            'patient' => $appointment ? $this->patientStationPayload($appointment) : null,
        ]);
    }

    public function activate(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        return DB::transaction(function () {
            $station = DB::table('iot_stations')->lockForUpdate()->find(1);
            abort_unless($station->height_calibrated || $station->height_prototype_mode, 409,
                'Calibrate the height sensor before recording a real patient.');
            $appointment = $station?->appointment_id ? Appointment::with('queue')->find($station->appointment_id) : null;
            abort_unless($appointment && $appointment->appointment_date->isToday()
                && in_array($appointment->queue?->queue_status, ['waiting', 'called', 'in_consultation'], true), 409,
                'Scan an active booking QR before starting the sensors.');
            DB::table('iot_stations')->where('id', 1)->update([
                'sensor_active' => true, 'status' => 'measuring', 'updated_at' => now(),
            ]);
            return response()->json(['message' => 'Sensors activated. Ask the patient to step away, then stand under the height sensor. Use the scale too when it is installed.']);
        });
    }

    public function replayMeasurement(Request $request)
    {
        $data = $request->validate([
            'station_id' => ['required', 'integer', 'in:1'],
            'qr_code' => ['required', 'string', 'max:42'],
        ]);
        $qrValue = strtoupper(trim($data['qr_code']));
        return DB::transaction(function () use ($data, $qrValue) {
            $station = DB::table('iot_stations')->where('id', $data['station_id'])->lockForUpdate()->first();
            $appointment = Appointment::with(['qrCode', 'queue'])
                ->whereHas('qrCode', fn ($query) => $query->where('qr_code', $qrValue)->where('status', 'checked_in'))
                ->lockForUpdate()
                ->first();

            abort_unless($appointment && $appointment->appointment_date->isToday()
                && $appointment->queue?->check_in_time?->isToday()
                && in_array($appointment->queue?->queue_status, ['waiting', 'called', 'in_consultation'], true)
                && $appointment->height_cm === null, 409,
                'Offline measurement does not match an active checked-in visit.');

            abort_if($station && $station->appointment_id && (int) $station->appointment_id !== $appointment->id
                && in_array($station->status, ['measuring'], true), 409,
                'Another patient is currently being measured at the station.');

            DB::table('iot_stations')->where('id', $data['station_id'])->update([
                'appointment_id' => $appointment->id,
                'sensor_active' => true,
                'camera_active' => false,
                'qr_visible' => false,
                'status' => 'measuring',
                'scanned_at' => $appointment->queue->check_in_time,
                'updated_at' => now(),
            ]);
            return response()->json([
                'message' => 'Queued measurement may now sync.',
                'appointment_id' => $appointment->id,
            ]);
        });
    }

    private function resolveStaffAppointmentId(Request $request): int
    {
        if ($request->filled('appointment_route_key')) {
            $decoded = \App\Support\RouteIdCipher::decode('appointments', (string) $request->input('appointment_route_key'));
            abort_unless($decoded !== null, 404, 'Appointment not found.');
            return $decoded;
        }
        $data = $request->validate(['appointment_id' => ['required', 'integer', 'exists:appointments,id']]);
        return (int) $data['appointment_id'];
    }

    private function patientStationPayload(Appointment $appointment): array
    {
        return [
            'name' => $appointment->patient?->patient_name ?? 'Patient unavailable',
            'appointment_id' => $appointment->id,
            'appointment_route_key' => $appointment->getRouteKey(),
            'service_type' => $appointment->service_type ?? 'outpatient',
            'service_type_label' => $appointment->serviceTypeLabel(),
            'appointment_date' => $appointment->appointment_date?->format('d M Y'),
            'appointment_time' => $appointment->appointment_time ? \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') : null,
            'slot_label' => $appointment->slotWindowLabel(),
            'date_time_label' => ($appointment->appointment_date?->format('d M Y') ?? '') . ' · ' . $appointment->slotWindowLabel(),
            'queue_number' => $appointment->queue?->queue_number,
            'height_cm' => $appointment->height_cm,
            'height_source' => $appointment->height_source,
            'prototype_demo_height_cm' => $appointment->prototype_demo_height_cm,
            'weight_kg' => $appointment->weight_kg,
            'bmi' => $appointment->bmi,
            'bmi_category' => $appointment->bmiCategory(),
            'screening' => $appointment->screening?->clinicalSummary(),
        ];
    }

    public function resume(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $appointmentId = $this->resolveStaffAppointmentId($request);
        return DB::transaction(function () use ($appointmentId) {
            $station = DB::table('iot_stations')->where('id', 1)->lockForUpdate()->first();
            abort_if($station->appointment_id && in_array($station->status, ['scanned', 'measuring'], true), 409,
                'Finish or reset the current patient first.');
            $appointment = Appointment::with(['queue', 'qrCode'])->whereKey($appointmentId)->lockForUpdate()->first();
            abort_unless($appointment && $appointment->appointment_date->isToday()
                && $appointment->qrCode?->status === 'checked_in'
                && $appointment->queue?->check_in_time?->isToday()
                && in_array($appointment->queue?->queue_status, ['waiting', 'called'], true)
                && $appointment->height_cm === null, 409,
                'Only a checked-in patient awaiting measurement can be resumed.');
            DB::table('iot_stations')->where('id', 1)->update([
                'appointment_id' => $appointment->id, 'sensor_active' => false,
                'status' => 'scanned', 'camera_active' => false, 'qr_visible' => false,
                'scanned_at' => $appointment->queue->check_in_time,
                'measured_at' => null, 'updated_at' => now(),
            ]);
            return response()->json(['message' => 'Patient selected. Press Activate sensors to measure height.']);
        });
    }

    public function selectPatient(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        abort_unless(ClinicHours::isOperationsOpen(), 409, 'Clinic operations are closed (10:30 PM – 8:00 AM). Operations resume at 8:00 AM.');
        $appointmentId = $this->resolveStaffAppointmentId($request);

        return DB::transaction(function () use ($appointmentId) {
            $klNow = ClinicHours::now();
            $station = DB::table('iot_stations')->where('id', 1)->lockForUpdate()->first();
            $appointment = Appointment::with(['patient', 'queue', 'qrCode', 'screening'])->whereKey($appointmentId)->lockForUpdate()->first();
            abort_unless($appointment && $appointment->appointment_date->toDateString() === $klNow->toDateString()
                && ($appointment->queue?->check_in_time !== null || $appointment->qrCode?->status === 'checked_in')
                && $appointment->appointment_status !== 'cancelled', 409,
                'Only checked-in patients for today can be loaded into screening.');

            $isActiveOrCompletedToday = in_array($appointment->queue?->queue_status, ['called', 'in_consultation', 'completed'], true)
                || in_array($appointment->appointment_status, ['in_consultation', 'payment_required', 'completed'], true);
            if (! $isActiveOrCompletedToday && $klNow->gte($appointment->checkInDeadline()->addMinutes(30))) {
                abort(409, 'This visit slot has ended (30 min past close). Editing is closed for expired slots.');
            }

            if (ClinicHours::isGraceWindow() && ! $isActiveOrCompletedToday) {
                abort_unless($appointment->resolvedSlotWindow() === '20:00-22:00', 409,
                    'After 10:00 PM, only 8:00 PM – 10:00 PM slot patients may be completed.');
            }

            // Keep live camera state untouched so preview stays smooth while editing/screening.
            DB::table('iot_stations')->where('id', 1)->update([
                'appointment_id' => $appointment->id,
                'sensor_active' => false,
                'camera_active' => (bool) ($station->camera_active ?? false),
                'qr_visible' => false,
                'status' => $appointment->height_cm !== null ? 'done' : 'scanned',
                'scanned_at' => $appointment->queue?->check_in_time ?? $appointment->qrCode?->scanned_at ?? now(),
                'measured_at' => $appointment->vitals_recorded_at,
                'updated_at' => now(),
            ]);

            return response()->json([
                'message' => 'Patient loaded for screening station.',
                'appointment_id' => $appointment->id,
                'patient' => $this->patientStationPayload($appointment),
            ]);
        });
    }

    public function saveScreeningStep(Request $request, Appointment $appointment, string $step)
    {
        abort_unless($request->user()->role === 'staff', 403);
        abort_unless(ClinicHours::isOperationsOpen(), 409, 'Clinic operations are closed (10:30 PM – 8:00 AM). Operations resume at 8:00 AM.');
        $klNow = ClinicHours::now();
        $isActiveOrCompletedToday = in_array($appointment->queue?->queue_status, ['called', 'in_consultation', 'completed'], true)
            || in_array($appointment->appointment_status, ['in_consultation', 'payment_required', 'completed'], true);
        abort_unless($appointment->appointment_date->toDateString() === $klNow->toDateString() && $appointment->appointment_status !== 'cancelled', 409, 'Cannot edit screening for a past or cancelled visit.');
        abort_if(! $isActiveOrCompletedToday && $klNow->gte($appointment->checkInDeadline()->addMinutes(30)), 409, 'This visit slot has ended. Editing is closed.');

        $allowedSteps = $appointment->isMedicalCheckup()
            ? ['vital_signs', 'temperature', 'blood_test', 'blood_pressure', 'urine_test', 'eye_test', 'eyes_test', 'colour_blindness']
            : ['vital_signs', 'temperature'];

        abort_unless(in_array($step, $allowedSteps, true), 422, 'This screening step is not applicable to '.$appointment->serviceTypeLabel().'.');

        $payload = match ($step) {
            'vital_signs' => (function () use ($request, $appointment) {
                $isCheckup = $appointment->isMedicalCheckup();
                $data = $request->validate([
                    'temperature_c' => ['required', 'numeric', 'between:30,45'],
                    'temperature_status' => ['nullable', 'in:normal,abnormal'],
                    'blood_pressure_systolic' => [$isCheckup ? 'required' : 'nullable', 'integer', 'between:50,260'],
                    'blood_pressure_diastolic' => [$isCheckup ? 'required' : 'nullable', 'integer', 'between:30,180'],
                    'spo2_percent' => ['nullable', 'integer', 'between:50,100'],
                    'heart_rate_bpm' => ['nullable', 'integer', 'between:30,220'],
                    'pulse_bpm' => ['nullable', 'integer', 'between:30,220'],
                    'pain_score' => ['nullable', 'integer', 'between:0,10'],
                    'bp_notes' => ['nullable', 'string', 'max:255'],
                    'vital_signs_status' => ['nullable', 'in:normal,abnormal'],
                ]);

                $result = [
                    'temperature_c' => $data['temperature_c'],
                    'temperature_recorded_at' => now(),
                    'temperature_status' => $data['temperature_status'] ?? null,
                    'spo2_percent' => $data['spo2_percent'] ?? null,
                    'heart_rate_bpm' => $data['heart_rate_bpm'] ?? null,
                    'pulse_bpm' => $data['pulse_bpm'] ?? null,
                    'pain_score' => $data['pain_score'] ?? null,
                    'bp_notes' => $data['bp_notes'] ?? null,
                    'vital_signs_status' => $data['vital_signs_status'] ?? null,
                ];
                if (isset($data['blood_pressure_systolic'], $data['blood_pressure_diastolic'])) {
                    $result['bp_systolic'] = $data['blood_pressure_systolic'];
                    $result['bp_diastolic'] = $data['blood_pressure_diastolic'];
                    $result['bp_recorded_at'] = now();
                }

                return $result;
            })(),
            'eye_test' => (function () use ($request) {
                $data = $request->validate([
                    'eyes_test_left' => ['required', 'string', 'max:60'],
                    'eyes_test_right' => ['required', 'string', 'max:60'],
                    'eyes_test_notes' => ['nullable', 'string', 'max:255'],
                    'eyes_test_status' => ['nullable', 'in:normal,abnormal'],
                    'colour_blindness_result' => ['required', 'string', 'max:120'],
                    'colour_blindness_notes' => ['nullable', 'string', 'max:255'],
                    'colour_blindness_status' => ['nullable', 'in:normal,abnormal'],
                ]);

                return [
                    'eyes_left' => $data['eyes_test_left'],
                    'eyes_right' => $data['eyes_test_right'],
                    'eyes_notes' => $data['eyes_test_notes'] ?? null,
                    'eyes_test_status' => $data['eyes_test_status'] ?? null,
                    'eyes_recorded_at' => now(),
                    'colour_blindness_result' => $data['colour_blindness_result'],
                    'colour_blindness_notes' => $data['colour_blindness_notes'] ?? null,
                    'colour_blindness_status' => $data['colour_blindness_status'] ?? null,
                    'colour_blindness_recorded_at' => now(),
                ];
            })(),
            'temperature' => (function () use ($request) {
                $data = $request->validate([
                    'temperature_c' => ['required', 'numeric', 'between:30,45'],
                    'temperature_status' => ['nullable', 'in:normal,abnormal'],
                    'spo2_percent' => ['nullable', 'integer', 'between:50,100'],
                    'heart_rate_bpm' => ['nullable', 'integer', 'between:30,220'],
                    'pain_score' => ['nullable', 'integer', 'between:0,10'],
                ]);

                $result = [
                    'temperature_c' => $data['temperature_c'],
                    'temperature_recorded_at' => now(),
                ];
                if (array_key_exists('temperature_status', $data)) {
                    $result['temperature_status'] = $data['temperature_status'] ?: null;
                }
                foreach (['spo2_percent', 'heart_rate_bpm', 'pain_score'] as $vitalKey) {
                    if (array_key_exists($vitalKey, $data) && $data[$vitalKey] !== null) {
                        $result[$vitalKey] = $data[$vitalKey];
                    }
                }

                return $result;
            })(),
            'blood_test' => (function () use ($request) {
                $data = $request->validate([
                    'blood_fbc_result' => ['required', 'string', 'max:120'],
                    'blood_sugar_result' => ['nullable', 'string', 'max:120'],
                    'blood_lipid_result' => ['required', 'string', 'max:120'],
                    'blood_test_status' => ['nullable', 'in:normal,abnormal'],
                    'blood_test_notes' => ['nullable', 'string', 'max:255'],
                ]);

                return [
                    'blood_fbc_result' => $data['blood_fbc_result'],
                    'blood_sugar_result' => $data['blood_sugar_result'] ?? null,
                    'blood_lipid_result' => $data['blood_lipid_result'],
                    'blood_test_status' => $data['blood_test_status'] ?? null,
                    'blood_test_notes' => $data['blood_test_notes'] ?? null,
                    'blood_test_recorded_at' => now(),
                ];
            })(),
            'blood_pressure' => (function () use ($request) {
                $data = $request->validate([
                    'blood_pressure_systolic' => ['required_without:bp_systolic', 'integer', 'between:50,260'],
                    'bp_systolic' => ['required_without:blood_pressure_systolic', 'integer', 'between:50,260'],
                    'blood_pressure_diastolic' => ['required_without:bp_diastolic', 'integer', 'between:30,180'],
                    'bp_diastolic' => ['required_without:blood_pressure_diastolic', 'integer', 'between:30,180'],
                    'spo2_percent' => ['nullable', 'integer', 'between:50,100'],
                    'heart_rate_bpm' => ['nullable', 'integer', 'between:30,220'],
                    'pulse_bpm' => ['nullable', 'integer', 'between:30,220'],
                    'pain_score' => ['nullable', 'integer', 'between:0,10'],
                    'bp_notes' => ['nullable', 'string', 'max:255'],
                    'vital_signs_status' => ['nullable', 'in:normal,abnormal'],
                ]);

                return [
                    'bp_systolic' => $data['bp_systolic'] ?? $data['blood_pressure_systolic'],
                    'bp_diastolic' => $data['bp_diastolic'] ?? $data['blood_pressure_diastolic'],
                    'spo2_percent' => $data['spo2_percent'] ?? null,
                    'heart_rate_bpm' => $data['heart_rate_bpm'] ?? null,
                    'pulse_bpm' => $data['pulse_bpm'] ?? null,
                    'pain_score' => $data['pain_score'] ?? null,
                    'bp_notes' => $data['bp_notes'] ?? null,
                    'vital_signs_status' => $data['vital_signs_status'] ?? null,
                    'bp_recorded_at' => now(),
                ];
            })(),
            'urine_test' => (function () use ($request) {
                $data = $request->validate([
                    'urine_test_result' => ['required_without:urine_result', 'string', 'max:120'],
                    'urine_result' => ['required_without:urine_test_result', 'string', 'max:120'],
                    'urine_test_notes' => ['nullable', 'string', 'max:255'],
                    'urine_notes' => ['nullable', 'string', 'max:255'],
                    'urine_test_status' => ['nullable', 'in:normal,abnormal'],
                ]);

                return [
                    'urine_result' => $data['urine_result'] ?? $data['urine_test_result'],
                    'urine_notes' => $data['urine_notes'] ?? $data['urine_test_notes'] ?? null,
                    'urine_test_status' => $data['urine_test_status'] ?? null,
                    'urine_recorded_at' => now(),
                ];
            })(),
            'eyes_test' => (function () use ($request) {
                $data = $request->validate([
                    'eyes_test_left' => ['required_without:eyes_left', 'string', 'max:60'],
                    'eyes_left' => ['required_without:eyes_test_left', 'string', 'max:60'],
                    'eyes_test_right' => ['required_without:eyes_right', 'string', 'max:60'],
                    'eyes_right' => ['required_without:eyes_test_right', 'string', 'max:60'],
                    'eyes_test_notes' => ['nullable', 'string', 'max:255'],
                    'eyes_notes' => ['nullable', 'string', 'max:255'],
                    'eyes_test_status' => ['nullable', 'in:normal,abnormal'],
                ]);

                return [
                    'eyes_left' => $data['eyes_left'] ?? $data['eyes_test_left'],
                    'eyes_right' => $data['eyes_right'] ?? $data['eyes_test_right'],
                    'eyes_notes' => $data['eyes_notes'] ?? $data['eyes_test_notes'] ?? null,
                    'eyes_test_status' => $data['eyes_test_status'] ?? null,
                    'eyes_recorded_at' => now(),
                ];
            })(),
            'colour_blindness' => [
                'colour_blindness_result' => $request->validate(['colour_blindness_result' => ['required', 'string', 'max:120']])['colour_blindness_result'],
                'colour_blindness_notes' => $request->validate(['colour_blindness_notes' => ['nullable', 'string', 'max:255']])['colour_blindness_notes'] ?? null,
                'colour_blindness_status' => $request->validate(['colour_blindness_status' => ['nullable', 'in:normal,abnormal']])['colour_blindness_status'] ?? null,
                'colour_blindness_recorded_at' => now(),
            ],
        };

        $payload['recorded_by'] = $request->user()->id;

        $screening = AppointmentScreening::updateOrCreate(
            ['appointment_id' => $appointment->id],
            $payload
        );

        return response()->json([
            'message' => ucfirst(str_replace('_', ' ', $step)).' marked Done & synced to Patient Care Journey.',
            'step' => $step,
            'screening' => $screening->fresh()->clinicalSummary(),
        ]);
    }

    public function saveVitalSigns(Request $request, Appointment $appointment)
    {
        abort_unless($request->user()->role === 'staff', 403);
        abort_unless(ClinicHours::isOperationsOpen(), 409, 'Clinic operations are closed (10:30 PM – 8:00 AM). Operations resume at 8:00 AM.');
        $klNow = ClinicHours::now();
        $isActiveOrCompletedToday = in_array($appointment->queue?->queue_status, ['called', 'in_consultation', 'completed'], true)
            || in_array($appointment->appointment_status, ['in_consultation', 'payment_required', 'completed'], true);
        abort_unless($appointment->appointment_date->toDateString() === $klNow->toDateString() && $appointment->appointment_status !== 'cancelled', 409, 'Cannot edit screening for a past or cancelled visit.');
        abort_if(! $isActiveOrCompletedToday && $klNow->gte($appointment->checkInDeadline()->addMinutes(30)), 409, 'This visit slot has ended. Editing is closed.');

        $existing = $appointment->screening;

        $rules = [
            'temperature_c' => ['required', 'numeric', 'between:30,45'],
            'temperature_status' => ['nullable', 'in:normal,abnormal'],
            'blood_pressure_systolic' => [$appointment->isMedicalCheckup() ? 'required' : 'nullable', 'integer', 'between:50,260'],
            'blood_pressure_diastolic' => [$appointment->isMedicalCheckup() ? 'required' : 'nullable', 'integer', 'between:30,180'],
            'vital_signs_status' => ['nullable', 'in:normal,abnormal'],
            'spo2_percent' => ['nullable', 'integer', 'between:50,100'],
            'heart_rate_bpm' => ['nullable', 'integer', 'between:30,220'],
            'pulse_bpm' => ['nullable', 'integer', 'between:30,220'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'bp_notes' => ['nullable', 'string', 'max:255'],
        ];
        if ($appointment->isMedicalCheckup()) {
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
            'spo2_percent' => $request->has('spo2_percent') ? ($data['spo2_percent'] ?? null) : $existing?->spo2_percent,
            'heart_rate_bpm' => $request->has('heart_rate_bpm') ? ($data['heart_rate_bpm'] ?? null) : $existing?->heart_rate_bpm,
            'pulse_bpm' => $request->has('pulse_bpm') ? ($data['pulse_bpm'] ?? null) : $existing?->pulse_bpm,
            'pain_score' => $request->has('pain_score') ? ($data['pain_score'] ?? null) : $existing?->pain_score,
            'recorded_by' => $request->user()->id,
        ];
        if (array_key_exists('temperature_status', $data)) {
            $payload['temperature_status'] = $data['temperature_status'] ?: $existing?->temperature_status;
        }

        if (($data['blood_pressure_systolic'] ?? null) !== null && ($data['blood_pressure_diastolic'] ?? null) !== null) {
            $payload['bp_systolic'] = $data['blood_pressure_systolic'];
            $payload['bp_diastolic'] = $data['blood_pressure_diastolic'];
            $payload['bp_notes'] = $request->has('bp_notes') ? ($data['bp_notes'] ?? null) : $existing?->bp_notes;
            $payload['bp_recorded_at'] = $now;
            if (array_key_exists('vital_signs_status', $data)) {
                $payload['vital_signs_status'] = $data['vital_signs_status'] ?: $existing?->vital_signs_status;
            }
        } elseif (! empty($data['bp_notes'])) {
            $payload['bp_notes'] = $data['bp_notes'];
        }

        if ($appointment->isMedicalCheckup()) {
            $payload += [
                'blood_fbc_result' => $data['blood_fbc_result'],
                'blood_sugar_result' => $request->has('blood_sugar_result') ? ($data['blood_sugar_result'] ?? null) : $existing?->blood_sugar_result,
                'blood_lipid_result' => $data['blood_lipid_result'],
                'blood_test_notes' => $request->has('blood_test_notes') ? ($data['blood_test_notes'] ?? null) : $existing?->blood_test_notes,
                'blood_test_recorded_at' => $now,
                'urine_result' => $data['urine_test_result'],
                'urine_notes' => $request->has('urine_test_notes') ? ($data['urine_test_notes'] ?? null) : $existing?->urine_notes,
                'urine_recorded_at' => $now,
                'eyes_left' => $data['eyes_test_left'],
                'eyes_right' => $data['eyes_test_right'],
                'eyes_notes' => $request->has('eyes_test_notes') ? ($data['eyes_test_notes'] ?? null) : $existing?->eyes_notes,
                'eyes_recorded_at' => $now,
                'colour_blindness_result' => $data['colour_blindness_result'],
                'colour_blindness_notes' => $request->has('colour_blindness_notes') ? ($data['colour_blindness_notes'] ?? null) : $existing?->colour_blindness_notes,
                'colour_blindness_recorded_at' => $now,
            ];
            foreach (['blood_test_status', 'urine_test_status', 'eyes_test_status', 'colour_blindness_status'] as $statusField) {
                if (array_key_exists($statusField, $data)) {
                    $payload[$statusField] = $data[$statusField] ?: $existing?->{$statusField};
                }
            }
        }

        $screening = AppointmentScreening::updateOrCreate(
            ['appointment_id' => $appointment->id],
            $payload
        );

        return response()->json([
            'message' => 'All Vital Signs saved cleanly for ' . ($appointment->patient?->patient_name ?? 'patient') . '.',
            'screening' => $screening->fresh()->clinicalSummary(),
        ]);
    }

    public function reset(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        DB::table('iot_stations')->where('id', 1)->update([
            'appointment_id' => null, 'sensor_active' => false, 'camera_active' => false, 'status' => 'ready',
            'qr_visible' => false, 'scanned_at' => null, 'measured_at' => null, 'updated_at' => now(),
        ]);
        return response()->json(['message' => 'Station ready for the next patient.']);
    }

    public function deviceStatus()
    {
        $station = DB::table('iot_stations')->find(1);
        if (app(ClinicStationMaintenance::class)->resetPreviousDay($station)) {
            $station = DB::table('iot_stations')->find(1);
        }
        $appointment = $station?->sensor_active && $station->appointment_id
            ? Appointment::with('qrCode')->find($station->appointment_id) : null;
        return response()->json([
            'status' => $station->status,
            'camera_active' => (bool) $station->camera_active,
            'sensor_active' => (bool) $station->sensor_active,
            'height_prototype_mode' => (bool) $station->height_prototype_mode,
            'qr_code' => $appointment?->qrCode?->qr_code,
            'appointment_id' => $appointment?->id,
        ]);
    }

    private function sanitizeLiveStreamUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > 512) {
            return null;
        }
        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        if ($scheme !== 'https' || $path !== '/preview') {
            return null;
        }
        if (! preg_match('/^([a-z0-9]+(?:-[a-z0-9]+){2,})\.trycloudflare\.com$/i', $host, $match)) {
            return null;
        }
        $reserved = ['api', 'www', 'update', 'dash', 'developers', 'blog', 'support', 'status', 'cdn', 'argotunnel'];
        if (in_array(strtolower($match[1]), $reserved, true)) {
            return null;
        }

        return $trimmed;
    }

    public function heartbeat(Request $request)
    {
        $values = $request->validate([
            'camera' => ['sometimes', 'boolean'], 'sensor' => ['sometimes', 'boolean'],
            'height_calibrated' => ['sometimes', 'boolean'],
            'weight_connected' => ['sometimes', 'boolean'],
            'weight_calibrated' => ['sometimes', 'boolean'],
            'height_prototype_mode' => ['sometimes', 'boolean'],
            'qr_visible' => ['sometimes', 'boolean'],
            'live_height_cm' => ['sometimes', 'nullable', 'numeric', 'between:2,230'],
            'live_weight_kg' => ['sometimes', 'nullable', 'numeric', 'between:0,350'],
            'live_stream_url' => ['sometimes', 'nullable', 'string', 'max:512'],
        ]);
        $update = ['updated_at' => now()];
        if ($values['camera'] ?? false) $update['last_camera_seen_at'] = now();
        if (array_key_exists('qr_visible', $values)) $update['qr_visible'] = $values['qr_visible'];
        if (array_key_exists('live_stream_url', $values)) {
            $update['live_stream_url'] = $this->sanitizeLiveStreamUrl($values['live_stream_url']);
        }
        if ($values['sensor'] ?? false) $update['last_sensor_seen_at'] = now();
        if ($values['sensor'] ?? false) {
            foreach (['height_calibrated', 'height_prototype_mode', 'weight_connected', 'weight_calibrated', 'live_height_cm', 'live_weight_kg'] as $key) {
                if (array_key_exists($key, $values)) $update[$key] = $values[$key];
            }
        }
        DB::table('iot_stations')->where('id', 1)->update($update);
        return response()->json(['ok' => true]);
    }

    public function staffAccounts(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $search = trim((string) $request->query('search'));
        $sort = $request->query('sort', 'id');

        $query = User::where('role', 'staff');
        \App\Support\ClinicSearch::apply($query, $search);

        if ($sort === 'name') {
            $query->orderBy('name');
        } elseif ($sort === 'latest') {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } else {
            $query->orderBy('id');
        }

        $staff = $query->get();
        $screenings = \App\Models\AppointmentScreening::with('appointment:id,service_type')
            ->get()
            ->groupBy('recorded_by');

        $staff = $staff->map(function (User $member) use ($screenings) {
            $rows = $screenings->get($member->id, collect());
            $member->screenings_recorded = $rows->count();
            $member->temperatures_recorded = $rows->filter(fn ($s) => $s->hasTemperature())->count();
            $member->checkups_screened = $rows->filter(fn ($s) => $s->appointment?->service_type === 'medical_checkup')->count();
            $member->last_screening_at = $rows->max('updated_at');
            return $member;
        });

        return view('admin.staff.index', [
            'staff' => $staff,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function createStaffForm(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        return view('admin.staff.create');
    }

    public function createStaff(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => ['required', ...\App\Support\ClinicInputRules::fullName()],
            'display_name' => \App\Support\ClinicInputRules::displayName(),
            'ic_number' => ['nullable', ...\App\Support\ClinicInputRules::myKad()],
            'phone_number' => ['nullable', ...\App\Support\ClinicInputRules::phone()],
            'gender' => ['nullable', \Illuminate\Validation\Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => \App\Support\ClinicInputRules::address(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'confirmed', \App\Support\ClinicInputRules::password()],
            'avatar_choice' => ['nullable', 'integer', 'between:1,6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ], \App\Support\ClinicInputRules::messages());
        $rawPassword = filled($data['password'] ?? null) ? $data['password'] : Str::password(16);
        $staff = User::create([
            'name' => $data['name'],
            'display_name' => filled($data['display_name'] ?? null) ? trim($data['display_name']) : null,
            'ic_number' => filled($data['ic_number'] ?? null) ? \App\Support\ClinicInputRules::formatMyKad($data['ic_number']) : null,
            'phone_number' => filled($data['phone_number'] ?? null) ? \App\Support\ClinicInputRules::formatPhone($data['phone_number']) : null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'address' => $data['address'] ?? null,
            'email' => strtolower($data['email']),
            'password' => Hash::make($rawPassword),
            'role' => 'staff',
            'avatar' => 'images/avatars/bloom-' . ($data['avatar_choice'] ?? 1) . '.svg',
        ]);
        if ($request->hasFile('avatar')) $staff->update(['avatar' => $this->storeAvatar($request, $staff)]);
        return redirect()->route('admin.staff.index')->with('status', 'Staff account created.');
    }

    private function previewFrameFilePath(): string
    {
        return storage_path('framework/cache/iot_station_1_preview.jpg');
    }

    public function uploadPreviewFrame(Request $request)
    {
        $contentType = strtolower((string) $request->header('Content-Type'));
        $isBinaryJpeg = str_starts_with($contentType, 'image/jpeg');
        $rawBase64 = null;

        if ($isBinaryJpeg) {
            $decoded = $request->getContent();
        } else {
            $data = $request->validate([
                'frame' => ['required', 'string', 'max:120000'],
            ]);
            $rawBase64 = $data['frame'];
            $decoded = base64_decode($rawBase64, true);
        }

        abort_unless(is_string($decoded) && strlen($decoded) >= 400 && strlen($decoded) <= 90000
            && substr($decoded, 0, 2) === "\xFF\xD8", 422, 'Invalid JPEG preview frame.');

        $path = $this->previewFrameFilePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $tmp = $path . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $decoded, LOCK_EX) !== false) {
            @rename($tmp, $path);
        } else {
            @unlink($tmp);
        }

        if (app()->runningUnitTests() || config('cache.default') !== 'database') {
            $rawBase64 ??= base64_encode($decoded);
            Cache::put('iot_station_1_preview_frame', [
                'b64' => $rawBase64,
                'at' => now()->timestamp,
            ], 30);
        }

        if (app()->runningUnitTests() || Cache::add('iot_station_1_preview_db_sync', 1, 4)) {
            $rawBase64 ??= base64_encode($decoded);
            DB::table('iot_stations')->where('id', 1)->update([
                'preview_frame_base64' => $rawBase64,
                'preview_frame_at' => now(),
                'last_camera_seen_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function cameraFrame(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $bytes = null;
        $path = $this->previewFrameFilePath();

        if (is_file($path) && (time() - (int) @filemtime($path)) < 25) {
            $content = @file_get_contents($path);
            if (is_string($content) && strlen($content) >= 400) {
                $bytes = $content;
            }
        }

        if ($bytes === null) {
            $cached = Cache::get('iot_station_1_preview_frame');
            $rawBase64 = null;
            if (is_array($cached) && ! empty($cached['b64']) && isset($cached['at'])
                && (now()->timestamp - (int) $cached['at']) < 25) {
                $rawBase64 = $cached['b64'];
            } else {
                $station = DB::table('iot_stations')->where('id', 1)->first(['preview_frame_base64', 'preview_frame_at']);
                if ($station && ! empty($station->preview_frame_base64) && ! empty($station->preview_frame_at)
                    && \Carbon\Carbon::parse($station->preview_frame_at)->gt(now()->subSeconds(25))) {
                    $rawBase64 = $station->preview_frame_base64;
                }
            }

            if ($rawBase64) {
                $decoded = base64_decode($rawBase64, true);
                if (is_string($decoded) && $decoded !== '') {
                    $bytes = $decoded;
                }
            }
        }

        if ($bytes === null || $bytes === '') {
            return response('', 204)->header('Cache-Control', 'no-store, no-cache');
        }

        $etag = '"' . md5($bytes) . '"';
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'no-cache, must-revalidate',
            ]);
        }

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'ETag' => $etag,
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function startCamera(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        LocalCameraBridge::ensureRunning($request);
        app(ClinicStationMaintenance::class)->resetPreviousDay();
        DB::transaction(function () {
            $station = DB::table('iot_stations')->where('id', 1)->lockForUpdate()->first();
            abort_if(in_array($station->status, ['scanned', 'measuring'], true), 409,
                'Finish or reset the current patient before scanning another QR.');
            $updates = ['camera_active' => true, 'qr_visible' => false, 'updated_at' => now()];
            if ($station->status !== 'done') {
                $updates['status'] = 'ready';
            }
            DB::table('iot_stations')->where('id', 1)->update($updates);
        });
        return response()->json(['message' => 'Camera live view and QR scan started.']);
    }

    public function stopCamera(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $station = DB::table('iot_stations')->find(1);
        DB::table('iot_stations')->where('id', 1)->update([
            'camera_active' => false, 'qr_visible' => false,
            'status' => $station && ! $station->appointment_id ? 'paused' : $station->status,
            'updated_at' => now(),
        ]);
        return response()->json(['message' => 'Camera scan stopped.']);
    }

    public function armCamera()
    {
        return DB::transaction(function () {
            $station = DB::table('iot_stations')->where('id', 1)->lockForUpdate()->first();
            if ($station && $station->status === 'ready' && ! $station->appointment_id) {
                DB::table('iot_stations')->where('id', 1)->update([
                    'camera_active' => true, 'qr_visible' => false, 'updated_at' => now(),
                ]);
            }
            return response()->json(['camera_active' => (bool) ($station && $station->status === 'ready')]);
        });
    }

    public function showAppointment(Request $request, Appointment $appointment)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $appointment->load(['patient', 'doctor', 'payment', 'queue', 'qrCode', 'screening.recorder']);

        return view('staff.appointments.show', [
            'appointment' => $appointment,
        ]);
    }

    public function editAppointment(Request $request, Appointment $appointment)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $appointment->load(['patient', 'doctor', 'payment', 'queue', 'screening']);

        return view('staff.appointments.edit', [
            'appointment' => $appointment,
        ]);
    }

    public function updateScreeningForm(Request $request, Appointment $appointment)
    {
        abort_unless($request->user()->role === 'staff', 403);
        abort_unless(ClinicHours::isOperationsOpen(), 409, 'Clinic operations are closed (10:30 PM – 8:00 AM). Operations resume at 8:00 AM.');
        $klNow = ClinicHours::now();
        $isActiveOrCompletedToday = in_array($appointment->queue?->queue_status, ['called', 'in_consultation', 'completed'], true)
            || in_array($appointment->appointment_status, ['in_consultation', 'payment_required', 'completed'], true);
        abort_unless($appointment->appointment_date->toDateString() === $klNow->toDateString() && $appointment->appointment_status !== 'cancelled', 409, 'Cannot edit screening for a past or cancelled visit.');
        abort_if(! $isActiveOrCompletedToday && $klNow->gte($appointment->checkInDeadline()->addMinutes(30)), 409, 'This visit slot has ended. Editing is closed.');

        \App\Support\ScreeningEditor::saveFromRequest($request, $appointment);

        return redirect()->route('staff.appointments.show', $appointment)->with('status', 'Vital signs & clinical screening saved.');
    }

    public function showStaff(Request $request, User $staff)
    {
        abort_unless($request->user()->role === 'admin' && $staff->role === 'staff', 404);
        $screenings = \App\Models\AppointmentScreening::with(['appointment.patient', 'appointment.queue'])
            ->where('recorded_by', $staff->id)
            ->orderByDesc('updated_at')
            ->get();

        return view('admin.staff.show', [
            'staff' => $staff,
            'screenings' => $screenings,
        ]);
    }

    public function editStaff(Request $request, User $staff)
    {
        abort_unless($request->user()->role === 'admin' && $staff->role === 'staff', 404);
        return view('admin.staff.edit', compact('staff'));
    }

    public function updateStaff(Request $request, User $staff)
    {
        abort_unless($request->user()->role === 'admin' && $staff->role === 'staff', 404);
        if ($request->filled('password') || $request->filled('password_confirmation')) {
            abort(403, 'Admin cannot edit or change a staff password.');
        }
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => ['required', ...\App\Support\ClinicInputRules::fullName()],
            'display_name' => \App\Support\ClinicInputRules::displayName(),
            'ic_number' => $request->filled('ic_number') && $request->input('ic_number') === $staff->ic_number
                ? ['nullable', 'string', 'max:30']
                : ['nullable', ...\App\Support\ClinicInputRules::myKad()],
            'phone_number' => ['nullable', ...\App\Support\ClinicInputRules::phoneForUpdate($request->input('phone_number'), $staff->phone_number)],
            'gender' => ['nullable', \Illuminate\Validation\Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => \App\Support\ClinicInputRules::address(),
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $staff->id],
            'avatar_choice' => ['nullable', 'integer', 'between:1,6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ], \App\Support\ClinicInputRules::messages());
        $updates = [
            'name' => $data['name'],
            'display_name' => array_key_exists('display_name', $data) ? (filled($data['display_name']) ? trim($data['display_name']) : null) : $staff->display_name,
            'ic_number' => filled($data['ic_number'] ?? null) ? \App\Support\ClinicInputRules::formatMyKad($data['ic_number']) : null,
            'phone_number' => filled($data['phone_number'] ?? null) ? \App\Support\ClinicInputRules::formatPhone($data['phone_number']) : null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'address' => $data['address'] ?? null,
            'email' => $data['email'],
        ];
        if ($request->hasFile('avatar')) $updates['avatar'] = $this->storeAvatar($request, $staff);
        elseif (isset($data['avatar_choice'])) $updates['avatar'] = 'images/avatars/bloom-' . $data['avatar_choice'] . '.svg';
        $staff->update($updates);
        return redirect()->route('admin.staff.index')->with('status', 'Staff account updated.');
    }

    public function deleteStaff(Request $request, User $staff)
    {
        abort_unless($request->user()->role === 'admin' && $staff->role === 'staff', 404);
        if ($staff->avatar && str_starts_with($staff->avatar, 'uploads/profiles/staff-')) File::delete(public_path($staff->avatar));
        $staff->delete();
        return back()->with('status', 'Staff account deleted.');
    }

    public function profile(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        return view('staff.profile');
    }

    public function updateProfile(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $staff = $request->user();
        $data = $request->validate([
            'name' => ['required', ...\App\Support\ClinicInputRules::fullName()],
            'display_name' => \App\Support\ClinicInputRules::displayName(),
            'ic_number' => $request->filled('ic_number') && $request->input('ic_number') === $staff->ic_number
                ? ['nullable', 'string', 'max:30']
                : ['nullable', ...\App\Support\ClinicInputRules::myKad()],
            'phone_number' => ['nullable', ...\App\Support\ClinicInputRules::phoneForUpdate($request->input('phone_number'), $staff->phone_number)],
            'gender' => ['nullable', \Illuminate\Validation\Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => \App\Support\ClinicInputRules::address(),
            'avatar_choice' => ['nullable', 'integer', 'between:1,6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', \App\Support\ClinicInputRules::password()],
        ], \App\Support\ClinicInputRules::messages());
        $updates = [
            'name' => $data['name'],
            'display_name' => array_key_exists('display_name', $data) ? (filled($data['display_name']) ? trim($data['display_name']) : null) : $staff->display_name,
            'ic_number' => filled($data['ic_number'] ?? null) ? \App\Support\ClinicInputRules::formatMyKad($data['ic_number']) : null,
            'phone_number' => filled($data['phone_number'] ?? null) ? \App\Support\ClinicInputRules::formatPhone($data['phone_number']) : null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'address' => $data['address'] ?? null,
        ];
        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $updates['password'] = Hash::make($data['password']);
        }
        if ($request->hasFile('avatar')) $updates['avatar'] = $this->storeAvatar($request, $staff);
        elseif (isset($data['avatar_choice'])) $updates['avatar'] = 'images/avatars/bloom-' . $data['avatar_choice'] . '.svg';
        $staff->update($updates);
        if ($passwordChanged) {
            $staff->forceFill(['remember_token' => Str::random(60)])->save();
            $request->session()->regenerate();
        }
        return back()->with('status', 'Staff profile saved.');
    }

    private function storeAvatar(Request $request, User $staff): string
    {
        $directory = public_path('uploads/profiles');
        File::ensureDirectoryExists($directory);
        if ($staff->avatar && str_starts_with($staff->avatar, 'uploads/profiles/staff-')) File::delete(public_path($staff->avatar));
        $file = $request->file('avatar');
        $ext = strtolower((string) $file->extension());
        abort_unless(in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && @getimagesize($file->getRealPath()) !== false, 422, 'Uploaded avatar must be a valid image file.');
        $filename = 'staff-' . $staff->id . '-' . Str::random(16) . '.' . $ext;
        $file->move($directory, $filename);
        return 'uploads/profiles/' . $filename;
    }
}
