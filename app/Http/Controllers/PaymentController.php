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
        // Checkout page: opens the local demonstration or real gateway link.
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
            abort_if(config('deployment.mode') === 'fyp', 409, 'Live banking is disabled for this FYP deployment.');
            return redirect()->away($payment->checkout_url);
        }

        abort_unless(app(HostedPaymentGateway::class)->allowsLocalCheckout(), 503, 'The clinic payment gateway is not configured. Please contact reception.');
        return view('patient.payments.checkout', [
            'payment' => $payment,
            'appointment' => $payment->appointment,
            'banks' => ['Maybank2u', 'CIMB Clicks', 'Public Bank', 'RHB Now', 'Hong Leong Connect', 'Bank Islam', 'AmOnline'],
        ]);
    }

    public function sendPaymentOtp(Request $request, Payment $payment)
    {
        abort_unless(app(HostedPaymentGateway::class)->allowsLocalCheckout() && app(HostedPaymentGateway::class)->usingLocalCheckout($payment), 403);
        $this->authorizePayment($payment);
        abort_unless($payment->payment_status === 'pending', 409);
        $validated = $request->validate([
            'bank' => ['required', 'string', 'max:80'],
            'fpx_username' => ['nullable', 'string', 'max:80'],
            'fpx_pin' => ['nullable', 'string', 'max:80'],
        ]);

        $otp = (string) random_int(100000, 999999);
        $expiresAt = time() + 300;
        $username = $validated['fpx_username'] ?? session('payment_username_' . $payment->id);
        session([
            'payment_otp_' . $payment->id => $otp,
            'payment_otp_expires_' . $payment->id => $expiresAt,
            'payment_otp_attempts_' . $payment->id => 0,
            'payment_bank_' . $payment->id => $validated['bank'],
            'payment_username_' . $payment->id => $username,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'otp' => $otp,
                'expires_at' => $expiresAt,
                'username' => $username ?: 'Authorized User',
                'bank' => $validated['bank'],
                'amount' => number_format((float) $payment->payment_amount, 2),
                'message' => '6-digit TAC code sent.',
            ]);
        }

        return back()->with('payment_otp_demo', $otp)
            ->with('status', 'Bank credentials verified (simulated FYP gateway). Enter the 6-digit TAC code below to complete payment.');
    }

    public function completeLocalCheckout(Request $request, Payment $payment, AppointmentPaymentService $payments)
    {
        abort_unless(app(HostedPaymentGateway::class)->allowsLocalCheckout() && app(HostedPaymentGateway::class)->usingLocalCheckout($payment), 403);
        // Local demonstration: verifies the on-screen code and settles the test invoice.
        $this->authorizePayment($payment);
        $payment->refresh()->load('appointment.queue');
        abort_unless($payment->payment_status === 'pending', 409);

        $request->validate([
            'bank' => ['required', 'string', 'max:80'],
            'otp' => ['required', 'digits:6'],
        ]);

        $sessionOtp = session('payment_otp_' . $payment->id);
        $attemptsKey = 'payment_otp_attempts_' . $payment->id;
        $attempts = (int) session($attemptsKey, 0);

        if (! $sessionOtp || $attempts >= 5 || time() > session('payment_otp_expires_' . $payment->id, 0)) {
            session()->forget([
                'payment_otp_' . $payment->id,
                'payment_otp_expires_' . $payment->id,
                $attemptsKey,
            ]);

            return back()
                ->withInput($request->except('otp'))
                ->withErrors(['otp' => 'Verification code expired or exceeded attempts. Request a new code.']);
        }

        if (! hash_equals((string) $sessionOtp, (string) $request->otp)) {
            $attempts++;
            session([$attemptsKey => $attempts]);
            if ($attempts >= 5) {
                session()->forget([
                    'payment_otp_' . $payment->id,
                    'payment_otp_expires_' . $payment->id,
                    $attemptsKey,
                ]);
            }

            return back()
                ->withInput($request->except('otp'))
                ->withErrors(['otp' => 'Invalid or expired code. Select Get verification code and enter the new code.']);
        }

        session()->forget([
            'payment_otp_' . $payment->id,
            'payment_otp_expires_' . $payment->id,
            $attemptsKey,
            'payment_bank_' . $payment->id,
            'payment_username_' . $payment->id,
        ]);

        $payments->markPaid($payment, 'FPX Online Banking (' . $request->bank . ')');

        return redirect()->route('patient.queue.status', $payment->appointment)
            ->with('status', 'Payment successful. Your visit is complete and your receipt is ready.');
    }

    public function cancelLocalCheckout(Payment $payment, AppointmentPaymentService $payments)
    {
        // Cancel payment function: cancels payment and releases the appointment slot.
        $this->authorizePayment($payment);
        $payments->cancel($payment);

        return redirect()->route('patient.appointments.index')->with('status', 'Checkout cancelled. Your invoice remains available to pay later.');
    }

    public function gatewayReturn(Request $request, Payment $payment, AppointmentPaymentService $payments)
    {
        // Gateway return function: handles user coming back from external payment page.
        $this->authorizePayment($payment);
        if ($payment->fresh()->payment_status === 'paid') {
            $payments->markPaid($payment, 'FPX Online Banking');

            return redirect()->route('patient.queue.status', $payment->appointment)
                ->with('status', 'Payment successful. Your visit is complete and your receipt is ready.');
        }

        $payments->cancel($payment);

        return redirect()->route('patient.appointments.index')->with('status', 'Payment is awaiting confirmation. Your invoice remains available.');
    }

    public function billplzCallback(Request $request, AppointmentPaymentService $payments)
    {
        abort_if(config('deployment.mode') === 'fyp', 403, 'Live callbacks are disabled in FYP mode.');

        // Billplz callback function: updates payment status from real payment gateway.
        abort_unless(\App\Support\BillplzSignature::valid($request->all(), (string) config('services.billplz.signature_key')), 403, 'Invalid payment signature.');
        $reference = $request->input('id') ?? $request->input('billplz.id') ?? $request->input('reference_1');
        $payment = Payment::where('gateway_reference', $reference)->first();

        if (! $payment) {
            return response('Payment reference not found.', 404);
        }

        abort_unless($payment->gateway_provider === 'Billplz FPX', 403, 'Invalid payment gateway provider.');

        $paid = filter_var($request->input('paid', $request->input('billplz.paid', false)), FILTER_VALIDATE_BOOLEAN);
        if ($paid && (int) $request->input('paid_amount', $request->input('amount', 0)) >= (int) round($payment->payment_amount * 100)) {
            $payments->markPaid($payment, 'FPX Online Banking');
        } else {
            $payments->cancel($payment);
        }

        return response('OK');
    }

    private function authorizePayment(Payment $payment): void
    {
        // Payment security check: patient can only access their own payment.
        $payment->loadMissing('appointment.patient.user');

        abort_if($payment->appointment->patient->user_id !== auth()->id(), 403);
        abort_unless($payment->appointment->medicalRecord, 409, 'Consultation must be completed before payment.');
    }

    public function confirmLocalCheckout(Request $request, Payment $payment)
    {
        abort_unless(app(HostedPaymentGateway::class)->allowsLocalCheckout() && app(HostedPaymentGateway::class)->usingLocalCheckout($payment), 403);
        $this->authorizePayment($payment);
        abort_unless($payment->payment_status === 'pending', 409);

        if ($request->isMethod('post')) {
            $request->validate(['bank' => ['required', 'string', 'max:80']]);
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
