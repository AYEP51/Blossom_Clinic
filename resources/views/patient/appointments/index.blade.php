@extends('layouts.app')

@section('title', 'My Appointments - Blossom Clinic')
@section('eyebrow', 'Patient / Appointment List')
@section('page_title', 'My Appointments')

@section('content')
    @php
        $outpatientAppointments = $appointments->filter(fn ($a) => ! $a->isMedicalCheckup())->values();
        $checkupAppointments = $appointments->filter(fn ($a) => $a->isMedicalCheckup())->values();
        $appointmentGroups = [
            ['title' => 'Outpatient Appointments', 'prefix' => 'A001+', 'tone' => 'success', 'items' => $outpatientAppointments],
            ['title' => 'Medical Checkup Appointments', 'prefix' => 'B001+', 'tone' => 'warning', 'items' => $checkupAppointments],
        ];
    @endphp
    <div class="grid">
        <section class="metric-grid kpi-strip-slim">
            <div class="metric-card kpi-glow-rose">
                <span class="metric-icon"><i data-lucide="calendar-days"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $appointments->count() }}</div>
                    <span class="muted">Total Bookings</span>
                </div>
            </div>
            <div class="metric-card kpi-glow-violet">
                <span class="metric-icon"><i data-lucide="calendar-clock"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $upcomingAppointments->count() }}</div>
                    <span class="muted">Upcoming</span>
                </div>
            </div>
            <div class="metric-card is-paid-glow">
                <span class="metric-icon"><i data-lucide="calendar-check"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $completedAppointments->count() }}</div>
                    <span class="muted">Completed</span>
                </div>
            </div>
            <div class="metric-card kpi-glow-teal">
                <span class="metric-icon"><i data-lucide="list-ordered"></i></span>
                <div class="kpi-body">
                    <div class="metric-value">{{ $appointments->first()?->queue?->queue_number ?? '-' }}</div>
                    <span class="muted">Latest Queue</span>
                </div>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Search &amp; Book Appointments</h2>
                <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus"></i> Book Appointment</a>
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('patient.appointments.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search doctor, date, slot, queue, or status...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search)
                        <a class="text-link" href="{{ route('patient.appointments.index') }}">Clear</a>
                    @endif
                </div>
            </form>
        </section>

        @foreach ($appointmentGroups as $group)
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <h2 style="margin:0;">{{ $group['title'] }}</h2>
                        <span class="status-pill pill-compact {{ $group['tone'] }}">{{ $group['prefix'] }}</span>
                    </div>
                    <span class="status-pill pill-compact">{{ $group['items']->count() }} record{{ $group['items']->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="table-wrap table-scroll-20">
                    <table class="data-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Visit Type</th>
                                <th>Doctor</th>
                                <th>Symptoms</th>
                                <th>Payment</th>
                                <th>Queue</th>
                                <th>Metrics &amp; Temp</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($group['items'] as $appointment)
                                <tr>
                                    <td class="nowrap-cell"><strong>{{ $appointment->appointment_date->format('d M Y') }}</strong><br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                    <td class="nowrap-cell"><span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></td>
                                    <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}<br><span class="muted">{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</span></td>
                                    <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                                    <td class="nowrap-cell">
                                        <span class="pay-inline-cell">
                                            <span class="status-pill pill-compact {{ $appointment->payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment ? ucfirst($appointment->payment->payment_status) : 'Post-visit' }}</span>
                                            @if ($appointment->payment)
                                                <span class="pay-inline-amt">RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="nowrap-cell"><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></td>
                                    <td class="nowrap-cell">{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : '—' }}<br><span class="muted">BMI @include('partials.bmi-badge', ['bmi' => $appointment->bmi, 'compact' => true, 'empty' => 'Not recorded']) · {{ $appointment->screening?->temperature_c ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : 'Temp —' }}</span></td>
                                    <td class="nowrap-cell"><span class="status-pill pill-compact {{ $appointment->missed_check_in_at || $appointment->appointment_status === 'cancelled' ? 'warning' : ($appointment->appointment_status === 'completed' ? 'success' : '') }}">{{ $appointment->careStatus() }}</span></td>
                                    <td class="action-bar nowrap-cell">
                                        <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('patient.appointments.show', $appointment) }}" title="View Details" aria-label="View Details"><i data-lucide="eye" aria-hidden="true"></i></a>
                                        @if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'pending')
                                            <a class="btn btn-primary btn-small" href="{{ route('patient.payment', $appointment) }}"><i data-lucide="credit-card" aria-hidden="true"></i> Pay</a>
                                        @elseif ($appointment->medicalRecord && $appointment->payment?->payment_status === 'paid')
                                            <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('patient.records.report', $appointment->medicalRecord) }}" title="View Report" aria-label="View Report"><i data-lucide="file-text" aria-hidden="true"></i></a>
                                        @elseif ($appointment->appointment_status !== 'completed' && $appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
                                            <a class="btn btn-secondary btn-small" href="{{ route('patient.queue.status', $appointment) }}">QR &amp; Status</a>
                                        @elseif ($appointment->qrCode?->status === 'revoked')
                                            <span class="status-pill pill-compact warning">{{ $appointment->missed_check_in_at ? 'Missed · Rebook' : 'QR revoked' }}</span>
                                        @else
                                            <span class="status-pill pill-compact warning">{{ $appointment->payment?->payment_status ?? 'Cancelled' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9">No {{ strtolower($group['title']) }} yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection
