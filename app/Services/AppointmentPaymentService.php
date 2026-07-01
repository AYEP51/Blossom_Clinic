<?php

namespace App\Services;

use App\Models\Payment;
use App\Support\ClinicCodes;

class AppointmentPaymentService
{
    public function markPaid(Payment $payment, string $method = 'FPX Online Banking'): void
    {
        // Mark paid function: confirms payment and activates appointment queue.
        $payment->loadMissing('appointment.queue');

        $payment->update([
            'payment_method' => $method,
            'payment_status' => 'paid',
            'payment_date' => now(),
            'cancelled_at' => null,
        ]);

        $payment->appointment->update([
            'appointment_status' => 'waiting',
            'active_slot_key' => ClinicCodes::activeSlotKey(
                $payment->appointment->appointment_date->format('Y-m-d'),
                \Carbon\Carbon::parse($payment->appointment->appointment_time)->format('H:i:s')
            ),
        ]);

        $payment->appointment->queue?->update([
            'queue_number' => $payment->appointment->queue->queue_number ?? ClinicCodes::nextQueueNumber(),
            'queue_status' => 'waiting',
            'check_in_time' => now(),
            'room' => $payment->appointment->doctor?->room ?? 'Pending doctor',
        ]);
    }

    public function cancel(Payment $payment, string $status = 'cancelled'): void
    {
        // Cancel payment function: releases slot and resets queue when payment fails/cancels.
        $payment->loadMissing('appointment.queue');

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

        $payment->appointment->update([
            'appointment_status' => 'cancelled',
            'active_slot_key' => null,
        ]);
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
