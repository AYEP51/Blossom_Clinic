<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentScreening;
use App\Models\User;
use App\Services\ClinicNoShowService;
use App\Services\ClinicStationMaintenance;
use App\Support\LocalCameraBridge;
use App\Support\PrototypeHeight;
use Illuminate\Http\Request;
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
        $todayBookings = Appointment::with(['patient', 'queue', 'screening'])
            ->whereDate('appointment_date', today())->orderByDesc('appointment_time')->orderByDesc('id')->get();
        $appointment = $station?->appointment_id
            ? $todayBookings->firstWhere('id', (int) $station->appointment_id) : null;
        $nowServing = $todayBookings->filter(fn ($visit) => $visit->queue?->called_at?->isToday()
            && in_array($visit->queue->queue_status, ['called', 'in_consultation'], true))
            ->sortByDesc(fn ($visit) => $visit->queue->called_at)->first()?->queue?->queue_number;
        $latestQueue = $todayBookings->filter(fn ($visit) => $visit->queue?->check_in_time?->isToday()
            && filled($visit->queue->queue_number))
            ->sortByDesc(fn ($visit) => $visit->queue->check_in_time)->first()?->queue?->queue_number;
        return response()->json([
            'status' => $station->status,
            'camera_active' => (bool) $station->camera_active,
            'sensor_active' => (bool) $station->sensor_active,
            'camera_online' => $station->last_camera_seen_at && now()->diffInSeconds($station->last_camera_seen_at) < 90,
            'sensor_online' => $station->last_sensor_seen_at && now()->diffInSeconds($station->last_sensor_seen_at) < 50,
            'height_calibrated' => (bool) $station->height_calibrated,
            'height_prototype_mode' => (bool) $station->height_prototype_mode,
            'qr_visible' => (bool) $station->qr_visible,
            'weight_connected' => (bool) $station->weight_connected,
            'weight_calibrated' => (bool) $station->weight_calibrated,
            'live_height_cm' => $station->live_height_cm,
            'prototype_demo_height_cm' => $station->height_prototype_mode && $station->last_sensor_seen_at
                && now()->diffInSeconds($station->last_sensor_seen_at) < 50
                    ? PrototypeHeight::demoCentimetres($station->live_height_cm) : null,
            'live_weight_kg' => $station->live_weight_kg,
            'now_serving' => $nowServing,
            'latest_queue_number' => $latestQueue,
            'today_bookings' => $todayBookings
                ->map(fn ($visit) => [
                    'appointment_id' => $visit->id,
                    'service_type' => $visit->service_type ?? 'outpatient',
                    'service_type_label' => $visit->serviceTypeLabel(),
                    'queue' => $visit->queue?->queue_number,
                    'name' => $visit->patient?->patient_name ?? 'Patient unavailable',
                    'slot' => $visit->slotWindowLabel(),
                    'arrived_at' => $visit->queue?->check_in_time?->format('h:i A'),
                    'height_cm' => $visit->height_cm,
                    'height_source' => $visit->height_source,
                    'prototype_demo_height_cm' => $visit->prototype_demo_height_cm,
                    'weight_kg' => $visit->weight_kg,
                    'bmi' => $visit->bmi,
                    'screening' => $visit->screening?->clinicalSummary(),
                    'scan_status' => $visit->missed_check_in_at ? 'Cancelled · missed check-in' : ($visit->appointment_status === 'cancelled' ? 'Cancelled' : ($visit->queue?->check_in_time ? 'QR scanned' : 'Awaiting QR')),
                    'sensor_status' => $visit->vitals_recorded_at ? 'Height saved' : 'Awaiting sensor',
                    'can_resume' => $visit->queue?->check_in_time?->isToday()
                        && in_array($visit->queue?->queue_status, ['waiting', 'called'], true)
                        && $visit->height_cm === null && ! $station->appointment_id,
                    'can_select' => $visit->queue?->check_in_time?->isToday()
                        && in_array($visit->queue?->queue_status, ['waiting', 'called', 'in_consultation'], true)
                        && $visit->appointment_status !== 'cancelled',
                ])->values(),
            'patient' => $appointment ? [
                'name' => $appointment->patient->patient_name,
                'appointment_id' => $appointment->id,
                'service_type' => $appointment->service_type ?? 'outpatient',
                'service_type_label' => $appointment->serviceTypeLabel(),
                'slot_label' => $appointment->slotWindowLabel(),
                'queue_number' => $appointment->queue?->queue_number,
                'height_cm' => $appointment->height_cm,
                'height_source' => $appointment->height_source,
                'prototype_demo_height_cm' => $appointment->prototype_demo_height_cm,
                'weight_kg' => $appointment->weight_kg,
                'bmi' => $appointment->bmi,
                'screening' => $appointment->screening?->clinicalSummary(),
            ] : null,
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
        return DB::transaction(function () use ($data) {
            $station = DB::table('iot_stations')->where('id', $data['station_id'])->lockForUpdate()->first();
            $appointment = $station?->appointment_id ? Appointment::with(['qrCode', 'queue'])->find($station->appointment_id) : null;
            abort_unless($appointment && $appointment->appointment_date->isToday()
                && $appointment->qrCode?->status === 'checked_in'
                && hash_equals($appointment->qrCode->qr_code, strtoupper(trim($data['qr_code'])))
                && $appointment->queue?->check_in_time?->isToday()
                && in_array($appointment->queue?->queue_status, ['waiting', 'called'], true)
                && $appointment->height_cm === null
                && in_array($station->status, ['scanned', 'measuring'], true), 409,
                'Offline measurement does not match an active checked-in visit.');
            DB::table('iot_stations')->where('id', $data['station_id'])->update([
                'sensor_active' => true, 'status' => 'measuring', 'updated_at' => now(),
            ]);
            return response()->json(['message' => 'Queued measurement may now sync.']);
        });
    }

    public function resume(Request $request)
    {
        abort_unless($request->user()->role === 'staff', 403);
        $data = $request->validate(['appointment_id' => ['required', 'integer', 'exists:appointments,id']]);
        return DB::transaction(function () use ($data) {
            $station = DB::table('iot_stations')->where('id', 1)->lockForUpdate()->first();
            abort_if($station->appointment_id && in_array($station->status, ['scanned', 'measuring'], true), 409,
                'Finish or reset the current patient first.');
            $appointment = Appointment::with(['queue', 'qrCode'])->whereKey($data['appointment_id'])->lockForUpdate()->first();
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
        $data = $request->validate(['appointment_id' => ['required', 'integer', 'exists:appointments,id']]);

        return DB::transaction(function () use ($data) {
            DB::table('iot_stations')->where('id', 1)->lockForUpdate()->first();
            $appointment = Appointment::with(['queue', 'qrCode'])->whereKey($data['appointment_id'])->lockForUpdate()->first();
            abort_unless($appointment && $appointment->appointment_date->isToday()
                && $appointment->queue?->check_in_time?->isToday()
                && $appointment->appointment_status !== 'cancelled', 409,
                'Only checked-in patients for today can be loaded into screening.');

            DB::table('iot_stations')->where('id', 1)->update([
                'appointment_id' => $appointment->id,
                'sensor_active' => false,
                'camera_active' => false,
                'qr_visible' => false,
                'status' => $appointment->height_cm !== null ? 'done' : 'scanned',
                'scanned_at' => $appointment->queue->check_in_time,
                'measured_at' => $appointment->vitals_recorded_at,
                'updated_at' => now(),
            ]);

            return response()->json(['message' => 'Patient loaded for screening station.']);
        });
    }

    public function saveScreeningStep(Request $request, Appointment $appointment, string $step)
    {
        abort_unless($request->user()->role === 'staff', 403);

        $allowedSteps = $appointment->isMedicalCheckup()
            ? ['temperature', 'blood_pressure', 'urine_test', 'eyes_test', 'colour_blindness']
            : ['temperature'];

        abort_unless(in_array($step, $allowedSteps, true), 422, 'This screening step is not applicable to '.$appointment->serviceTypeLabel().'.');

        $payload = match ($step) {
            'temperature' => [
                'temperature_c' => $request->validate(['temperature_c' => ['required', 'numeric', 'between:30,45']])['temperature_c'],
                'temperature_recorded_at' => now(),
            ],
            'blood_pressure' => (function () use ($request) {
                $data = $request->validate([
                    'blood_pressure_systolic' => ['required_without:bp_systolic', 'integer', 'between:50,260'],
                    'bp_systolic' => ['required_without:blood_pressure_systolic', 'integer', 'between:50,260'],
                    'blood_pressure_diastolic' => ['required_without:bp_diastolic', 'integer', 'between:30,180'],
                    'bp_diastolic' => ['required_without:blood_pressure_diastolic', 'integer', 'between:30,180'],
                    'pulse_bpm' => ['nullable', 'integer', 'between:30,220'],
                    'bp_notes' => ['nullable', 'string', 'max:255'],
                ]);

                return [
                    'bp_systolic' => $data['bp_systolic'] ?? $data['blood_pressure_systolic'],
                    'bp_diastolic' => $data['bp_diastolic'] ?? $data['blood_pressure_diastolic'],
                    'pulse_bpm' => $data['pulse_bpm'] ?? null,
                    'bp_notes' => $data['bp_notes'] ?? null,
                    'bp_recorded_at' => now(),
                ];
            })(),
            'urine_test' => (function () use ($request) {
                $data = $request->validate([
                    'urine_test_result' => ['required_without:urine_result', 'string', 'max:120'],
                    'urine_result' => ['required_without:urine_test_result', 'string', 'max:120'],
                    'urine_test_notes' => ['nullable', 'string', 'max:255'],
                    'urine_notes' => ['nullable', 'string', 'max:255'],
                ]);

                return [
                    'urine_result' => $data['urine_result'] ?? $data['urine_test_result'],
                    'urine_notes' => $data['urine_notes'] ?? $data['urine_test_notes'] ?? null,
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
                ]);

                return [
                    'eyes_left' => $data['eyes_left'] ?? $data['eyes_test_left'],
                    'eyes_right' => $data['eyes_right'] ?? $data['eyes_test_right'],
                    'eyes_notes' => $data['eyes_notes'] ?? $data['eyes_test_notes'] ?? null,
                    'eyes_recorded_at' => now(),
                ];
            })(),
            'colour_blindness' => [
                'colour_blindness_result' => $request->validate(['colour_blindness_result' => ['required', 'string', 'max:120']])['colour_blindness_result'],
                'colour_blindness_notes' => $request->validate(['colour_blindness_notes' => ['nullable', 'string', 'max:255']])['colour_blindness_notes'] ?? null,
                'colour_blindness_recorded_at' => now(),
            ],
        };

        $payload['recorded_by'] = $request->user()->id;

        $screening = AppointmentScreening::updateOrCreate(
            ['appointment_id' => $appointment->id],
            $payload
        );

        return response()->json([
            'message' => ucfirst(str_replace('_', ' ', $step)).' saved to Supabase.',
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
        ]);
        $update = ['updated_at' => now()];
        if ($values['camera'] ?? false) $update['last_camera_seen_at'] = now();
        if (array_key_exists('qr_visible', $values)) $update['qr_visible'] = $values['qr_visible'];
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
        return view('admin.staff.index', ['staff' => User::where('role', 'staff')->orderByDesc('created_at')->orderByDesc('id')->get()]);
    }

    public function createStaff(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => ['required', ...\App\Support\ClinicInputRules::fullName()],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()->symbols()],
            'avatar_choice' => ['nullable', 'integer', 'between:1,6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], \App\Support\ClinicInputRules::messages());
        $staff = User::create(['name' => $data['name'], 'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']), 'role' => 'staff',
            'avatar' => 'images/avatars/bloom-' . ($data['avatar_choice'] ?? 1) . '.svg']);
        if ($request->hasFile('avatar')) $staff->update(['avatar' => $this->storeAvatar($request, $staff)]);
        return back()->with('status', 'Staff account created.');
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
            $updates = ['camera_active' => true, 'status' => 'ready', 'qr_visible' => false, 'updated_at' => now()];
            if ($station->status === 'done') {
                $updates += ['appointment_id' => null, 'sensor_active' => false,
                    'status' => 'ready', 'scanned_at' => null, 'measured_at' => null];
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

    public function editStaff(Request $request, User $staff)
    {
        abort_unless($request->user()->role === 'admin' && $staff->role === 'staff', 404);
        return view('admin.staff.edit', compact('staff'));
    }

    public function updateStaff(Request $request, User $staff)
    {
        abort_unless($request->user()->role === 'admin' && $staff->role === 'staff', 404);
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => ['required', ...\App\Support\ClinicInputRules::fullName()],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $staff->id],
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()->symbols()],
            'avatar_choice' => ['nullable', 'integer', 'between:1,6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], \App\Support\ClinicInputRules::messages());
        $updates = ['name' => $data['name'], 'email' => $data['email']];
        if (! empty($data['password'])) $updates['password'] = Hash::make($data['password']);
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
        $data = $request->validate([
            'name' => ['required', ...\App\Support\ClinicInputRules::fullName()],
            'avatar_choice' => ['nullable', 'integer', 'between:1,6'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(10)->letters()->numbers()->symbols()],
        ], \App\Support\ClinicInputRules::messages());
        $staff = $request->user();
        $updates = ['name' => $data['name']];
        if (! empty($data['password'])) $updates['password'] = Hash::make($data['password']);
        if ($request->hasFile('avatar')) $updates['avatar'] = $this->storeAvatar($request, $staff);
        elseif (isset($data['avatar_choice'])) $updates['avatar'] = 'images/avatars/bloom-' . $data['avatar_choice'] . '.svg';
        $staff->update($updates);
        return back()->with('status', 'Staff profile saved.');
    }

    private function storeAvatar(Request $request, User $staff): string
    {
        $directory = public_path('uploads/profiles');
        File::ensureDirectoryExists($directory);
        if ($staff->avatar && str_starts_with($staff->avatar, 'uploads/profiles/staff-')) File::delete(public_path($staff->avatar));
        $filename = 'staff-' . $staff->id . '-' . Str::random(16) . '.' . $request->file('avatar')->extension();
        $request->file('avatar')->move($directory, $filename);
        return 'uploads/profiles/' . $filename;
    }
}
