@extends('layouts.app')

@section('title', 'Appointment Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Appointment Detail')
@section('page_title', 'Appointment Detail')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.appointments.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <a class="btn btn-primary btn-icon-only" href="{{ route('admin.appointments.edit', $appointment) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                <h2 style="margin:0;">{{ $appointment->patient->patient_name }} Appointment</h2>
            </div>
        </div>
        @php($scr = $appointment->screening)
        <div class="kv-table-wrap">
            <table class="kv-table">
                <tbody>
                    <tr>
                        <th>Patient</th>
                        <td>{{ $appointment->patient->patient_name }}</td>
                        <th>Visit Type</th>
                        <td>{{ $appointment->serviceTypeLabel() }}</td>
                    </tr>
                    <tr>
                        <th>Doctor</th>
                        <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                        <th>Date</th>
                        <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                    </tr>
                    <tr>
                        <th>Slot Window</th>
                        <td>{{ $appointment->slotWindowLabel() }}</td>
                        <th>Status</th>
                        <td>{{ $appointment->careStatus() }}</td>
                    </tr>
                    <tr>
                        <th>Payment</th>
                        <td>{{ $appointment->payment?->payment_status ?? 'pending' }} @if($appointment->payment) (RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}) @endif</td>
                        <th>Queue</th>
                        <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                    </tr>
                    <tr>
                        <th>Height</th>
                        <td>{{ $appointment->displayHeight() }}</td>
                        <th>Weight</th>
                        <td>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</td>
                    </tr>
                    <tr>
                        <th>BMI</th>
                        <td>@include('partials.bmi-badge', ['bmi' => $appointment->bmi])</td>
                        <th>Temperature</th>
                        <td>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</td>
                    </tr>
                    <tr>
                        <th>Symptoms</th>
                        <td>{{ implode(', ', $appointment->symptom_details ?? []) ?: '—' }}</td>
                        <th>Reason</th>
                        <td>{{ $appointment->reason ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    @php($badges = $scr ? $scr->clinicalStatusBadges() : [])
    @if ($scr)
        <section class="panel panel-slim" style="margin-top:16px;">
            <div class="panel-title">
                <h2>Full Clinical Screening Record (Admin View)</h2>
                <span class="status-pill pill-compact">Recorded by: {{ $scr->recorder?->name ?? 'Clinic Staff' }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Stage</th>
                            <th>Clinical Status</th>
                            <th>Result</th>
                            <th>Notes / Extra</th>
                            <th>Recorded At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Temperature</td>
                            <td>
                                @php($pBadgeTemp = $scr->patientPanelBadge('temperature'))
                                <span class="status-pill pill-compact {{ $badges['temperature']['tone'] ?? 'warning' }}">{{ $badges['temperature']['label'] ?? 'Pending' }}</span>
                                @if ($pBadgeTemp['status'] !== 'pending')
                                    <br><span class="status-pill pill-compact {{ $pBadgeTemp['tone'] }}" data-lock-tone="{{ $pBadgeTemp['tone'] }}" style="margin-top:3px;">{{ $pBadgeTemp['label'] }}</span>
                                @endif
                            </td>
                            <td>{{ $scr->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td>
                            <td>—</td>
                            <td>{{ $scr->temperature_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                        </tr>
                        @if ($appointment->isMedicalCheckup())
                            <tr>
                                <td>Vital Signs (BP · SpO2 · HR)</td>
                                <td>
                                    @php($pBadgeVs = $scr->patientPanelBadge('vital_signs'))
                                    <span class="status-pill pill-compact {{ $badges['vital_signs']['tone'] ?? 'warning' }}">{{ $badges['vital_signs']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeVs['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeVs['tone'] }}" data-lock-tone="{{ $pBadgeVs['tone'] }}" style="margin-top:3px;">{{ $pBadgeVs['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic.' mmHg' : 'Pending' }}{{ $scr->spo2_percent !== null ? ' · SpO2 '.$scr->spo2_percent.'%' : '' }}</td>
                                <td>{{ $scr->pulse_bpm ? 'Pulse '.$scr->pulse_bpm.' bpm' : ($scr->bp_notes ?? '—') }}</td>
                                <td>{{ $scr->bp_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Blood Test (FBC · Sugar · Lipid)</td>
                                <td>
                                    @php($pBadgeBlood = $scr->patientPanelBadge('blood_test'))
                                    <span class="status-pill pill-compact {{ $badges['blood_test']['tone'] ?? 'warning' }}">{{ $badges['blood_test']['label'] ?? '0/3 Pending' }}</span>
                                    @if ($pBadgeBlood['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeBlood['tone'] }}" data-lock-tone="{{ $pBadgeBlood['tone'] }}" style="margin-top:3px;">{{ $pBadgeBlood['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr->hasBloodTest() ? 'FBC: '.($scr->blood_fbc_result ?? '—').' · Sugar: '.($scr->blood_sugar_result ?? '—').' · Lipid: '.($scr->blood_lipid_result ?? '—') : 'Pending' }}</td>
                                <td>{{ $scr->blood_test_notes ?? '—' }}</td>
                                <td>{{ $scr->blood_test_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Urine Test (Kidney Function)</td>
                                <td>
                                    @php($pBadgeUrine = $scr->patientPanelBadge('urine_test'))
                                    <span class="status-pill pill-compact {{ $badges['urine_test']['tone'] ?? 'warning' }}">{{ $badges['urine_test']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeUrine['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeUrine['tone'] }}" data-lock-tone="{{ $pBadgeUrine['tone'] }}" style="margin-top:3px;">{{ $pBadgeUrine['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr->urine_result ?? 'Pending' }}</td>
                                <td>{{ $scr->urine_notes ?? '—' }}</td>
                                <td>{{ $scr->urine_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Eyes Test (Visual Acuity)</td>
                                <td>
                                    @php($pBadgeEyes = $scr->patientPanelBadge('eyes_test'))
                                    <span class="status-pill pill-compact {{ $badges['eyes_test']['tone'] ?? 'warning' }}">{{ $badges['eyes_test']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeEyes['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeEyes['tone'] }}" data-lock-tone="{{ $pBadgeEyes['tone'] }}" style="margin-top:3px;">{{ $pBadgeEyes['label'] }}</span>
                                    @endif
                                </td>
                                <td>{{ $scr->hasEyesTest() ? 'L: '.$scr->eyes_left.' · R: '.$scr->eyes_right : 'Pending' }}</td>
                                <td>{{ $scr->eyes_notes ?? '—' }}</td>
                                <td>{{ $scr->eyes_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td>Colour Blindness</td>
                                <td>
                                    @php($pBadgeColour = $scr->patientPanelBadge('colour_blindness'))
                                    <span class="status-pill pill-compact {{ $badges['colour_blindness']['tone'] ?? 'warning' }}">{{ $badges['colour_blindness']['label'] ?? 'Pending' }}</span>
                                    @if ($pBadgeColour['status'] !== 'pending')
                                        <br><span class="status-pill pill-compact {{ $pBadgeColour['tone'] }}" data-lock-tone="{{ $pBadgeColour['tone'] }}" style="margin-top:3px;">{{ $pBadgeColour['label'] }}</span>
                                    @endif
                                </td>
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
@endsection
