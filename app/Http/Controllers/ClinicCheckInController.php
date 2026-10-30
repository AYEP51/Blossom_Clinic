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
        ]);
        $qrValue = strtoupper(trim($validated['qr_code']));
        $qrCodeId = PatientQrCode::where('qr_code', $qrValue)->value('id');

        if (! $qrCodeId) {
            return response()->json(['message' => 'Booking QR code was not found.'], 404);
        }

        $result = Cache::lock('clinic-queue-check-in-' . today()->toDateString(), 10)
            ->block(5, fn () => DB::transaction(function () use ($qrCodeId) {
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

                $queue = ClinicQueue::where('appointment_id', $appointment->id)->lockForUpdate()->first();
                if (! $queue) {
                    return ['code' => 409, 'body' => ['message' => 'This booking has no queue record. Please contact the clinic.']];
                }

                if ($appointment->payment?->payment_status !== 'paid') {
                    return ['code' => 409, 'body' => ['message' => 'This booking has not been paid.']];
                }

                if (in_array($queue->queue_status, ['waiting', 'called', 'in_consultation', 'completed'], true)) {
                    if ($qrCode->status !== 'checked_in') {
                        $qrCode->update([
                            'status' => 'checked_in',
                            'scanned_at' => $queue->check_in_time ?? now(),
                            'revoked_at' => null,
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
