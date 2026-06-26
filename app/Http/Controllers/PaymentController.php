<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\AppointmentPaymentService;
use App\Services\HostedPaymentGateway;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function checkout(Payment $payment, AppointmentPaymentService $payments, HostedPaymentGateway $gateway)
    {
        $this->authorizePayment($payment);
        $payments->cancelExpiredPendingPayments();
        $payment->refresh()->load(['appointment.patient', 'appointment.doctor', 'appointment.queue']);

        if ($payment->payment_status === 'paid') {
            return redirect()->route('patient.queue.activation', $payment->appointment);
        }

        if ($payment->payment_status !== 'pending') {
            return redirect()->route('patient.appointments.index')->with('status', 'This payment session is no longer active. Please book a new appointment slot.');
        }

        if (! $gateway->usingLocalCheckout($payment) && $payment->checkout_url) {
            return redirect()->away($payment->checkout_url);
        }

        return view('patient.payments.checkout', [
            'payment' => $payment,
            'appointment' => $payment->appointment,
            'banks' => ['Maybank2u', 'CIMB Clicks', 'Public Bank', 'RHB Now', 'Hong Leong Connect', 'Bank Islam', 'AmOnline'],
        ]);
    }

    public function completeLocalCheckout(Request $request, Payment $payment, AppointmentPaymentService $payments)
    {
        $this->authorizePayment($payment);
        $payment->refresh()->load('appointment.queue');

        if ($payment->payment_status !== 'pending' || ($payment->expires_at && $payment->expires_at->isPast())) {
            $payments->cancel($payment);

            return redirect()->route('patient.appointments.index')->with('status', 'Payment session expired. The appointment slot has been released.');
        }

        $request->validate([
            'bank' => ['required', 'string', 'max:80'],
        ]);

        $payments->markPaid($payment, 'FPX Online Banking');

        return redirect()->route('patient.queue.activation', $payment->appointment)->with('status', 'Payment successful. Your attendance QR is ready for clinic check-in.');
    }

    public function cancelLocalCheckout(Payment $payment, AppointmentPaymentService $payments)
    {
        $this->authorizePayment($payment);
        $payments->cancel($payment);

        return redirect()->route('patient.appointments.index')->with('status', 'Payment cancelled. The appointment slot has been released.');
    }

    public function gatewayReturn(Request $request, Payment $payment, AppointmentPaymentService $payments)
    {
        $this->authorizePayment($payment);
        $paid = filter_var($request->input('paid', $request->input('billplz.paid', false)), FILTER_VALIDATE_BOOLEAN);

        if ($paid || $payment->fresh()->payment_status === 'paid') {
            $payments->markPaid($payment, 'FPX Online Banking');

            return redirect()->route('patient.queue.activation', $payment->appointment)->with('status', 'Payment successful. Your attendance QR is ready for clinic check-in.');
        }

        $payments->cancel($payment);

        return redirect()->route('patient.appointments.index')->with('status', 'Payment was not completed. The appointment slot has been released.');
    }

    public function billplzCallback(Request $request, AppointmentPaymentService $payments)
    {
        $reference = $request->input('id') ?? $request->input('billplz.id') ?? $request->input('reference_1');
        $payment = Payment::where('gateway_reference', $reference)->first();

        if (! $payment) {
            return response('Payment reference not found.', 404);
        }

        $paid = filter_var($request->input('paid', $request->input('billplz.paid', false)), FILTER_VALIDATE_BOOLEAN);
        $paid ? $payments->markPaid($payment, 'FPX Online Banking') : $payments->cancel($payment);

        return response('OK');
    }

    private function authorizePayment(Payment $payment): void
    {
        $payment->loadMissing('appointment.patient.user');

        abort_if($payment->appointment->patient->user_id !== auth()->id(), 403);
    }
}
