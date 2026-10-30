<?php

namespace App\Services;

use App\Models\Payment;
use App\Support\ClinicCodes;
use Illuminate\Support\Facades\DB;

class AppointmentPaymentService
{
    public function markPaid(Payment $payment, string $method = 'FPX Online Banking'): void
    {
        // Mark paid function: confirms payment and unlocks the booking QR check-in pass.
        DB::transaction(function () use ($payment, $method) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $payment->loadMissing('appointment.queue', 'appointment.qrCode');

            // Repeated success callbacks must not rewrite a queue already in progress.
            if ($payment->payment_status === 'paid') {
                return;
            }

            $payment->update([
                'payment_method' => $method,
                'payment_status' => 'paid',
                'payment_date' => now(),
                'cancelled_at' => null,
            ]);

            $appointment = $payment->appointment;
            $appointment->update([
                'appointment_status' => 'awaiting_qr_scan',
                'active_slot_key' => ClinicCodes::activeSlotKey(
                    $appointment->appointment_date->format('Y-m-d'),
                    \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i:s')
                ),
            ]);

            if ($appointment->qrCode && $appointment->qrCode->status !== 'checked_in') {
                $appointment->qrCode->update([
                    'status' => 'active',
                    'revoked_at' => null,
                ]);
            }

            // A paid booking joins today's queue only after scanner check-in.
            if ($appointment->queue?->queue_status === 'pending_payment') {
                $appointment->queue->update([
                    'queue_number' => null,
                    'queue_status' => 'awaiting_scan',
                    'check_in_time' => null,
                    'called_at' => null,
                    'completed_at' => null,
                    'room' => $appointment->doctor_id
                        ? $appointment->doctor->room
                        : 'Waiting for doctor',
                ]);
            } elseif ($appointment->queue?->queue_status) {
                // Duplicate payment callbacks must not reset an active queue.
                $appointment->update([
                    'appointment_status' => match ($appointment->queue->queue_status) {
                        'waiting' => 'waiting',
                        'called', 'in_consultation' => 'in_consultation',
                        'completed' => 'completed',
                        default => 'awaiting_qr_scan',
                    },
                ]);
            }
        });
    }

    public function cancel(Payment $payment, string $status = 'cancelled'): void
    {
        // Cancel payment function: releases slot and resets queue when payment fails/cancels.
        DB::transaction(function () use ($payment, $status) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $payment->loadMissing('appointment.queue', 'appointment.qrCode');

            // A delayed failure/cancel callback must never revoke a paid booking.
            if ($payment->payment_status !== 'pending') {
                return;
            }

            $payment->update([
                'payment_status' => $status,
                'payment_date' => null,
                'cancelled_at' => now(),
            ]);

            $payment->appointment->queue?->update([
                'queue_number' => null,
                'queue_status' => 'pending_payment',
                'check_in_time' => null,
                'called_at' => null,
                'completed_at' => null,
            ]);

            $payment->appointment->qrCode?->update([
                'status' => 'revoked',
                'revoked_at' => now(),
            ]);

            $payment->appointment->update([
                'appointment_status' => 'cancelled',
                'active_slot_key' => null,
            ]);
        });
    }

    public function cancelExpiredPendingPayments(): void
    {
        // Expired payment cleanup: cancels unpaid appointments after payment time limit.
        Payment::where('payment_status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->with('appointment.queue')
            ->get()
            ->each(fn (Payment $payment) => $this->cancel($payment));
    }
}
