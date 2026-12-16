@extends('layouts.app')

@section('title', 'Appointment Details - Blossom Clinic')
@section('eyebrow', 'Admin / Appointment Details')
@section('page_title', 'Appointment Details')

@section('content')
    {{-- Admin appointment page: grouped by patient ID; View Details has actions. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>Manage Appointment Details</h2>
            <span class="status-pill">{{ $appointments->count() }} records</span>
        </div>
        <form class="search-form" method="GET" action="{{ route('admin.appointments.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search patient ID (#1), patient, doctor, symptoms, date, queue, status, or reason">
            <select name="service_type" aria-label="Filter visit type">
                <option value="">All visit types</option>
                <option value="outpatient" @selected(($serviceType ?? null) === 'outpatient')>Outpatient</option>
                <option value="medical_checkup" @selected(($serviceType ?? null) === 'medical_checkup')>Medical Checkup</option>
            </select>
            <select name="status" aria-label="Filter status"><option value="">All statuses</option><option value="booked" @selected(request("status") === "booked")>Booked</option><option value="awaiting_qr_scan" @selected(request("status") === "awaiting_qr_scan")>Awaiting Qr Scan</option><option value="waiting" @selected(request("status") === "waiting")>Waiting</option><option value="in_consultation" @selected(request("status") === "in_consultation")>In Consultation</option><option value="payment_required" @selected(request("status") === "payment_required")>Payment Required</option><option value="completed" @selected(request("status") === "completed")>Completed</option><option value="cancelled" @selected(request("status") === "cancelled")>Cancelled</option></select><button class="btn btn-secondary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search / Filter</button>
            @if ($search || request("status") || ($serviceType ?? null))
                <a class="text-link" href="{{ route('admin.appointments.index') }}">Clear</a>
            @endif
        </form>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Patient</th>
                        <th>Date Range</th>
                        <th>Appointments</th>
                        <th>Latest Doctor</th>
                        <th>Latest Queue</th>
                        <th>Latest Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Admin appointment summary: one row per patient, all visit records are inside View Details. -->
                    @forelse ($appointmentRows as $row)
                        @php
                            $patient = $row['patient'];
                            $latest = $row['latest'];
                        @endphp
                        <tr>
                            <td><strong>#{{ $patient->id }}</strong></td>
                            <td>{{ $patient->patient_name }}<br><span class="muted">{{ $patient->ic_number }}</span></td>
                            <td>{{ $row['dateRange'] }}</td>
                            <td>{{ $row['appointments']->count() }} records</td>
                            <td>{{ $latest->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                            <td>{{ $latest->queue?->queue_number ?? 'Pending' }}</td>
                            <td><span class="status-pill">{{ $latest->careStatus() }}</span></td>
                            <td>
                                <details class="row-details">
                                    <summary class="btn btn-secondary btn-small"><i data-lucide="eye"></i> View Details</summary>
                                    <div class="row-details-panel wide-details">
                                        <div class="table-wrap">
                                            <table class="data-table compact-table">
                                                <thead>
                                                    <tr>
                                                        <th>Date / Slot</th>
                                                        <th>Visit Type</th>
                                                        <th>Doctor</th>
                                                        <th>Symptoms</th>
                                                        <th>Fee &amp; Payment</th>
                                                        <th>Queue</th>
                                                        <th>Metrics &amp; Temp</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($row['appointments'] as $appointment)
                                                        <tr>
                                                            <td>{{ $appointment->appointment_date->format('M d, Y') }}<br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                                            <td><span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></td>
                                                            <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}<br><span class="muted">{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</span></td>
                                                            <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                                                            <td>
                                                                @if ($appointment->payment)
                                                                    <strong>RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</strong><br>
                                                                @endif
                                                                <span class="status-pill">{{ $appointment->payment?->payment_status ?? 'pending' }}</span>
                                                            </td>
                                                            <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                                            <td>{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : '—' }} / {{ $appointment->displayBmi() }}<br><span class="muted">Temp: {{ $appointment->screening?->temperature_c !== null ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : '—' }}</span></td>
                                                            <td><span class="status-pill">{{ $appointment->careStatus() }}</span></td>
                                                            <td class="action-bar">
                                                                <a class="btn btn-secondary btn-small" href="{{ route('admin.appointments.show', $appointment) }}"><i data-lucide="eye" aria-hidden="true"></i> View</a>
                                                                <a class="btn btn-primary btn-small" href="{{ route('admin.appointments.edit', $appointment) }}"><i data-lucide="save" aria-hidden="true"></i> Update</a>
                                                                <form class="delete-form" method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}" onsubmit="return confirm('Are you sure you want to permanently delete this appointment detail?')">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button class="btn btn-danger btn-small" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">No appointment records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
