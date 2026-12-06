<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Receipt - Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        body { background: #f8fafc; }
        .receipt-page { width: min(100%, 860px); margin: 0 auto; padding: 28px; }
        .receipt-toolbar { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .receipt-sheet { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 28px; }
        .receipt-header { display: flex; justify-content: space-between; gap: 20px; border-bottom: 1px solid #e5e7eb; padding-bottom: 18px; margin-bottom: 18px; }
        .receipt-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .receipt-item { padding: 12px; border: 1px solid #e5e7eb; border-radius: 8px; }
        .receipt-item span { display: block; color: #64748b; font-size: 0.8rem; margin-bottom: 4px; }
        .receipt-total { margin-top: 18px; padding: 16px; border-radius: 8px; background: #ecfeff; display: flex; justify-content: space-between; align-items: center; }
        @media print {
            body { background: #fff; }
            .receipt-toolbar { display: none; }
            .receipt-page { width: 100%; padding: 0; }
            .receipt-sheet { border: 0; }
        }
    </style>
</head>
<body>
    <main class="receipt-page">
        <div class="receipt-toolbar">
            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}"><i data-lucide="arrow-left"></i> Back</a>
            <button class="btn btn-primary" onclick="window.print()"><i data-lucide="printer"></i> Print Receipt</button>
        </div>

        <!-- Patient payment receipt: edit this view to change receipt layout or clinic receipt text. -->
        <section class="receipt-sheet">
            <div class="receipt-header">
                <div>
                    <h2>{{ config('clinic.name') }}</h2>
                    <p class="muted">Payment Receipt</p>
                    <p class="muted">{{ config('clinic.address') }}</p>
                    @if($payment->gateway_provider === 'Blossom Hosted FPX')
                        <p class="muted">Test transaction &middot; no real charge.</p>
                    @endif
                </div>
                <div>
                    <span class="status-pill success">Paid</span>
                    <p><strong>Receipt #{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</strong></p>
                    <p class="muted">{{ $payment->payment_date?->format('M d, Y h:i A') }}</p>
                </div>
            </div>

            <div class="receipt-grid">
                <div class="receipt-item"><span>Patient ID</span><strong>#{{ $appointment->patient->id }}</strong></div>
                <div class="receipt-item"><span>Patient Name</span><strong>{{ $appointment->patient->patient_name }}</strong></div>
                <div class="receipt-item"><span>Appointment</span><strong>{{ $appointment->appointment_date->format('M d, Y') }} at {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</strong></div>
                <div class="receipt-item"><span>Doctor / Room</span><strong>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }} / {{ $appointment->queue?->room ?? $appointment->doctor?->room ?? 'Pending doctor' }}</strong></div>
                <div class="receipt-item"><span>Queue Number</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
                <div class="receipt-item"><span>Payment Method</span><strong>{{ $payment->payment_method }}</strong></div>
                <div class="receipt-item"><span>Reference</span><strong>{{ $payment->gateway_reference ?? 'PAY-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
                <div class="receipt-item"><span>Status</span><strong>{{ ucfirst($payment->payment_status) }}</strong></div>
            </div>

            <div class="receipt-total">
                <span>Total Paid</span>
                <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
            </div>
        </section>
    </main>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <script>window.lucide && window.lucide.createIcons();</script>
</body>
</html>
