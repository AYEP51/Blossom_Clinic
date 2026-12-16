@extends('layouts.app')

@section('title', 'Medical Checkup - Blossom Clinic')
@section('eyebrow', 'Patient / Medical Checkup')
@section('page_title', 'Medical Checkup & Screening')

@section('content')
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <div>
                    <h2>Medical Checkup Journey (12 Stages)</h2>
                    <p class="muted">Booking &rarr; QR Check-In &rarr; Height &amp; Weight &rarr; Temperature &rarr; Blood Pressure &rarr; Urine Test &rarr; Eyes Test &rarr; Colour Blindness &rarr; Consultation &rarr; Payment &rarr; Medicine &rarr; Complete</p>
                </div>
                <a class="btn btn-primary" href="{{ route('patient.appointments.create', ['service_type' => 'medical_checkup']) }}">
                    <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Medical Checkup
                </a>
            </div>
        </section>

        @if ($activeVisit && $progress)
            @include('patient.queue.tracker', ['appointment' => $activeVisit, 'progress' => $progress])
            @include('partials.visit-vitals', ['vitalsAppointment' => $activeVisit, 'vitalsTitle' => 'Your Body Measurements & Temperature'])

            @php
                $safeSummary = $activeVisit->screening?->patientSafeSummary() ?? [];
            @endphp
            <section class="panel">
                <div class="panel-title">
                    <h2>Medical Checkup Screening Checklist</h2>
                    <span class="status-pill">{{ $safeSummary['completed_count'] ?? 0 }} / {{ $safeSummary['total_count'] ?? 5 }} completed</span>
                </div>
                <p class="muted">Basic measurements are shown on your record. Detailed laboratory &amp; clinical findings (Blood Pressure, Urine, Eyes, and Colour Blindness) are reviewed privately by your doctor and clinic admin.</p>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Screening Stage</th>
                                <th>Completion Status</th>
                                <th>Patient Summary</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>1. Temperature</td>
                                <td><span class="status-pill {{ $activeVisit->screening?->hasTemperature() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasTemperature() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->temperature_c !== null ? number_format((float) $activeVisit->screening->temperature_c, 1).' °C' : 'Pending station reading' }}</td>
                            </tr>
                            <tr>
                                <td>2. Blood Pressure</td>
                                <td><span class="status-pill {{ $activeVisit->screening?->hasBloodPressure() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasBloodPressure() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasBloodPressure() ? '✓ Recorded (Reviewed by Doctor)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>3. Urine Test</td>
                                <td><span class="status-pill {{ $activeVisit->screening?->hasUrineTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasUrineTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasUrineTest() ? '✓ Recorded (Reviewed by Doctor)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>4. Eyes Test</td>
                                <td><span class="status-pill {{ $activeVisit->screening?->hasEyesTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasEyesTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasEyesTest() ? '✓ Recorded (Reviewed by Doctor)' : 'Pending screening' }}</td>
                            </tr>
                            <tr>
                                <td>5. Colour Blindness</td>
                                <td><span class="status-pill {{ $activeVisit->screening?->hasColourBlindnessTest() ? 'success' : 'warning' }}">{{ $activeVisit->screening?->hasColourBlindnessTest() ? '✓ Completed' : 'Pending' }}</span></td>
                                <td>{{ $activeVisit->screening?->hasColourBlindnessTest() ? '✓ Recorded (Reviewed by Doctor)' : 'Pending screening' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="panel">
                <p class="muted">You do not have an active Medical Checkup today. Book an open 2-hour slot and select <strong>Medical Checkup</strong> to begin your full screening journey.</p>
            </section>
        @endif

        <section class="panel">
            <div class="panel-title">
                <h2>Medical Checkup History</h2>
                <span class="status-pill">{{ $appointments->count() }} {{ $appointments->count() === 1 ? 'visit' : 'visits' }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Doctor</th>
                            <th>Body Metrics &amp; Temp</th>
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
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}<br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }}</td>
                                <td>{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg.' kg' : '—' }} / {{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td>
                                <td>
                                    @if ($scr)
                                        <span class="muted">BP {{ $scr->hasBloodPressure() ? '✓' : '—' }} · Urine {{ $scr->hasUrineTest() ? '✓' : '—' }} · Eyes {{ $scr->hasEyesTest() ? '✓' : '—' }} · Colour {{ $scr->hasColourBlindnessTest() ? '✓' : '—' }}</span>
                                    @else
                                        <span class="muted">Pending</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($appointment->payment)
                                        <strong>RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</strong><br>
                                        <span class="status-pill {{ $appointment->payment->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment->payment_status }}</span>
                                    @else
                                        <span class="muted">After consultation</span>
                                    @endif
                                </td>
                                <td><span class="status-pill {{ $appointment->missed_check_in_at ? 'warning' : '' }}">{{ $appointment->careStatus() }}</span></td>
                                <td class="action-bar">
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
                                <td colspan="7">No medical checkup visits recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
