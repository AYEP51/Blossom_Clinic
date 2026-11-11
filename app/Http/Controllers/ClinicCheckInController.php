<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use App\Support\ClinicCodes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClinicCheckInController extends Controller
{
    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:42'],
            'station_id' => ['sometimes', 'integer', 'in:1'],
        ]);
        $stationId = $validated['station_id'] ?? null;
        $qrValue = strtoupper(trim($validated['qr_code']));
        $qrCodeId = PatientQrCode::where('qr_code', $qrValue)->value('id');

        if (! $qrCodeId) {
            return response()->json(['message' => 'Booking QR code was not found.'], 404);
        }

        $result = Cache::lock('clinic-queue-check-in-' . today()->toDateString(), 10)
            ->block(5, fn () => DB::transaction(function () use ($qrCodeId, $stationId) {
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
                if ($station && ! $station->camera_active && (int) $station->appointment_id !== $appointment->id) {
                    return ['code' => 409, 'body' => ['message' => 'Start the camera on the staff dashboard before scanning a QR.']];
                }
                if ($station && $station->appointment_id && $station->appointment_id !== $appointment->id
                    && in_array($station->status, ['scanned', 'measuring'], true)) {
                    return ['code' => 409, 'body' => ['message' => 'Finish or reset the current patient at the staff station first.']];
                }

                $queue = ClinicQueue::where('appointment_id', $appointment->id)->lockForUpdate()->first();
                if (! $queue) {
                    return ['code' => 409, 'body' => ['message' => 'This booking has no queue record. Please contact the clinic.']];
                }

                if ($appointment->appointment_status === 'cancelled' || $qrCode->status === 'revoked') {
                    return ['code' => 409, 'body' => ['message' => 'This booking has been cancelled.']];
                }

                if (in_array($queue->queue_status, ['waiting', 'called', 'in_consultation', 'completed'], true)) {
                    if ($qrCode->status !== 'checked_in') {
                        $qrCode->update([
                            'status' => 'checked_in',
                            'scanned_at' => $queue->check_in_time ?? now(),
                            'revoked_at' => null,
                        ]);
                    }

                    if ($station && $queue->queue_status !== 'completed'
                        && (int) $station->appointment_id !== $appointment->id) {
                        DB::table('iot_stations')->where('id', $stationId)->update([
                            'appointment_id' => $appointment->id, 'sensor_active' => false,
                            'camera_active' => false, 'qr_visible' => false,
                            'status' => $appointment->vitals_recorded_at ? 'done' : 'scanned',
                            'scanned_at' => now(), 'updated_at' => now(),
                        ]);
                    }

                    return ['code' => 200, 'body' => [
                        'message' => 'Patient is already checked in.',
                        'already_checked_in' => true,
                        'qr_reference' => $qrCode->id,
                        'queue_number' => $queue->queue_number,
                        'queue_status' => $queue->queue_status,
                        'room' => $queue->room,
                    ]];
                }

                if ($qrCode->status !== 'active') {
                    return ['code' => 409, 'body' => ['message' => 'This booking QR code is not active.']];
                }

                if ($appointment->appointment_date->toDateString() !== today()->toDateString()) {
                    return ['code' => 409, 'body' => ['message' => 'Check-in is available on the appointment date.']];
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
                    'scanned_at' => $checkedInAt,
                ]);
                $appointment->update(['appointment_status' => 'waiting']);
                if ($station) {
                    DB::table('iot_stations')->where('id', $stationId)->update([
                        'appointment_id' => $appointment->id, 'sensor_active' => false, 'camera_active' => false, 'qr_visible' => false,
                        'status' => 'scanned', 'scanned_at' => $checkedInAt,
                        'measured_at' => null, 'updated_at' => now(),
                    ]);
                }

                return ['code' => 200, 'body' => [
                    'message' => 'Patient checked in successfully.',
                    'already_checked_in' => false,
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
