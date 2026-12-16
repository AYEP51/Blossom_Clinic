<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use App\Support\ClinicCodes;
use App\Services\ClinicNoShowService;
use App\Services\ClinicStationMaintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClinicCheckInController extends Controller
{
    public function checkIn(Request $request): JsonResponse
    {
        app(ClinicStationMaintenance::class)->resetPreviousDay();
        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:42'],
            'station_id' => ['sometimes', 'integer', 'in:1'],
            'auto_measure' => ['sometimes', 'boolean'],
            'captured_at' => ['sometimes', 'date'],
        ]);
        $stationId = $validated['station_id'] ?? null;
        $autoMeasure = $stationId && ($validated['auto_measure'] ?? false);
        $capturedAt = $stationId && isset($validated['captured_at'])
            ? \Carbon\Carbon::parse($validated['captured_at'])->setTimezone(config('app.timezone')) : null;
        $qrValue = strtoupper(trim($validated['qr_code']));
        $qrCodeId = PatientQrCode::where('qr_code', $qrValue)->value('id');

        if (! $qrCodeId) {
            return response()->json(['message' => 'Booking QR code was not found.'], 404);
        }

        $result = Cache::lock('clinic-queue-check-in-' . today()->toDateString(), 10)
            ->block(5, fn () => DB::transaction(function () use ($qrCodeId, $stationId, $autoMeasure, $capturedAt) {
                $qrCode = PatientQrCode::whereKey($qrCodeId)->lockForUpdate()->first();
                if (! $qrCode) {
                    return ['code' => 404, 'body' => ['message' => 'Booking QR code was not found.']];
                }

                $appointment = Appointment::with('payment')
                    ->whereKey($qrCode->appointment_id)
                    ->lockForUpdate()
                    ->first();
                if (! $appointment || $appointment->patient_id !== $qrCode->patient_id) {
                    return ['code' => 404, 'body' => ['message' => 'Booking QR code was not found.']];
                }

                $station = $stationId ? DB::table('iot_stations')->where('id', $stationId)->lockForUpdate()->first() : null;
                if ($stationId && ! $station) {
                    return ['code' => 404, 'body' => ['message' => 'Clinic station was not found.']];
                }
                // The authenticated clinic scanner may scan while the staff preview is hidden.
                // A slow status/arm request must not prevent an otherwise valid check-in.
                if ($station && $station->appointment_id && $station->appointment_id !== $appointment->id
                    && in_array($station->status, ['scanned', 'measuring'], true)) {
                    return ['code' => 409, 'body' => ['message' => 'Finish or reset the current patient at the staff station first.']];
                }

                $queue = ClinicQueue::where('appointment_id', $appointment->id)->lockForUpdate()->first();
                if (! $queue) {
                    return ['code' => 409, 'body' => ['message' => 'This booking has no queue record. Please contact the clinic.']];
                }

                $slot = $appointment->checkInDeadline();
                $timelyScan = $capturedAt && $capturedAt->isToday() && $slot->isToday()
                    && $capturedAt->betweenIncluded($appointment->created_at, now()) && $capturedAt->lt($slot);
                $windowBookedCount = $appointment->slot_window
                    ? Appointment::whereDate('appointment_date', today())
                        ->where('slot_window', $appointment->slot_window)
                        ->where('id', '!=', $appointment->id)
                        ->where('appointment_status', '!=', 'cancelled')
                        ->count()
                    : 0;
                $recoverMissed = $timelyScan && $appointment->missed_check_in_at && $qrCode->status === 'revoked'
                    && $appointment->appointment_status === 'cancelled' && $queue->queue_status === 'awaiting_scan'
                    && $windowBookedCount < \App\Support\ClinicHours::SLOT_CAPACITY
                    && ! Appointment::where('patient_id', $appointment->patient_id)->whereDate('appointment_date', today())
                        ->where('id', '>', $appointment->id)->where('appointment_status', '!=', 'cancelled')->exists();
                if (! $recoverMissed && ($appointment->appointment_status === 'cancelled' || $qrCode->status === 'revoked')) {
                    return ['code' => 409, 'body' => ['message' => 'This booking has been cancelled.']];
                }

                if ($qrCode->status === 'checked_in' || in_array($queue->queue_status, ['waiting', 'called', 'in_consultation', 'completed'], true)) {
                    if ($station && $qrCode->status === 'checked_in' && $appointment->appointment_date->isToday()
                        && (int) $station->appointment_id === $appointment->id && $queue->queue_number) {
                        return ['code' => 200, 'body' => [
                            'already_checked_in' => true, 'queue_number' => $queue->queue_number,
                            'appointment_id' => $appointment->id, 'sensor_active' => (bool) $station->sensor_active,
                        ]];
                    }
                    return ['code' => 409, 'body' => ['message' => 'This booking QR has already been used for check-in.']];
                }

                if (! $recoverMissed && $qrCode->status !== 'active') {
                    return ['code' => 409, 'body' => ['message' => 'This booking QR code is not active.']];
                }

                if (! $timelyScan && app(ClinicNoShowService::class)->expireLocked($appointment, $queue, $qrCode)) {
                    return ['code' => 409, 'body' => ['message' => 'Check-in deadline passed (' . $slot->format('h:i A') . '). This QR has expired; please book another available time slot to get a new QR.']];
                }

                if ($appointment->appointment_date->toDateString() !== today()->toDateString()) {
                    return ['code' => 409, 'body' => ['message' => 'Check-in is available on the appointment date.']];
                }

                $windowStart = $appointment->checkInWindowStart();
                $scanAt = $capturedAt ?? now();
                if ($windowStart && $scanAt->lt($windowStart)) {
                    return ['code' => 409, 'body' => ['message' => "This booking QR is only valid during {$appointment->slotWindowLabel()}. Check-in opens at {$windowStart->format('h:i A')}."]];
                }

                if ($queue->queue_status !== 'awaiting_scan') {
                    return ['code' => 409, 'body' => ['message' => 'This booking is not ready for check-in.']];
                }

                // Serialize arrivals and allocate from checked-in queue rows only.
                ClinicQueue::whereDate('check_in_time', today())
                    ->whereNotNull('queue_number')
                    ->lockForUpdate()
                    ->get(['id']);

                $checkedInAt = now();
                $queue->update([
                    'queue_number' => ClinicCodes::nextQueueNumber(),
                    'queue_status' => 'waiting',
                    'check_in_time' => $checkedInAt,
                    'room' => $appointment->doctor_id ? $appointment->doctor->room : 'Waiting for doctor',
                ]);
                $qrCode->update([
                    'status' => 'checked_in',
                    'scanned_at' => $timelyScan ? $capturedAt : $checkedInAt,
                    'revoked_at' => null,
                ]);
                $appointment->update(['appointment_status' => 'waiting', 'missed_check_in_at' => null]);
                if ($station) {
                    DB::table('iot_stations')->where('id', $stationId)->update([
                        'appointment_id' => $appointment->id, 'sensor_active' => $autoMeasure, 'camera_active' => false, 'qr_visible' => false,
                        'status' => $autoMeasure ? 'measuring' : 'scanned', 'scanned_at' => $checkedInAt,
                        'measured_at' => null, 'updated_at' => now(),
                    ]);
                }

                return ['code' => 200, 'body' => [
                    'message' => 'Patient checked in successfully.',
                    'already_checked_in' => false,
                    'appointment_id' => $appointment->id,
                    'sensor_active' => $autoMeasure,
                    'qr_reference' => $qrCode->id,
                    'queue_number' => $queue->queue_number,
                    'queue_status' => 'waiting',
                    'room' => $queue->room,
                ]];
            }));

        $code = $result['code'];
        unset($result['code']);

        return response()->json($result['body'], $code);
    }
}
