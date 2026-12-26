<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\AppointmentPaymentService;
use App\Services\GoogleClinicMail;
use App\Services\HostedPaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

    public function sendPaymentOtp(Request $request, Payment $payment, GoogleClinicMail $gmail)
    {
        abort_unless(app(HostedPaymentGateway::class)->allowsLocalCheckout() && app(HostedPaymentGateway::class)->usingLocalCheckout($payment), 403);
        $this->authorizePayment($payment);
        abort_unless($payment->payment_status === 'pending', 409);
        $validated = $request->validate([
            'bank' => ['required', 'string', 'max:80'],
            'fpx_username' => ['nullable', 'string', 'max:80'],
            'fpx_pin' => ['nullable', 'string', 'max:80'],
        ]);

        $payment->loadMissing('appointment.patient');
        $recipientEmail = Str::lower(trim((string) ($request->user()?->email ?: $payment->appointment?->patient?->email)));
        $validEmail = filter_var($recipientEmail, FILTER_VALIDATE_EMAIL) !== false;
        if (! $validEmail || (! app()->runningUnitTests() && ! str_ends_with($recipientEmail, '@gmail.com'))) {
            $errorMsg = 'Please use a valid registered Gmail address to receive the 6-digit bank verification code.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errorMsg], 422);
            }

            return back()->withInput($request->except('fpx_pin'))->withErrors(['otp' => $errorMsg]);
        }

        $otp = (string) random_int(100000, 999999);
        $expiresAt = time() + 300;
        $amount = number_format((float) $payment->payment_amount, 2);
        $username = $validated['fpx_username'] ?? session('payment_username_' . $payment->id);
        $bank = $validated['bank'];

        try {
            $gmail->send(
                $recipientEmail,
                "Blossom Clinic · {$bank} Verification Code (TAC)",
                "Your Blossom Clinic {$bank} FPX verification code (TAC) is: {$otp}\n\n"
                . "Payable Amount: RM {$amount}\n"
                . "Reference: " . ($payment->gateway_reference ?: ('INV-' . $payment->id)) . "\n\n"
                . "This code expires in 5 minutes. Do not share this code with anyone.\n"
                . "If you did not request this payment authorization, please ignore this email."
            );
        } catch (\Throwable $e) {
            report($e);
            session()->forget([
                'payment_otp_' . $payment->id,
                'payment_otp_expires_' . $payment->id,
                'payment_otp_attempts_' . $payment->id,
                'payment_otp_email_' . $payment->id,
            ]);
            $errorMsg = 'Unable to send verification code to your Gmail right now. Please try again in a moment.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $errorMsg], 503);
            }

            return back()->withInput($request->except('fpx_pin'))->withErrors(['otp' => $errorMsg]);
        }

        $maskedEmail = self::maskEmailAddress($recipientEmail);

        session([
            'payment_otp_' . $payment->id => $otp,
            'payment_otp_expires_' . $payment->id => $expiresAt,
            'payment_otp_attempts_' . $payment->id => 0,
            'payment_bank_' . $payment->id => $bank,
            'payment_username_' . $payment->id => $username,
            'payment_otp_email_' . $payment->id => $maskedEmail,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'expires_at' => $expiresAt,
                'email' => $maskedEmail,
                'username' => $username ?: 'Authorized User',
                'bank' => $bank,
                'amount' => $amount,
                'message' => '6-digit TAC code sent to ' . $maskedEmail . '.',
            ]);
        }

        return back()->with('status', '6-digit TAC code sent to ' . $maskedEmail . '. Check your Gmail inbox to complete payment.');
    }

    public static function maskEmailAddress(?string $email): string
    {
        $email = trim((string) $email);
        if ($email === '' || ! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $len = mb_strlen($local);
        if ($len <= 1) {
            return '*@' . $domain;
        }

        $visible = $len <= 5 ? 1 : 2;
        return str_repeat('*', max(1, $len - $visible)) . mb_substr($local, -$visible) . '@' . $domain;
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
            'payment_otp_email_' . $payment->id,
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
