@extends('layouts.app')

@section('title', 'Appointment Details - Blossom Clinic')
@section('eyebrow', 'Patient / Appointment Detail')
@section('page_title', 'Appointment Details')

@section('content')
    @php($scr = $appointment->screening)
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('patient.appointments.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <h2 style="margin:0;">{{ $appointment->serviceTypeLabel() }}</h2>
                    <span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->careStatus() }}</span>
                </div>
                <div class="action-bar" style="gap:5px;">
                    @if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'pending')
                        <a class="btn btn-primary btn-compact" href="{{ route('patient.payment', $appointment) }}"><i data-lucide="credit-card" aria-hidden="true"></i> Pay</a>
                    @elseif ($appointment->payment?->payment_status === 'paid')
                        <a class="btn btn-secondary btn-icon-only" href="{{ route('patient.payments.receipt', $appointment->payment) }}" title="Print Receipt" aria-label="Print Receipt"><i data-lucide="printer" aria-hidden="true"></i></a>
                    @endif
                    @if ($appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
                        <a class="btn btn-secondary btn-compact" href="{{ route('patient.queue.status', $appointment) }}"><i data-lucide="qr-code" aria-hidden="true"></i> QR &amp; Status</a>
                    @endif
                    @if ($appointment->medicalRecord)
                        <a class="btn btn-secondary btn-icon-only" href="{{ route('patient.records.report', $appointment->medicalRecord) }}" title="View Report" aria-label="View Report"><i data-lucide="eye" aria-hidden="true"></i></a>
                        <a class="btn btn-primary btn-icon-only" href="{{ route('patient.records.download', $appointment->medicalRecord) }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                    @endif
                </div>
            </div>

            <div class="detail-grid">
                <div class="detail-item"><span>Date</span><strong>{{ $appointment->appointment_date->format('d M Y') }}</strong></div>
                <div class="detail-item"><span>Slot Window</span><strong>{{ $appointment->slotWindowLabel() }}</strong></div>
                <div class="detail-item"><span>Queue Number</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
                <div class="detail-item"><span>Status</span><strong>{{ $appointment->careStatus() }}</strong></div>
                <div class="detail-item"><span>Doctor</span><strong>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong></div>
                <div class="detail-item"><span>Room</span><strong>{{ $appointment->queue?->room ?? $appointment->doctor?->room ?? 'Pending doctor' }}</strong></div>
                <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment ? ucfirst($appointment->payment->payment_status) . ' · RM ' . number_format((float) $appointment->payment->payment_amount, 2) : 'Post-visit' }}</strong></div>
                <div class="detail-item"><span>Method</span><strong>{{ $appointment->payment?->payment_method ?? '—' }}</strong></div>
                <div class="detail-item"><span>Height</span><strong>{{ $appointment->displayHeight() }}</strong></div>
                <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</strong></div>
                <div class="detail-item"><span>BMI</span><strong>{{ $appointment->displayBmi() }}</strong></div>
                <div class="detail-item"><span>Temperature</span><strong>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</strong></div>
                <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) ?: '—' }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '—' }}</strong></div>
            </div>
        </section>

        @if ($appointment->isMedicalCheckup() && $scr)
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Medical Checkup Summary</h2>
                    <span class="status-pill pill-compact">Patient-safe status view</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Screening Panel</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ([
                                ['Temperature', 'temperature'],
                                ['Vital Signs (BP · SpO2 · HR)', 'vital_signs'],
                                ['Blood Test (FBC · Sugar · Lipid)', 'blood_test'],
                                ['Urine Test (Kidney Function)', 'urine_test'],
                                ['Eye Test (Visual Acuity)', 'eyes_test'],
                                ['Colour Blindness', 'colour_blindness'],
                            ] as [$label, $key])
                                @php($pBadge = $scr->patientPanelBadge($key))
                                <tr>
                                    <td><strong>{{ $label }}</strong></td>
                                    <td><span class="status-pill pill-compact {{ $pBadge['tone'] }}" data-lock-tone="{{ $pBadge['tone'] }}">{{ $pBadge['label'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($appointment->medicalRecord)
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Consultation Summary</h2>
                    <span class="status-pill pill-compact success">Completed</span>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><span>Diagnosis</span><strong>{{ $appointment->medicalRecord->diagnosis }}</strong></div>
                    <div class="detail-item"><span>Medication</span><strong>{{ $appointment->medicalRecord->medicine ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Treatment</span><strong>{{ $appointment->medicalRecord->treatment }}</strong></div>
                    <div class="detail-item"><span>Follow-Up</span><strong>{{ $appointment->medicalRecord->follow_up_date?->format('d M Y') ?? $appointment->medicalRecord->follow_up_at?->format('d M Y') ?? '—' }}</strong></div>
                </div>
            </section>
        @endif
    </div>
@endsection
