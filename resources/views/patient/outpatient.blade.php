@extends('layouts.app')

@section('title', 'Outpatient Visits - Blossom Clinic')
@section('eyebrow', 'Patient / Outpatient Care')
@section('page_title', 'Outpatient Care & Live Flow')

@section('content')
    @php
        $outpatientIcons = [
            ['calendar-check', 'Booking'],
            ['scan-line', 'QR Check-In'],
            ['ruler', 'Measurement'],
            ['heart-pulse', 'Vital Signs'],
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
                        <h2>Outpatient Consultation Journey</h2>
                        <span class="muted">Queue A001+ · 8-Stage Fast-Track Flow</span>
                    </div>
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create', ['service_type' => 'outpatient']) }}">
                        <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Outpatient
                    </a>
                </div>
                <div class="mini-flow-strip" aria-label="Outpatient flow steps">
                    @foreach ($outpatientIcons as $idx => [$icon, $label])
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
        @endif

        <section class="panel panel-slim">
            <div class="panel-title">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 style="margin:0;">Outpatient Visit History</h2>
                    <span class="status-pill pill-compact">{{ $appointments->count() }} {{ $appointments->count() === 1 ? 'visit' : 'visits' }}</span>
                </div>
                @if (! ($activeVisit && $progress))
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create', ['service_type' => 'outpatient']) }}">
                        <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Outpatient
                    </a>
                @endif
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('patient.outpatient') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search ?? '' }}" placeholder="Search outpatient visits by date, doctor, queue, or status...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if (! empty($search))
                        <a class="text-link" href="{{ route('patient.outpatient') }}">Clear</a>
                    @endif
                </div>
            </form>
            <div class="table-wrap">
                <table class="data-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Doctor</th>
                            <th>Queue</th>
                            <th>Height / Weight / BMI</th>
                            <th>Temp</th>
                            <th>Fee &amp; Payment</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            <tr>
                                <td class="nowrap-cell"><strong>{{ $appointment->appointment_date->format('d M Y') }}</strong><br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }}<br><span class="muted">{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending' }}</span></td>
                                <td class="nowrap-cell"><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></td>
                                <td class="nowrap-cell">{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg.' kg' : '—' }} / {{ $appointment->displayBmi() }}</td>
                                <td class="nowrap-cell">{{ $appointment->screening?->temperature_c !== null ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : '—' }}</td>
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
                                <td colspan="8">No outpatient visits matched your search.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
