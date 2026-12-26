<?php
namespace App\Services;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class AppointmentPaymentService
{
    public function markPaid(Payment $payment, string $method = 'FPX Online Banking', ?\Carbon\CarbonInterface $paidAt = null): void
    {
        DB::transaction(function () use ($payment, $method, $paidAt) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $appointment = $payment->appointment()->with(['queue', 'medicalRecord'])->first();

            if ($payment->payment_status === 'paid') {
                // Keep appointment and queue status in sync if a prior update wrote payment_status directly.
                if ($appointment && $appointment->appointment_status !== 'cancelled' && $appointment->medicalRecord) {
                    $appointment->update(['appointment_status' => 'completed', 'active_slot_key' => null]);
                    if ($appointment->queue && $appointment->queue->queue_status !== 'completed') {
                        $appointment->queue->update(['queue_status' => 'completed']);
                    }
                }
                return;
            }

            if (! $appointment || ! $appointment->medicalRecord || $appointment->appointment_status === 'cancelled') {
                throw ValidationException::withMessages(['payment' => 'Payment is available after consultation is completed.']);
            }

            $payment->update([
                'payment_status' => 'paid',
                'payment_method' => $method,
                'payment_date' => $paidAt ?? now(),
                'cancelled_at' => null,
                'expires_at' => null,
            ]);
            $appointment->update(['appointment_status' => 'completed', 'active_slot_key' => null]);
            if ($appointment->queue) {
                $appointment->queue->update(['queue_status' => 'completed']);
            }
        });
    }
    public function cancel(Payment $payment, string $status = 'cancelled'): void
    {
        // Leaving checkout does not erase the clinical visit or its outstanding invoice.
        DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->payment_status !== 'pending') return;
            $payment->update(['cancelled_at'=>now(), 'expires_at'=>null]);
        });
    }
    public function cancelExpiredPendingPayments(): void
    {
        if (! app()->runningUnitTests() && ! \Illuminate\Support\Facades\Cache::add('clinic:cancel_expired_payments_lock', 1, 30)) {
            return;
        }
        Payment::where('payment_status','pending')->whereNotNull('expires_at')->where('expires_at','<',now())->get()->each(fn ($payment) => $this->cancel($payment));
    }
}
