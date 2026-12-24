<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\PatientQrCode;
use App\Support\ClinicHours;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ClinicNoShowService
{
    /** Cancel overdue un-scanned visits and enforce 10:00–10:30 PM clinic session cutoffs. */
    public function expireDue(bool $force = false): int
    {
        if (! $force && ! app()->runningUnitTests() && ! Cache::add('clinic:expire_due_lock', 1, 30)) {
            return 0;
        }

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

        $expired += $this->closeEndedSessions();

        return $expired;
    }

    /**
     * Enforce end-of-slot and 10:30 PM end-of-day clinic closeout:
     * - Past dates: cancel any leftover awaiting/waiting/called/in_consultation visits.
     * - Grace window (22:00–22:29 Mon–Sat): cancel uncalled waiting visits from slots before 20:00-22:00.
     * - After 22:30 MYT: cancel all remaining today's active/waiting visits and clear the active station patient.
     * - Never cancels today's scheduled bookings before 08:00 AM.
     */
    public function closeEndedSessions(): int
    {
        $klNow = ClinicHours::now();
        $today = $klNow->toDateString();
        $cancelled = 0;

        // 1. Cancel any leftover active/uncalled appointments from previous dates.
        $pastIds = Appointment::query()
            ->whereDate('appointment_date', '<', $today)
            ->whereIn('appointment_status', ['awaiting_qr_scan', 'waiting', 'called', 'in_consultation'])
            ->orderBy('id')
            ->limit(100)
            ->pluck('id');

        foreach ($pastIds as $id) {
            $cancelled += (int) $this->cancelMissedSessionById((int) $id);
        }

        // 2. Enforce 30-minute post-slot grace window for earlier 2-hour slots today (exclude 20:00-22:00 so doctor can finish past 10:00 PM).
        $expiredSlotIds = Appointment::query()
            ->whereDate('appointment_date', $today)
            ->where('appointment_status', 'waiting')
            ->whereHas('queue', fn ($q) => $q->where('queue_status', 'waiting'))
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'appointment_date', 'slot_window', 'appointment_time'])
            ->filter(fn (Appointment $a) => $a->resolvedSlotWindow() !== '20:00-22:00' && $klNow->gte($a->checkInDeadline()->addMinutes(30)))
            ->pluck('id');

        foreach ($expiredSlotIds as $id) {
            $cancelled += (int) $this->cancelMissedSessionById((int) $id);
        }

        // 3. At/after 22:00 MYT: cancel un-scanned awaiting bookings (zero new entries after 10 PM).
        //    Keep already checked-in 20:00-22:00 patients alive so Doctor can finish calling & completing them past 10:00/10:30 PM.
        if ($klNow->hour >= 22) {
            $awaitingIds = Appointment::query()
                ->whereDate('appointment_date', $today)
                ->where('appointment_status', 'awaiting_qr_scan')
                ->orderBy('id')
                ->limit(100)
                ->pluck('id');

            foreach ($awaitingIds as $id) {
                $cancelled += (int) $this->cancelMissedSessionById((int) $id);
            }
        }

        // 4. At/after 22:30 MYT: clear IoT hardware station so Staff station shuts down cleanly at 10:30 PM.
        if ($klNow->hour > 22 || ($klNow->hour === 22 && $klNow->minute >= 30)) {
            if (DB::getSchemaBuilder()->hasTable('iot_stations')) {
                DB::table('iot_stations')->where('id', 1)
                    ->where(function ($q) {
                        $q->whereNotNull('appointment_id')->orWhere('sensor_active', true)->orWhere('status', '!=', 'ready');
                    })
                    ->update([
                        'appointment_id' => null,
                        'sensor_active' => false,
                        'qr_visible' => false,
                        'status' => 'ready',
                        'scanned_at' => null,
                        'measured_at' => null,
                        'updated_at' => now(),
                    ]);
            }
        }

        return $cancelled;
    }

    private function cancelMissedSessionById(int $appointmentId): bool
    {
        return DB::transaction(function () use ($appointmentId) {
            $qr = PatientQrCode::where('appointment_id', $appointmentId)->lockForUpdate()->first();
            $appointment = Appointment::whereKey($appointmentId)->lockForUpdate()->first();
            $queue = ClinicQueue::where('appointment_id', $appointmentId)->lockForUpdate()->first();

            if (! $appointment || in_array($appointment->appointment_status, ['completed', 'cancelled', 'payment_required'], true)) {
                return false;
            }

            $closedAt = now();
            $appointment->update([
                'appointment_status' => 'cancelled',
                'active_slot_key' => null,
                'missed_check_in_at' => $appointment->missed_check_in_at ?? $closedAt,
            ]);

            if ($qr && $qr->status === 'active') {
                $qr->update(['status' => 'revoked', 'revoked_at' => $closedAt]);
            }

            return true;
        });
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
