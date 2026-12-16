@extends('layouts.app')

@section('title', 'My Appointments - Blossom Clinic')
@section('eyebrow', 'Patient / Appointment List')
@section('page_title', 'My Appointments')

@section('content')
    {{-- My appointments page: patient can pay pending booking or open queue after payment. --}}
    <div class="grid">
        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="calendar-days"></i></span>
                <div>
                    <div class="metric-value">{{ $appointments->count() }}</div>
                    <span class="muted">Total Bookings</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="calendar-clock"></i></span>
                <div>
                    <div class="metric-value">{{ $upcomingAppointments->count() }}</div>
                    <span class="muted">Upcoming</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="calendar-check"></i></span>
                <div>
                    <div class="metric-value">{{ $completedAppointments->count() }}</div>
                    <span class="muted">Completed</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="list-ordered"></i></span>
                <div>
                    <div class="metric-value">{{ $appointments->first()?->queue?->queue_number ?? '-' }}</div>
                    <span class="muted">Latest Queue</span>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Appointment List</h2>
                <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus"></i> Book Appointment</a>
            </div>
            <form class="search-form" method="GET" action="{{ route('patient.appointments.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search doctor, symptoms, status, reason, date, payment, queue, QR, amount, or room">
                <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('patient.appointments.index') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Slot</th>
                            <th>Visit Type</th>
                            <th>Doctor</th>
                            <th>Symptoms</th>
                            <th>Payment</th>
                            <th>Queue</th>
                            <th>Height / Weight / BMI / Temp</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($appointments as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}<br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                <td><span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}<br><span class="muted">{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</span></td>
                                <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                                <td>
                                    <span class="status-pill {{ $appointment->payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment?->payment_status ?? 'After consultation' }}</span>
                                    @if ($appointment->payment)
                                        <div class="muted">RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</div>
                                    @endif
                                </td>
                                <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                <td>{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : '—' }} / {{ $appointment->displayBmi() }} / {{ $appointment->screening?->temperature_c ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : '—' }}</td>
                                <td><span class="status-pill {{ $appointment->missed_check_in_at ? 'warning' : '' }}">{{ $appointment->careStatus() }}</span></td>
                                <td class="action-bar">
                                    @if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'pending')
                                        <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $appointment) }}"><i data-lucide="credit-card" aria-hidden="true"></i> Pay</a>
                                    @elseif ($appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
                                        <a class="btn btn-secondary btn-small" href="{{ route('patient.queue.status', $appointment) }}">Booking QR &amp; status</a>
                                    @elseif ($appointment->medicalRecord && $appointment->payment?->payment_status === 'paid')
                                        <a class="btn btn-secondary btn-small" href="{{ route('patient.records.report', $appointment->medicalRecord) }}">View Report</a>
                                    @elseif ($appointment->qrCode?->status === 'revoked')
                                        <span class="status-pill warning">{{ $appointment->missed_check_in_at ? 'Missed check-in · book again' : 'QR revoked' }}</span>
                                    @else
                                        <span class="status-pill warning">{{ $appointment->payment?->payment_status ?? 'cancelled' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">No appointments yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
