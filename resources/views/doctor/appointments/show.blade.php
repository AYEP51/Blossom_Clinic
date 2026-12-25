@extends('layouts.app')

@section('title', 'Appointment Detail - Blossom Clinic')
@section('eyebrow', 'Doctor / Appointment Detail')
@section('page_title', $appointment->patient->patient_name)

@section('content')
    @php($scr = $appointment->screening)
    @php($badges = $scr ? $scr->clinicalStatusBadges() : [])
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('doctor.appointments.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <a class="btn btn-primary btn-icon-only" href="{{ route('doctor.appointments.screening.edit', $appointment) }}" title="Edit Vital Signs &amp; Screening" aria-label="Edit Vital Signs &amp; Screening"><i data-lucide="pencil" aria-hidden="true"></i></a>
                    <h2 style="margin:0;">{{ $appointment->patient->patient_name }}</h2>
                    <span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
                </div>
                <div class="action-bar" style="gap:5px;">
                    @if ($appointment->queue)
                        <a class="btn btn-secondary btn-compact" href="{{ route('doctor.queue.show', $appointment->queue) }}"><i data-lucide="file-pen-line" aria-hidden="true"></i> Consultation</a>
                    @endif
                    @if ($appointment->medicalRecord)
                        <a class="btn btn-secondary btn-icon-only" href="{{ route('doctor.records.print', $appointment) }}" title="View Report" aria-label="View Report"><i data-lucide="eye" aria-hidden="true"></i></a>
                        <a class="btn btn-primary btn-icon-only" href="{{ route('doctor.records.download', $appointment) }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                    @endif
                </div>
            </div>

            <div class="detail-grid">
                <div class="detail-item"><span>Patient ID</span><strong>#{{ $appointment->patient->id }}</strong></div>
                <div class="detail-item"><span>IC Number</span><strong>{{ $appointment->patient->ic_number }}</strong></div>
                <div class="detail-item"><span>Phone</span><strong>{{ $appointment->patient->phone_number }}</strong></div>
                <div class="detail-item"><span>Queue</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
                <div class="detail-item"><span>Date &amp; Slot</span><strong>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</strong></div>
                <div class="detail-item"><span>Status</span><strong>{{ $appointment->careStatus() }}</strong></div>
                <div class="detail-item"><span>Height</span><strong>{{ $appointment->displayHeight() }}</strong></div>
                <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</strong></div>
                <div class="detail-item"><span>BMI</span><strong>{{ $appointment->displayBmi() }}</strong></div>
                <div class="detail-item"><span>Temperature</span><strong>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</strong></div>
                <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment ? ucfirst($appointment->payment->payment_status) . ' · RM ' . number_format((float) $appointment->payment->payment_amount, 2) : 'Pending' }}</strong></div>
                <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) ?: '—' }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '—' }}</strong></div>
            </div>
        </section>

        @if ($scr)
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Clinical Screening Data</h2>
                    <span class="status-pill pill-compact">Recorded by: {{ $scr->recorder?->name ?? 'Clinic Staff' }}</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Panel</th>
                                <th>Status</th>
                                <th>Result</th>
                                <th>Notes</th>
                                <th>Recorded</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Temperature</strong></td>
                                <td><span class="status-pill pill-compact {{ $badges['temperature']['tone'] ?? 'warning' }}">{{ $badges['temperature']['label'] ?? 'Pending' }}</span></td>
                                <td>{{ $scr->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td>
                                <td>—</td>
                                <td>{{ $scr->temperature_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                            @if ($appointment->isMedicalCheckup())
                                <tr>
                                    <td><strong>Vital Signs (BP · SpO2 · HR)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['vital_signs']['tone'] ?? 'warning' }}">{{ $badges['vital_signs']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic.' mmHg' : 'Pending' }}{{ $scr->spo2_percent !== null ? ' · SpO2 '.$scr->spo2_percent.'%' : '' }}</td>
                                    <td>{{ $scr->bp_notes ?? '—' }}</td>
                                    <td>{{ $scr->bp_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Blood Test (FBC · Sugar · Lipid)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['blood_test']['tone'] ?? 'warning' }}">{{ $badges['blood_test']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr->hasBloodTest() ? 'FBC: '.($scr->blood_fbc_result ?? '—').' · Sugar: '.($scr->blood_sugar_result ?? '—').' · Lipid: '.($scr->blood_lipid_result ?? '—') : 'Pending' }}</td>
                                    <td>{{ $scr->blood_test_notes ?? '—' }}</td>
                                    <td>{{ $scr->blood_test_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Urine Test (Kidney Function)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['urine_test']['tone'] ?? 'warning' }}">{{ $badges['urine_test']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr->urine_result ?? 'Pending' }}</td>
                                    <td>{{ $scr->urine_notes ?? '—' }}</td>
                                    <td>{{ $scr->urine_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Eye Test (Visual Acuity)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['eyes_test']['tone'] ?? 'warning' }}">{{ $badges['eyes_test']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr->hasEyesTest() ? 'L: '.$scr->eyes_left.' · R: '.$scr->eyes_right : 'Pending' }}</td>
                                    <td>{{ $scr->eyes_notes ?? '—' }}</td>
                                    <td>{{ $scr->eyes_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Colour Blindness</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['colour_blindness']['tone'] ?? 'warning' }}">{{ $badges['colour_blindness']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr->colour_blindness_result ?? 'Pending' }}</td>
                                    <td>{{ $scr->colour_blindness_notes ?? '—' }}</td>
                                    <td>{{ $scr->colour_blindness_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($appointment->medicalRecord)
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Consultation &amp; Medication Record</h2>
                    <span class="status-pill pill-compact success">Completed</span>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><span>Diagnosis</span><strong>{{ $appointment->medicalRecord->diagnosis }}</strong></div>
                    <div class="detail-item"><span>Medication</span><strong>{{ $appointment->medicalRecord->medicine ?: '—' }}</strong></div>
                    <div class="detail-item"><span>Treatment</span><strong>{{ $appointment->medicalRecord->treatment }}</strong></div>
                    <div class="detail-item"><span>Fee</span><strong>RM {{ number_format((float) ($appointment->medicalRecord->consultation_fee ?? 0), 2) }}</strong></div>
                    <div class="detail-item"><span>Follow-Up</span><strong>{{ $appointment->medicalRecord->follow_up_date?->format('d M Y') ?? $appointment->medicalRecord->follow_up_at?->format('d M Y') ?? '—' }}</strong></div>
                    <div class="detail-item"><span>Notes</span><strong>{{ $appointment->medicalRecord->notes ?: '—' }}</strong></div>
                </div>
            </section>
        @endif
    </div>
@endsection
