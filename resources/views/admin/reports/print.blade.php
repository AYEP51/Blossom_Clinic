<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic Report</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        body { background: #fff; }
        .print-page { width: min(100%, 920px); margin: 0 auto; padding: 24px; }
        .print-toolbar { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .print-report { break-inside: avoid; page-break-inside: avoid; margin-bottom: 18px; }
        @media print {
            .print-toolbar { display: none; }
            .print-page { width: 100%; padding: 0; }
            .print-report { page-break-after: always; }
            .print-report:last-child { page-break-after: auto; }
        }
    </style>
</head>
<body>
    <main class="print-page">
        @empty($download)
            <div class="print-toolbar">
                <a class="btn btn-secondary" href="{{ $backRoute ?? route('admin.reports.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <button class="btn btn-primary" onclick="window.print()">Print {{ $single ? 'Report' : 'All Reports' }}</button>
            </div>
        @endempty

        @foreach ($appointments as $appointment)
            <section class="report-sheet print-report">
                <div class="report-header">
                    <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
                    <div>
                        <h2>Consultation Report</h2>
                        <p class="muted">{{ $appointment->appointment_date->format('M d, Y') }} · {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                    </div>
                </div>

                <div class="report-grid">
                    <div class="report-section">
                        <h3>Patient</h3>
                        <p><strong>Name:</strong> {{ $appointment->patient->patient_name }}</p>
                        <p><strong>IC:</strong> {{ $appointment->patient->ic_number }}</p>
                        <p><strong>Phone:</strong> {{ $appointment->patient->phone_number }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Doctor</h3>
                        <p><strong>Name:</strong> {{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</p>
                        <p><strong>Specialization:</strong> {{ $appointment->doctor?->specialization ?? 'Assigned by queue' }}</p>
                        <p><strong>Room:</strong> {{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Diagnosis</h3>
                        <p>{{ $appointment->medicalRecord?->diagnosis ?? '-' }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Medicine</h3>
                        <p>{{ $appointment->medicalRecord?->medicine ?? '-' }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Treatment</h3>
                        <p>{{ $appointment->medicalRecord?->treatment ?? '-' }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Prescription</h3>
                        <p>{{ $appointment->medicalRecord?->prescription_record ?? '-' }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Payment</h3>
                        <p>{{ $appointment->payment?->payment_status ?? 'pending' }}</p>
                    </div>
                    <div class="report-section">
                        <h3>Follow Up</h3>
                        <p>{{ $appointment->medicalRecord?->follow_up_at?->format('M d, Y h:i A') ?? '-' }}</p>
                    </div>
                </div>
            </section>
        @endforeach
    </main>
</body>
</html>
