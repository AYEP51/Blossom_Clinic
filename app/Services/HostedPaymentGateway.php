<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class HostedPaymentGateway
{
    public function createCheckout(Payment $payment): Payment
    {
        $payment->loadMissing('appointment.patient', 'appointment.doctor');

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
                    'description' => 'Blossom Clinic appointment with ' . $payment->appointment->doctor->doctor_name,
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
        return $payment->gateway_provider === 'Blossom Hosted FPX' || ! $this->billplzConfigured();
    }

    private function billplzConfigured(): bool
    {
        return filled(config('services.billplz.api_key')) && filled(config('services.billplz.collection_id'));
    }
}
