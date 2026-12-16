@extends('layouts.app')

@section('title', 'Appointment Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Appointment Detail')
@section('page_title', 'Appointment Detail')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>{{ $appointment->patient->patient_name }} Appointment</h2>
            <div class="action-bar">
                <a class="btn btn-primary" href="{{ route('admin.appointments.edit', $appointment) }}"><i data-lucide="save" aria-hidden="true"></i> Update Detail</a>
                <a class="btn btn-secondary" href="{{ route('admin.appointments.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
            </div>
        </div>
        @php($scr = $appointment->screening)
        <div class="detail-grid">
            <div class="detail-item"><span>Patient</span><strong>{{ $appointment->patient->patient_name }}</strong></div>
            <div class="detail-item"><span>Visit Type</span><strong>{{ $appointment->serviceTypeLabel() }}</strong></div>
            <div class="detail-item"><span>Doctor</span><strong>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong></div>
            <div class="detail-item"><span>Date</span><strong>{{ $appointment->appointment_date->format('M d, Y') }}</strong></div>
            <div class="detail-item"><span>Slot Window</span><strong>{{ $appointment->slotWindowLabel() }}</strong></div>
            <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment?->payment_status ?? 'pending' }} @if($appointment->payment) (RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}) @endif</strong></div>
            <div class="detail-item"><span>Queue</span><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></div>
            <div class="detail-item"><span>Height</span><strong>{{ $appointment->displayHeight() }}</strong></div>
            <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</strong></div>
            <div class="detail-item"><span>BMI</span><strong>{{ $appointment->displayBmi() }}</strong></div>
            <div class="detail-item"><span>Temperature</span><strong>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</strong></div>
            <div class="detail-item"><span>Status</span><strong>{{ $appointment->careStatus() }}</strong></div>
            <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) }}</strong></div>
            <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '-' }}</strong></div>
        </div>
    </section>

    @if ($scr)
        <section class="panel" style="margin-top:16px;">
            <div class="panel-title">
                <h2>Full Clinical Screening Record (Admin View)</h2>
                <span class="status-pill">Recorded by: {{ $scr->recorder?->name ?? 'Clinic Staff' }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table">
                    <thead>
                        <tr>
                            <th>Stage</th>
                            <th>Result</th>
                            <th>Notes / Extra</th>
                            <th>Recorded At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Temperature</td><td>{{ $scr->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td><td>—</td><td>{{ $scr->temperature_recorded_at?->format('d M Y h:i A') ?? '—' }}</td></tr>
                        @if ($appointment->isMedicalCheckup())
                            <tr><td>Blood Pressure</td><td>{{ $scr->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic.' mmHg' : 'Pending' }}</td><td>{{ $scr->pulse_bpm ? 'Pulse '.$scr->pulse_bpm.' bpm' : ($scr->bp_notes ?? '—') }}</td><td>{{ $scr->bp_recorded_at?->format('d M Y h:i A') ?? '—' }}</td></tr>
                            <tr><td>Urine Test</td><td>{{ $scr->urine_result ?? 'Pending' }}</td><td>{{ $scr->urine_notes ?? '—' }}</td><td>{{ $scr->urine_recorded_at?->format('d M Y h:i A') ?? '—' }}</td></tr>
                            <tr><td>Eyes Test</td><td>{{ $scr->hasEyesTest() ? 'L: '.$scr->eyes_left.' · R: '.$scr->eyes_right : 'Pending' }}</td><td>{{ $scr->eyes_notes ?? '—' }}</td><td>{{ $scr->eyes_recorded_at?->format('d M Y h:i A') ?? '—' }}</td></tr>
                            <tr><td>Colour Blindness</td><td>{{ $scr->colour_blindness_result ?? 'Pending' }}</td><td>{{ $scr->colour_blindness_notes ?? '—' }}</td><td>{{ $scr->colour_blindness_recorded_at?->format('d M Y h:i A') ?? '—' }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
