<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Patient Screening View · Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/staff-station.css') }}?v={{ filemtime(public_path('css/staff-station.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}?v={{ filemtime(public_path('css/blossom-portal.css')) }}">
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
</head>
<body class="clinic-station clinic-portal">
    @php($scr = $appointment->screening)
    @php($badges = $scr ? $scr->clinicalStatusBadges() : [])
    <header class="station-header">
        <div class="brand"><span class="flower">✿</span><div><strong>Blossom Clinic</strong><small>Staff · Patient Detail</small></div></div>
        <div class="header-actions">
            <a class="btn btn-secondary btn-compact" href="{{ route('staff.dashboard') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
            <a class="btn btn-primary btn-icon-only" href="{{ route('staff.appointments.edit', $appointment) }}" title="Edit Screening" aria-label="Edit Screening"><i data-lucide="pencil" aria-hidden="true"></i></a>
        </div>
    </header>
    <main class="main-content" style="max-width:1040px;">
        @if (session('status'))
            <div class="alert-toast success" style="margin-bottom:10px;"><i data-lucide="check-circle-2"></i><strong>{{ session('status') }}</strong></div>
        @endif
        <div class="grid">
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div class="panel-title-lead">
                        <a class="btn btn-secondary btn-compact" href="{{ route('staff.dashboard') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                        <h2 style="margin:0;">{{ $appointment->patient->patient_name }}</h2>
                        <span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
                    </div>
                    <a class="btn btn-primary btn-icon-only" href="{{ route('staff.appointments.edit', $appointment) }}" title="Edit Screening" aria-label="Edit Screening"><i data-lucide="pencil" aria-hidden="true"></i></a>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><span>Patient ID</span><strong>#{{ $appointment->patient->id }}</strong></div>
                    <div class="detail-item"><span>Queue</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
                    <div class="detail-item"><span>Date &amp; Slot</span><strong>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</strong></div>
                    <div class="detail-item"><span>Care Status</span><strong>{{ $appointment->careStatus() }}</strong></div>
                    <div class="detail-item"><span>Doctor</span><strong>{{ $appointment->doctor?->doctor_name ?? 'Waiting pool' }}</strong></div>
                    <div class="detail-item"><span>Room</span><strong>{{ $appointment->queue?->room ?? $appointment->doctor?->room ?? '—' }}</strong></div>
                    <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment ? ucfirst($appointment->payment->payment_status) : 'Pending' }}</strong></div>
                    <div class="detail-item"><span>Completed At</span><strong>{{ $appointment->queue?->completed_at?->format('h:i A') ?? '—' }}</strong></div>
                    <div class="detail-item"><span>Height</span><strong>{{ $appointment->displayHeight() }}</strong></div>
                    <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</strong></div>
                    <div class="detail-item"><span>BMI</span><strong>{{ $appointment->displayBmi() }}</strong></div>
                    <div class="detail-item"><span>Temperature</span><strong>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</strong></div>
                </div>
            </section>

            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Vital Signs &amp; Screening Record</h2>
                    <span class="status-pill pill-compact">{{ $scr ? 'Saved' : 'Pending' }}</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr><th>Panel</th><th>Status</th><th>Result</th><th>Notes</th><th>Recorded</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Temperature</strong></td>
                                <td><span class="status-pill pill-compact {{ $badges['temperature']['tone'] ?? 'warning' }}">{{ $badges['temperature']['label'] ?? 'Pending' }}</span></td>
                                <td>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td>
                                <td>—</td>
                                <td>{{ $scr?->temperature_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                            @if ($appointment->isMedicalCheckup())
                                <tr>
                                    <td><strong>Vital Signs (BP · SpO2 · HR)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['vital_signs']['tone'] ?? 'warning' }}">{{ $badges['vital_signs']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr?->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic.' mmHg' : 'Pending' }}{{ $scr?->spo2_percent !== null ? ' · SpO2 '.$scr->spo2_percent.'%' : '' }}</td>
                                    <td>{{ $scr?->bp_notes ?? '—' }}</td>
                                    <td>{{ $scr?->bp_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Blood Test (FBC · Sugar · Lipid)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['blood_test']['tone'] ?? 'warning' }}">{{ $badges['blood_test']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr?->hasBloodTest() ? 'FBC: '.($scr->blood_fbc_result ?? '—').' · Sugar: '.($scr->blood_sugar_result ?? '—').' · Lipid: '.($scr->blood_lipid_result ?? '—') : 'Pending' }}</td>
                                    <td>{{ $scr?->blood_test_notes ?? '—' }}</td>
                                    <td>{{ $scr?->blood_test_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Urine Test (Kidney Function)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['urine_test']['tone'] ?? 'warning' }}">{{ $badges['urine_test']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr?->urine_result ?? 'Pending' }}</td>
                                    <td>{{ $scr?->urine_notes ?? '—' }}</td>
                                    <td>{{ $scr?->urine_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Eye Test (Visual Acuity)</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['eyes_test']['tone'] ?? 'warning' }}">{{ $badges['eyes_test']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr?->hasEyesTest() ? 'L: '.$scr->eyes_left.' · R: '.$scr->eyes_right : 'Pending' }}</td>
                                    <td>{{ $scr?->eyes_notes ?? '—' }}</td>
                                    <td>{{ $scr?->eyes_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Colour Blindness</strong></td>
                                    <td><span class="status-pill pill-compact {{ $badges['colour_blindness']['tone'] ?? 'warning' }}">{{ $badges['colour_blindness']['label'] ?? 'Pending' }}</span></td>
                                    <td>{{ $scr?->colour_blindness_result ?? 'Pending' }}</td>
                                    <td>{{ $scr?->colour_blindness_notes ?? '—' }}</td>
                                    <td>{{ $scr?->colour_blindness_recorded_at?->format('d M Y h:i A') ?? '—' }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    <script>window.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());</script>
</body>
</html>
