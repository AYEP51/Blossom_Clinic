<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ClinicNoShowService
{
    /** Cancel only visits whose QR was never checked in by the slot start. */
    public function expireDue(): int
    {
        $now = now();
        $ids = Appointment::query()
            ->where('appointment_status', 'awaiting_qr_scan')
            ->whereHas('queue', fn ($query) => $query->where('queue_status', 'awaiting_scan')->whereNull('check_in_time'))
            ->whereHas('qrCode', fn ($query) => $query->where('status', 'active'))
            ->where(function ($query) use ($now) {
                $query->whereDate('appointment_date', '<', $now->toDateString())
                    ->orWhere(function ($query) use ($now) {
                        $query->whereDate('appointment_date', $now->toDateString())
                            ->whereTime('appointment_time', '<=', $now->format('H:i:s'));
                    });
            })
            ->orderBy('id')
            ->limit(50)
            ->pluck('id');

        $expired = 0;
        foreach ($ids as $id) {
            $expired += (int) DB::transaction(function () use ($id) {
                // Match the scanner's QR → appointment → queue lock order.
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

        $deadline = Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $appointment->appointment_date->format('Y-m-d') . ' ' . $appointment->appointment_time->format('H:i:s'),
            config('app.timezone')
        );
        if (now()->lt($deadline)) {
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
}
