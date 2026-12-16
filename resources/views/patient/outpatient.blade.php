@extends('layouts.app')

@section('title', 'Outpatient Visits - Blossom Clinic')
@section('eyebrow', 'Patient / Outpatient Care')
@section('page_title', 'Outpatient Care & Live Flow')

@section('content')
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <div>
                    <h2>Outpatient Consultation Journey</h2>
                    <p class="muted">Flow: Booking &rarr; QR Check-In &rarr; Height &amp; Weight &rarr; Temperature &rarr; Consultation &rarr; Payment &rarr; Medicine &rarr; Complete</p>
                </div>
                <a class="btn btn-primary" href="{{ route('patient.appointments.create', ['service_type' => 'outpatient']) }}">
                    <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Outpatient
                </a>
            </div>
        </section>

        @if ($activeVisit && $progress)
            @include('patient.queue.tracker', ['appointment' => $activeVisit, 'progress' => $progress])
            @include('partials.visit-vitals', ['vitalsAppointment' => $activeVisit, 'vitalsTitle' => 'Current Outpatient Measurements'])
        @else
            <section class="panel">
                <p class="muted">You do not have an active Outpatient booking today. Book an open 2-hour slot to begin your outpatient flow.</p>
            </section>
        @endif

        <section class="panel">
            <div class="panel-title">
                <h2>Outpatient Visit History</h2>
                <span class="status-pill">{{ $appointments->count() }} {{ $appointments->count() === 1 ? 'visit' : 'visits' }}</span>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Doctor</th>
                            <th>Queue</th>
                            <th>Height / Weight / BMI</th>
                            <th>Temperature</th>
                            <th>Fee &amp; Payment</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}<br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Assigned by queue' }}<br><span class="muted">{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</span></td>
                                <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                <td>{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg.' kg' : '—' }} / {{ $appointment->displayBmi() }}</td>
                                <td>{{ $appointment->screening?->temperature_c !== null ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : '—' }}</td>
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
                                <td colspan="8">No outpatient visits recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
