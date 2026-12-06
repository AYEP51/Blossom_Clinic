<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class HostedPaymentGateway
{
    public function createCheckout(Payment $payment): Payment
    {
        abort_if(config('deployment.mode') === 'fyp' && $payment->gateway_provider === 'Billplz FPX', 409,
            'A live gateway invoice cannot be used for an FYP test payment.');
        // Create checkout function: prepares real Billplz FPX or local hosted checkout.
        $payment->loadMissing('appointment.patient', 'appointment.doctor');

        abort_if(! $this->billplzConfigured() && ! $this->allowsLocalCheckout(), 503,
            'The clinic payment gateway is not configured. Please contact reception.');

        if ($payment->checkout_url && $payment->gateway_provider === 'Billplz FPX') return $payment;
        $reference = $payment->gateway_reference ?: 'BCPAY-' . Str::upper(Str::random(12));
        $expiresAt = now()->addMinutes(15);

        if ($this->billplzConfigured()) {
            $response = Http::withBasicAuth(config('services.billplz.api_key'), '')
                ->asForm()
                ->post(rtrim(config('services.billplz.base_url'), '/') . '/api/v3/bills', [
                    'collection_id' => config('services.billplz.collection_id'),
                    'email' => $payment->appointment->patient->email,
                    'name' => $payment->appointment->patient->patient_name,
                    'amount' => (int) round($payment->payment_amount * 100),
                    'callback_url' => route('payment.billplz.callback'),
                    'redirect_url' => route('patient.payment.return', $payment),
                    'description' => 'Blossom Clinic same-day consultation queue',
                    'reference_1_label' => 'Payment Reference',
                    'reference_1' => $reference,
                ]);

            $response->throw();
            $bill = $response->json();

            $payment->update([
                'payment_method' => 'FPX Online Banking',
                'gateway_provider' => 'Billplz FPX',
                'gateway_reference' => $bill['id'] ?? $reference,
                'checkout_url' => $bill['url'] ?? null,
                'expires_at' => $expiresAt,
                'cancelled_at' => null,
            ]);

            return $payment->refresh();
        }

        $payment->update([
            'payment_method' => 'FPX Online Banking',
            'gateway_provider' => 'Blossom Hosted FPX',
            'gateway_reference' => $reference,
            'checkout_url' => route('patient.payment.checkout', $payment),
            'expires_at' => $expiresAt,
            'cancelled_at' => null,
        ]);

        return $payment->refresh();
    }

    public function usingLocalCheckout(Payment $payment): bool
    {
        if ($payment->gateway_provider === 'Billplz FPX') return false;
        // Local checkout check: true when real Billplz keys are not configured.
        return $payment->gateway_provider === 'Blossom Hosted FPX' || ! $this->billplzConfigured();
    }

    public function allowsLocalCheckout(): bool
    {
        return app()->environment(['local', 'testing']) || config('deployment.mode') === 'fyp';
    }

    private function billplzConfigured(): bool
    {
        // Billplz setup check: confirms real payment API credentials exist.
        return config('deployment.mode') !== 'fyp'
            && filled(config('services.billplz.api_key'))
            && filled(config('services.billplz.collection_id'))
            && filled(config('services.billplz.signature_key'));
    }
}
