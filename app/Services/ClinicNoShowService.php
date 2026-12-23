<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use Illuminate\Support\Facades\DB;

class ClinicNoShowService
{
    /** Cancel only visits whose QR was never checked in by the slot/window deadline. */
    public function expireDue(): int
    {
        $now = now();
        $ids = Appointment::query()
            ->where('appointment_status', 'awaiting_qr_scan')
            ->whereHas('queue', fn ($query) => $query->where('queue_status', 'awaiting_scan')->whereNull('check_in_time'))
            ->whereHas('qrCode', fn ($query) => $query->where('status', 'active'))
            ->whereDate('appointment_date', '<=', $now->toDateString())
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'appointment_date', 'appointment_time', 'slot_window', 'active_slot_key'])
            ->filter(fn (Appointment $appointment) => $now->gte($appointment->checkInDeadline()))
            ->take(50)
            ->pluck('id');

        $expired = 0;
        foreach ($ids as $id) {
            $expired += (int) DB::transaction(function () use ($id) {
                // Match the scanner's QR -> appointment -> queue lock order.
                $qr = PatientQrCode::where('appointment_id', $id)->lockForUpdate()->first();
                $appointment = Appointment::whereKey($id)->lockForUpdate()->first();
                $queue = ClinicQueue::where('appointment_id', $id)->lockForUpdate()->first();

                return $qr && $appointment && $queue && $this->expireLocked($appointment, $queue, $qr);
            });
        }

        return $expired;
    }

    /** Caller holds row locks; also used by the scanner at the exact deadline. */
    public function expireLocked(Appointment $appointment, ClinicQueue $queue, PatientQrCode $qr): bool
    {
        if ($appointment->appointment_status !== 'awaiting_qr_scan'
            || $queue->queue_status !== 'awaiting_scan'
            || $qr->status !== 'active'
            || $queue->check_in_time !== null) {
            return false;
        }

        if (now()->lt($appointment->checkInDeadline())) {
            return false;
        }

        $expiredAt = now();
        $appointment->update([
            'appointment_status' => 'cancelled',
            'active_slot_key' => null,
            'missed_check_in_at' => $expiredAt,
        ]);
        $qr->update(['status' => 'revoked', 'revoked_at' => $expiredAt]);

        return true;
    }

    /** Caller holds row locks; revokes an awaiting QR scanned outside its valid date or slot window. */
    public function invalidateOutsideWindowLocked(Appointment $appointment, ClinicQueue $queue, PatientQrCode $qr): bool
    {
        if ($appointment->appointment_status !== 'awaiting_qr_scan'
            || $queue->queue_status !== 'awaiting_scan'
            || $qr->status !== 'active'
            || $queue->check_in_time !== null) {
            return false;
        }

        $invalidatedAt = now();
        $appointment->update([
            'appointment_status' => 'cancelled',
            'active_slot_key' => null,
            'missed_check_in_at' => $invalidatedAt,
        ]);
        $qr->update(['status' => 'revoked', 'revoked_at' => $invalidatedAt]);

        return true;
    }
}
