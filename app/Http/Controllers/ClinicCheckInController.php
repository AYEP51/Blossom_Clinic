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
                $windowStart = $appointment->checkInWindowStart();
                $timelyScan = $capturedAt && $capturedAt->isToday() && $slot->isToday()
                    && $capturedAt->betweenIncluded($appointment->created_at, now()) && $capturedAt->lt($slot)
                    && (! $windowStart || $capturedAt->gte($windowStart));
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

                $appointment->loadMissing('patient');
                $patientName = $appointment->patient?->patient_name ?? 'Patient';
                $serviceType = $appointment->service_type ?? 'outpatient';
                $serviceTypeLabel = $appointment->serviceTypeLabel();
                $slotLabel = $appointment->slotWindowLabel();

                if ($qrCode->status === 'checked_in'
                    || $appointment->vitals_recorded_at !== null
                    || in_array($queue->queue_status, ['waiting', 'called', 'in_consultation', 'completed'], true)) {
                    return ['code' => 409, 'body' => [
                        'already_used' => true,
                        'already_measured' => $appointment->vitals_recorded_at !== null,
                        'message' => 'This QR code has already been scanned and is no longer valid. Please book the next available slot.',
                    ]];
                }

                if (! $recoverMissed && $qrCode->status !== 'active') {
                    return ['code' => 409, 'body' => ['message' => 'This booking QR code is not active.']];
                }

                if (! $timelyScan && app(ClinicNoShowService::class)->expireLocked($appointment, $queue, $qrCode)) {
                    return ['code' => 409, 'body' => ['message' => "Check-in window ended ({$appointment->appointment_date->format('d M Y')} · {$slotLabel}). This QR is no longer valid — please book a new available slot to get a fresh QR code."]];
                }

                $todayDate = today()->toDateString();
                $bookingDate = $appointment->appointment_date->toDateString();
                $todayLabel = today()->format('d M Y');
                $bookingDateLabel = $appointment->appointment_date->format('d M Y');

                if ($bookingDate > $todayDate) {
                    return ['code' => 409, 'body' => [
                        'qr_still_valid' => true,
                        'message' => "Invalid QR scan date: this QR code is not valid for {$todayLabel} and can only be used on {$bookingDateLabel} ({$slotLabel}). Your QR remains active for your booked date and time slot.",
                    ]];
                }

                if ($bookingDate < $todayDate) {
                    app(ClinicNoShowService::class)->invalidateOutsideWindowLocked($appointment, $queue, $qrCode);
                    return ['code' => 409, 'body' => ['message' => "Check-in window ended ({$bookingDateLabel} · {$slotLabel}). This QR is no longer valid — please book a new available slot to get a fresh QR code."]];
                }

                $scanAt = $capturedAt ?? now();
                if ($windowStart && $scanAt->lt($windowStart)) {
                    return ['code' => 409, 'body' => [
                        'qr_still_valid' => true,
                        'message' => "Invalid QR scan time: this QR code is only valid on {$bookingDateLabel} during {$slotLabel} (opens at {$windowStart->format('h:i A')}). Your QR remains active — please scan again during your booked time slot.",
                    ]];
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
                    'queue_number' => ClinicCodes::nextQueueNumber($serviceType),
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
                    'patient_name' => $patientName,
                    'service_type' => $serviceType,
                    'service_type_label' => $serviceTypeLabel,
                    'slot_label' => $slotLabel,
                ]];
            }));

        $code = $result['code'];
        unset($result['code']);

        return response()->json($result['body'], $code);
    }
}
