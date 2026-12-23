@extends('layouts.app')

@section('title', 'Medical Checkup - Blossom Clinic')
@section('eyebrow', 'Patient / Medical Checkup')
@section('page_title', 'Medical Checkup & Screening')

@section('content')
    @php
        $checkupIcons = [
            ['calendar-check', 'Booking'],
            ['scan-line', 'QR Check-In'],
            ['ruler', 'Measurement'],
            ['heart-pulse', 'Vital Signs'],
            ['droplets', 'Blood Test'],
            ['flask-conical', 'Urine Test'],
            ['eye', 'Eye Test'],
            ['stethoscope', 'Consultation'],
            ['pill', 'Medication'],
            ['credit-card', 'Payment'],
            ['check-circle-2', 'Complete'],
        ];
    @endphp
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div>
                    <h2>Medical Checkup Journey (11 Stages)</h2>
                    <span class="muted">Queue B001+ · Comprehensive Screening Flow</span>
                </div>
                <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create', ['service_type' => 'medical_checkup']) }}">
                    <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Medical Checkup
                </a>
            </div>
            <div class="mini-flow-strip is-eleven" aria-label="Medical checkup 11-stage flow">
                @foreach ($checkupIcons as [$icon, $label])
                    <div class="mini-flow-node">
                        <span class="mini-flow-circle"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
                        <span>{{ $label }}</span>
                    </div>
                    @if (! $loop->last)
                        <span class="mini-flow-connector" aria-hidden="true"></span>
                    @endif
                @endforeach
            </div>
        </section>

        @if ($activeVisit && $progress)
            @include('patient.queue.tracker', ['appointment' => $activeVisit, 'progress' => $progress])
            @include('partials.visit-vitals', ['vitalsAppointment' => $activeVisit, 'vitalsTitle' => 'Measurement (Height, Weight & BMI)'])

            @php
                $safeSummary = $activeVisit->screening?->patientSafeSummary() ?? [];
            @endphp
            <section class="panel panel-slim">
                <div class="panel-title">
                    <h2>Vital Signs &amp; Screening Checklist</h2>
                    <span class="status-pill pill-compact">{{ $safeSummary['completed_count'] ?? 0 }} / {{ $safeSummary['total_count'] ?? 6 }} completed</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Checkup Screening Panel</th>
                                <th>Completion Status</th>
                                <th>Patient Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Temperature (Vital Signs)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $activeVisit->screening?->hasTemperature() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasTemperature() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->temperature_c !== null ? number_format((float) $activeVisit->screening->temperature_c, 1).' °C' : 'Pending reading' }}</td>
                            </tr>
                            <tr>
                                <td>2. Vital Signs (BP · SpO2 · Heart Rate · Pulse · Pain Score)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $activeVisit->screening?->hasBloodPressure() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasBloodPressure() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasBloodPressure() ? '✓ Recorded (Doctor review)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>3. Blood Test (FBC · Blood Sugar Profile · Lipid Profile)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $activeVisit->screening?->hasBloodTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasBloodTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasBloodTest() ? '✓ Recorded (Doctor review)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>4. Urine Test (Kidney Function)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $activeVisit->screening?->hasUrineTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasUrineTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasUrineTest() ? '✓ Recorded (Doctor review)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>5. Eye Test (Visual Acuity)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $activeVisit->screening?->hasEyesTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasEyesTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasEyesTest() ? '✓ Recorded (Doctor review)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>6. Eye Test (Colour Blindness)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $activeVisit->screening?->hasColourBlindnessTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasColourBlindnessTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasColourBlindnessTest() ? '✓ Recorded (Doctor review)' : 'Pending screening' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="slim-alert-ribbon is-rose">
                <span class="slim-alert-icon"><i data-lucide="info" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><span class="muted">No active Medical Checkup today. Book an open 2-hour slot to begin your screening journey.</span></div>
            </section>
        @endif

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Medical Checkup History</h2>
                <span class="status-pill pill-compact">{{ $appointments->count() }} {{ $appointments->count() === 1 ? 'visit' : 'visits' }}</span>
            </div>
            <form class="search-form search-bar-wide" method="GET" action="{{ route('patient.medical-checkup') }}">
                <div class="search-input-wrap">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input name="search" value="{{ $search ?? '' }}" placeholder="Search checkup visits by date, doctor, queue, or status...">
                </div>
                <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                @if (! empty($search))
                    <a class="text-link" href="{{ route('patient.medical-checkup') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Doctor</th>
                            <th>Metrics &amp; Temp</th>
                            <th>Tests Done</th>
                            <th>Fee &amp; Payment</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            @php($scr = $appointment->screening)
                            <tr>
                                <td class="nowrap-cell"><strong>{{ $appointment->appointment_date->format('d M Y') }}</strong><br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }}</td>
                                <td class="nowrap-cell">{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg.' kg' : '—' }} / {{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td>
                                <td class="nowrap-cell">
                                    @if ($scr)
                                        <span class="muted">BP {{ $scr->hasBloodPressure() ? '✓' : '—' }} · Blood {{ $scr->hasBloodTest() ? '✓' : '—' }} · Urine {{ $scr->hasUrineTest() ? '✓' : '—' }} · Eye {{ $scr->hasEyeTestPanel() ? '✓' : '—' }}</span>
                                    @else
                                        <span class="muted">Pending</span>
                                    @endif
                                </td>
                                <td class="nowrap-cell">
                                    @if ($appointment->payment)
                                        <span class="pay-inline-cell">
                                            <span class="status-pill pill-compact {{ $appointment->payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($appointment->payment->payment_status) }}</span>
                                            <span class="pay-inline-amt">RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</span>
                                        </span>
                                    @else
                                        <span class="muted">Post-visit</span>
                                    @endif
                                </td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $appointment->missed_check_in_at || $appointment->appointment_status === 'cancelled' ? 'warning' : ($appointment->appointment_status === 'completed' ? 'success' : '') }}">{{ $appointment->careStatus() }}</span></td>
                                <td class="action-bar nowrap-cell">
                                    @if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'pending')
                                        <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $appointment) }}">Pay</a>
                                    @elseif ($appointment->medicalRecord)
                                        <a class="btn btn-secondary btn-small" href="{{ route('patient.records.report', $appointment->medicalRecord) }}">Report</a>
                                    @elseif ($appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
                                        <a class="btn btn-secondary btn-small" href="{{ route('patient.queue.status', $appointment) }}">QR &amp; Status</a>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">No medical checkup visits matched your search.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
