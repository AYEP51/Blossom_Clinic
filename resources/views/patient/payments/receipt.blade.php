<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Receipt - Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        body { background: #fdf6f9; color: #2b1824; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .receipt-page { width: min(100%, 820px); margin: 0 auto; padding: 24px; }
        .receipt-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        .receipt-sheet { background: #fff; border: 1px solid #ecd3df; border-radius: 18px; padding: 24px; box-shadow: 0 12px 32px rgba(154, 48, 88, .08); }
        .receipt-header { display: flex; justify-content: space-between; gap: 18px; border-bottom: 2px solid #f4d7e5; padding-bottom: 14px; margin-bottom: 16px; flex-wrap: wrap; }
        .receipt-brand { display: flex; align-items: center; gap: 12px; }
        .receipt-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .receipt-item { padding: 10px 12px; border: 1px solid #efdae4; border-radius: 12px; background: #fffafd; }
        .receipt-item span { display: block; color: #7a5c6c; font-size: 0.76rem; margin-bottom: 2px; }
        .receipt-total { margin-top: 16px; padding: 14px 16px; border-radius: 12px; background: #ecfdf5; border: 1px solid #86efac; color: #14532d; display: flex; justify-content: space-between; align-items: center; font-size: 1.05rem; }
        .receipt-footer { margin-top: 18px; padding-top: 12px; border-top: 1px dashed #dfbfd0; display: flex; justify-content: space-between; align-items: center; gap: 16px; font-size: .8rem; color: #6c5361; }
        @media print {
            body { background: #fff !important; }
            .receipt-toolbar { display: none !important; }
            .receipt-page { width: 100%; padding: 0; }
            .receipt-sheet { border: 1px solid #e6cad8; box-shadow: none; padding: 16px; }
        }
    </style>
</head>
<body>
    <main class="receipt-page">
        <div class="receipt-toolbar no-print">
            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}"><i data-lucide="arrow-left"></i> Back to Payments</a>
            <button class="btn btn-primary" type="button" onclick="window.print()"><i data-lucide="printer"></i> Print Receipt</button>
        </div>

        <section class="receipt-sheet">
            <div class="receipt-header">
                <div class="receipt-brand">
                    <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic" style="width:42px;height:42px;">
                    <div>
                        <h2 style="margin:0;color:#7a214b;">{{ config('clinic.name') }}</h2>
                        <p class="muted" style="margin:2px 0;">Payment Receipt</p>
                        <p class="muted" style="margin:0;font-size:.8rem;">{{ config('clinic.address') }}</p>
                    </div>
                </div>
                <div style="text-align:right;">
                    <span class="status-pill success">Paid</span>
                    <p style="margin:6px 0 2px;"><strong>Receipt #{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</strong></p>
                    <p class="muted" style="margin:0;font-size:.82rem;">{{ $payment->payment_date?->format('M d, Y h:i A') }}</p>
                </div>
            </div>

            <div class="receipt-grid">
                <div class="receipt-item"><span>Patient ID</span><strong>BC-{{ $appointment->patient->id }}</strong></div>
                <div class="receipt-item"><span>Patient Name</span><strong>{{ $appointment->patient->patient_name }}</strong></div>
                <div class="receipt-item"><span>Visit Type &amp; Date</span><strong>{{ $appointment->serviceTypeLabel() }} · {{ $appointment->appointment_date->format('M d, Y') }} ({{ $appointment->slotWindowLabel() }})</strong></div>
                <div class="receipt-item"><span>Doctor / Room</span><strong>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }} / {{ $appointment->queue?->room ?? $appointment->doctor?->room ?? 'Clinic Room' }}</strong></div>
                <div class="receipt-item"><span>Queue Number</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
                <div class="receipt-item"><span>Payment Method</span><strong>{{ $payment->payment_method }}@if($payment->payment_channel) ({{ $payment->payment_channel }})@endif</strong></div>
                <div class="receipt-item"><span>Reference</span><strong>{{ $payment->gateway_reference ?? 'PAY-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</strong></div>
                <div class="receipt-item"><span>Status</span><strong>{{ ucfirst($payment->payment_status) }}</strong></div>
            </div>

            <div class="receipt-total">
                <span>Total Paid</span>
                <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
            </div>

            <div class="receipt-footer">
                <span>Official Digital Receipt · Thank you for choosing Blossom Clinic</span>
                <strong style="color:#7a214b;font-family:Georgia,serif;font-style:italic;">Blossom Clinic</strong>
            </div>
        </section>
    </main>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <script>window.lucide && window.lucide.createIcons();</script>
</body>
</html>
