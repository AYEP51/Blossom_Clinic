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
        @if ($activeVisit && $progress)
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
                    @foreach ($checkupIcons as $idx => [$icon, $label])
                        @php
                            $stepState = isset($progress['steps'][$idx]['state'])
                                ? $progress['steps'][$idx]['state']
                                : 'pending';
                            $stateCls = $stepState === 'done' ? 'is-done' : ($stepState === 'active' ? 'is-active' : 'is-pending');
                        @endphp
                        <div class="mini-flow-node {{ $stateCls }}">
                            <span class="mini-flow-circle"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
                            <span>{{ $label }}</span>
                        </div>
                        @if (! $loop->last)
                            <span class="mini-flow-connector {{ $stepState === 'done' ? 'is-done' : ($stepState === 'active' ? 'is-active' : '') }}" aria-hidden="true"></span>
                        @endif
                    @endforeach
                </div>
            </section>

            @include('partials.qr-window-alert', ['pendingVisit' => $activeVisit, 'missedVisit' => null])
            @include('patient.partials.booking-pass', ['appointment' => $activeVisit])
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
                            @php
                                $chkScr = $activeVisit->screening;
                                $pTemp = $chkScr ? $chkScr->patientPanelBadge('temperature') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                                $pVs = $chkScr ? $chkScr->patientPanelBadge('vital_signs') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                                $pBlood = $chkScr ? $chkScr->patientPanelBadge('blood_test') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                                $pUrine = $chkScr ? $chkScr->patientPanelBadge('urine_test') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                                $pEyes = $chkScr ? $chkScr->patientPanelBadge('eyes_test') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                                $pColour = $chkScr ? $chkScr->patientPanelBadge('colour_blindness') : ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'];
                            @endphp
                            <tr>
                                <td>1. Temperature (Vital Signs)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $pTemp['tone'] }}" data-lock-tone="{{ $pTemp['tone'] }}">{{ $pTemp['label'] }}</span></td>
                                <td>{{ $chkScr?->temperature_c !== null ? number_format((float) $chkScr->temperature_c, 1).' °C · '.($pTemp['status'] === 'abnormal' ? 'Abnormal' : 'Normal') : 'Pending reading' }}</td>
                            </tr>
                            <tr>
                                <td>2. Vital Signs (BP · SpO2 · Heart Rate · Pulse · Pain Score)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $pVs['tone'] }}" data-lock-tone="{{ $pVs['tone'] }}">{{ $pVs['label'] }}</span></td>
                                <td>{{ $pVs['status'] === 'pending' ? 'Pending screening' : ($pVs['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor' : 'Normal · Doctor review') }}</td>
                            </tr>
                            <tr>
                                <td>3. Blood Test (FBC · Blood Sugar Profile · Lipid Profile)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $pBlood['tone'] }}" data-lock-tone="{{ $pBlood['tone'] }}">{{ $pBlood['label'] }}</span></td>
                                <td>{{ $pBlood['status'] === 'pending' ? 'Pending screening' : ($pBlood['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor' : 'Normal · Doctor review') }}</td>
                            </tr>
                            <tr>
                                <td>4. Urine Test (Kidney Function)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $pUrine['tone'] }}" data-lock-tone="{{ $pUrine['tone'] }}">{{ $pUrine['label'] }}</span></td>
                                <td>{{ $pUrine['status'] === 'pending' ? 'Pending screening' : ($pUrine['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor' : 'Normal · Doctor review') }}</td>
                            </tr>
                            <tr>
                                <td>5. Eye Test (Visual Acuity)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $pEyes['tone'] }}" data-lock-tone="{{ $pEyes['tone'] }}">{{ $pEyes['label'] }}</span></td>
                                <td>{{ $pEyes['status'] === 'pending' ? 'Pending screening' : ($pEyes['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor' : 'Normal · Doctor review') }}</td>
                            </tr>
                            <tr>
                                <td>6. Eye Test (Colour Blindness)</td>
                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $pColour['tone'] }}" data-lock-tone="{{ $pColour['tone'] }}">{{ $pColour['label'] }}</span></td>
                                <td>{{ $pColour['status'] === 'pending' ? 'Pending screening' : ($pColour['status'] === 'abnormal' ? 'Abnormal · Please review with Doctor' : 'Normal · Doctor review') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="panel panel-slim">
            <div class="panel-title">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 style="margin:0;">Medical Checkup History</h2>
                    <span class="status-pill pill-compact">{{ $appointments->count() }} {{ $appointments->count() === 1 ? 'visit' : 'visits' }}</span>
                </div>
                @if (! ($activeVisit && $progress))
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create', ['service_type' => 'medical_checkup']) }}">
                        <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Medical Checkup
                    </a>
                @endif
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('patient.medical-checkup') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search ?? '' }}" placeholder="Search checkup visits by date, doctor, queue, or status...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if (! empty($search))
                        <a class="text-link" href="{{ route('patient.medical-checkup') }}">Clear</a>
                    @endif
                </div>
            </form>
            <div class="table-wrap">
                <table class="data-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Doctor</th>
                            <th>Height / Weight / BMI</th>
                            <th>Temperature</th>
                            <th>Screening</th>
                            <th>Fee &amp; Payment</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            @php
                                $scr = $appointment->screening;
                                $donePanels = $scr
                                    ? (int) $scr->hasBloodPressure() + (int) $scr->hasBloodTest() + (int) $scr->hasUrineTest() + (int) $scr->hasEyeTestPanel()
                                    : 0;
                                $tempVal = $scr?->temperature_c !== null ? (float) $scr->temperature_c : null;
                                $tempTone = $tempVal === null ? '' : (($scr?->temperature_status === 'abnormal' || $tempVal >= 37.5) ? 'warning' : 'success');
                            @endphp
                            <tr>
                                <td class="nowrap-cell"><strong>{{ $appointment->appointment_date->format('d M Y') }}</strong><br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }}</td>
                                <td class="nowrap-cell">{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg.' kg' : '—' }} / {{ $appointment->bmi ?? '—' }}</td>
                                <td class="nowrap-cell">
                                    @if ($tempVal !== null)
                                        <span class="status-pill pill-compact {{ $tempTone }}">{{ number_format($tempVal, 1) }} °C</span>
                                    @else
                                        <span class="status-pill pill-compact">Pending</span>
                                    @endif
                                </td>
                                <td class="nowrap-cell">
                                    @if ($donePanels >= 4)
                                        <span class="status-pill pill-compact success">Complete</span>
                                    @elseif ($donePanels > 0)
                                        <span class="status-pill pill-compact warning">In Progress ({{ $donePanels }}/4)</span>
                                    @else
                                        <span class="status-pill pill-compact">Pending</span>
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
                                    @elseif ($appointment->appointment_status !== 'completed' && $appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
                                        <a class="btn btn-secondary btn-small" href="{{ route('patient.queue.status', $appointment) }}">QR &amp; Status</a>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">No medical checkup visits matched your search.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
