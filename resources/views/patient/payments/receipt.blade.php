<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Payment Receipt - Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fdf6f9; color: #2b1824; font-family: system-ui, -apple-system, 'Segoe UI', Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .receipt-page { width: min(100%, 600px); margin: 0 auto; padding: 10px; }
        .receipt-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; }
        .receipt-toolbar .btn { padding: 5px 11px; font-size: 11.5px; min-height: 30px; border-radius: 999px; white-space: nowrap; }
        .receipt-sheet { background: #fff; border: 1px solid #e7ccd9; border-radius: 12px; padding: 12px 13px; box-shadow: 0 6px 18px rgba(154, 48, 88, .05); overflow: hidden; }
        .receipt-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; border-bottom: 1.5px solid #f2d5e3; padding-bottom: 8px; margin-bottom: 8px; }
        .receipt-brand { display: flex; align-items: center; gap: 8px; min-width: 0; flex: 1 1 auto; }
        .receipt-brand img { width: 42px; height: 42px; flex: 0 0 42px; object-fit: contain; display: block; }
        .receipt-brand h2 { margin: 0; font-size: 14px; color: #7a214b; line-height: 1.15; }
        .receipt-brand p { margin: 1px 0 0; font-size: 10px; color: #6c5361; line-height: 1.25; overflow-wrap: anywhere; }
        .receipt-meta { text-align: right; flex: 0 0 auto; }
        .receipt-meta .status-pill { padding: 2px 7px; font-size: 9.5px; }
        .receipt-meta strong { display: block; margin-top: 3px; font-size: 11px; color: #2b1824; }
        .receipt-meta small { display: block; font-size: 9.5px; color: #6c5361; }
        .receipt-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .receipt-table th, .receipt-table td { border: 1px solid #ebd7e1; padding: 5px 7px; font-size: 11px; line-height: 1.26; text-align: left; vertical-align: middle; word-break: break-word; overflow-wrap: anywhere; }
        .receipt-table th { width: 34%; background: #fff5fa; color: #6e4c5e; font-weight: 600; font-size: 10px; }
        .receipt-table td { font-weight: 700; color: #2b1824; }
        .receipt-total { margin-top: 8px; padding: 7px 10px; border-radius: 9px; background: #ecfdf5; border: 1px solid #86efac; color: #14532d; display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 800; }
        .receipt-footer { margin-top: 8px; padding-top: 7px; border-top: 1px dashed #dfbfd0; display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 9.5px; color: #6c5361; flex-wrap: wrap; }
        @media(max-width:480px) {
            .receipt-page { padding: 7px; }
            .receipt-sheet { padding: 9px 10px; border-radius: 10px; }
            .receipt-brand h2 { font-size: 12.5px; }
            .receipt-brand p { font-size: 9px; }
            .receipt-table th, .receipt-table td { padding: 4px 5px; font-size: 10px; }
            .receipt-table th { width: 36%; font-size: 9.2px; }
            .receipt-total { font-size: 11.5px; padding: 6px 9px; }
        }
        @media print {
            body { background: #fff !important; }
            .receipt-toolbar { display: none !important; }
            .receipt-page { width: 100%; max-width: 100%; padding: 0; }
            .receipt-sheet { border: 1px solid #e6cad8; box-shadow: none; padding: 12px; }
        }
    </style>
</head>
<body>
    <main class="receipt-page">
        <div class="receipt-toolbar no-print">
            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
            <button class="btn btn-primary btn-icon-only" type="button" onclick="window.print()" title="Print Receipt" aria-label="Print Receipt" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:999px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg></button>
        </div>

        <section class="receipt-sheet">
            <div class="receipt-header">
                <div class="receipt-brand">
                    <img src="{{ asset('images/blossom-logo-pdf.png') }}" alt="Blossom Clinic" width="42" height="42">
                    <div>
                        <h2>{{ config('clinic.name') }}</h2>
                        <p>Payment Receipt · {{ config('clinic.address') }}</p>
                    </div>
                </div>
                <div class="receipt-meta">
                    <span class="status-pill success">Paid</span>
                    <strong>#{{ str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</strong>
                    <small>{{ $payment->payment_date?->format('d M Y, h:i A') }}</small>
                </div>
            </div>

            <table class="receipt-table">
                <tbody>
                    <tr><th>Patient ID</th><td>BC-{{ $appointment->patient->id }}</td></tr>
                    <tr><th>Patient Name</th><td>{{ $appointment->patient->patient_name }}</td></tr>
                    <tr><th>Visit Type &amp; Date</th><td>{{ $appointment->serviceTypeLabel() }} · {{ $appointment->appointment_date->format('d M Y') }} ({{ $appointment->slotWindowLabel() }})</td></tr>
                    <tr><th>Doctor / Room</th><td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }} / {{ $appointment->queue?->room ?? $appointment->doctor?->room ?? 'Clinic Room' }}</td></tr>
                    <tr><th>Queue Number</th><td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td></tr>
                    <tr><th>Payment Method</th><td>{{ $payment->payment_method }}@if($payment->payment_channel) ({{ $payment->payment_channel }})@endif</td></tr>
                    <tr><th>Reference</th><td>{{ $payment->gateway_reference ?? 'PAY-' . str_pad($payment->id, 6, '0', STR_PAD_LEFT) }}</td></tr>
                    <tr><th>Status</th><td>{{ ucfirst($payment->payment_status) }}</td></tr>
                </tbody>
            </table>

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
