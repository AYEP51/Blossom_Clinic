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
        // Checkout page: opens the local FPX-style payment screen or real gateway link.
        $this->authorizePayment($payment);
        $payments->cancelExpiredPendingPayments();
        $payment->refresh()->load(['appointment.patient', 'appointment.doctor', 'appointment.queue']);

        if ($payment->payment_status === 'paid') {
            return redirect()->route('patient.queue.index');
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

    public function sendPaymentOtp(Request $request, Payment $payment)
{
    // Payment OTP function: creates demo OTP code for online banking confirmation.
    $this->authorizePayment($payment);

    $request->validate([
        'bank' => ['required', 'string', 'max:80'],
        'bank_username' => ['required', 'string', 'max:80'],
        'bank_password' => ['required', 'string', 'max:80'],
    ]);

    $otp = (string) random_int(100000, 999999);

    session([
        'payment_otp_' . $payment->id => $otp,
        'payment_bank_' . $payment->id => $request->bank,
        'payment_bank_username_' . $payment->id => $request->bank_username,
    ]);

    return back()
        ->withInput()
        ->with('payment_otp_demo', $otp)
        ->with('status', 'OTP code has been generated for payment authentication.');
}

    public function completeLocalCheckout(Request $request, Payment $payment, AppointmentPaymentService $payments)
    {
        // Complete payment function: verifies OTP, marks payment paid, and activates queue.
        $this->authorizePayment($payment);
        $payment->refresh()->load('appointment.queue');

       $request->validate([
    'bank' => ['required', 'string', 'max:80'],
    'bank_username' => ['required', 'string', 'max:80'],
    'bank_password' => ['required', 'string', 'max:80'],
    'otp' => ['required', 'digits:6'],
]);

$sessionOtp = session('payment_otp_' . $payment->id);

if (! $sessionOtp || $request->otp !== $sessionOtp) {
    return back()
        ->withInput()
        ->withErrors(['otp' => 'Invalid OTP code. Please click Send OTP Code and enter the correct code.']);
}

session()->forget([
    'payment_otp_' . $payment->id,
    'payment_bank_' . $payment->id,
    'payment_bank_username_' . $payment->id,
]);

        $payments->markPaid($payment, 'FPX Online Banking');

        return redirect()->route('patient.queue.status', $payment->appointment)
            ->with('status', 'Payment successful. Your booking QR code is ready to show at the clinic.');
    }

    public function cancelLocalCheckout(Payment $payment, AppointmentPaymentService $payments)
    {
        // Cancel payment function: cancels payment and releases the appointment slot.
        $this->authorizePayment($payment);
        $payments->cancel($payment);

        return redirect()->route('patient.appointments.index')->with('status', 'Payment cancelled. The appointment slot has been released.');
    }

    public function gatewayReturn(Request $request, Payment $payment, AppointmentPaymentService $payments)
    {
        // Gateway return function: handles user coming back from external payment page.
        $this->authorizePayment($payment);
        $paid = filter_var($request->input('paid', $request->input('billplz.paid', false)), FILTER_VALIDATE_BOOLEAN);

        if ($paid || $payment->fresh()->payment_status === 'paid') {
            $payments->markPaid($payment, 'FPX Online Banking');

            return redirect()->route('patient.queue.status', $payment->appointment)
                ->with('status', 'Payment successful. Your booking QR code is ready to show at the clinic.');
        }

        $payments->cancel($payment);

        return redirect()->route('patient.appointments.index')->with('status', 'Payment was not completed. The appointment slot has been released.');
    }

    public function billplzCallback(Request $request, AppointmentPaymentService $payments)
    {
        // Billplz callback function: updates payment status from real payment gateway.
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
        // Payment security check: patient can only access their own payment.
        $payment->loadMissing('appointment.patient.user');

        abort_if($payment->appointment->patient->user_id !== auth()->id(), 403);
    }

   public function confirmLocalCheckout(Request $request, Payment $payment)
{
    // Confirm checkout page: confirms selected bank before OTP/payment completion.
    $this->authorizePayment($payment);

    if ($request->isMethod('post')) {
        $request->validate([
            'bank' => ['required', 'string', 'max:80'],
        ]);

        session(['payment_bank_' . $payment->id => $request->bank]);
    }

    $bank = session('payment_bank_' . $payment->id);

    if (! $bank) {
        return redirect()->route('patient.payment.checkout', $payment)
            ->withErrors(['bank' => 'Please choose your bank first.']);
    }

    $payment->refresh()->load(['appointment.patient', 'appointment.doctor', 'appointment.queue']);

    return view('patient.payments.confirmCheckout', [
        'payment' => $payment,
        'appointment' => $payment->appointment,
        'bank' => $bank,
    ]);
}
}
