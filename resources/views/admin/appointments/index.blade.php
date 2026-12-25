@extends('layouts.app')

@section('title', 'Appointment Details - Blossom Clinic')
@section('eyebrow', 'Admin / Appointment Details')
@section('page_title', 'Appointment Details')

@section('content')
    @php
        $buildAdminRows = function ($isCheckup) use ($appointmentRows) {
            return collect($appointmentRows)
                ->map(function ($row) use ($isCheckup) {
                    $filtered = $row['appointments']->filter(fn ($a) => $a->isMedicalCheckup() === $isCheckup)->values();
                    if ($filtered->isEmpty()) {
                        return null;
                    }
                    $latest = $filtered->first();
                    return [
                        'patient' => $row['patient'],
                        'appointments' => $filtered,
                        'latest' => $latest,
                        'dateRange' => $filtered->last()->appointment_date->format('d M Y') . ($filtered->count() > 1 ? ' – ' . $latest->appointment_date->format('d M Y') : ''),
                    ];
                })
                ->filter()
                ->values();
        };

        $sections = [];
        if (!($serviceType ?? null) || ($serviceType ?? null) === 'outpatient') {
            $sections[] = ['title' => 'Outpatient Appointments', 'prefix' => 'A001+', 'tone' => 'success', 'rows' => $buildAdminRows(false)];
        }
        if (!($serviceType ?? null) || ($serviceType ?? null) === 'medical_checkup') {
            $sections[] = ['title' => 'Medical Checkup Appointments', 'prefix' => 'B001+', 'tone' => 'warning', 'rows' => $buildAdminRows(true)];
        }
    @endphp

    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Manage Appointment Details</h2>
                <span class="status-pill pill-compact">{{ $appointments->count() }} records</span>
            </div>
            @if (!empty($slotWindows))
                <div class="slot-capacity-strip" aria-label="Today's 7 independent 2-hour slot capacities">
                    <a class="slot-cap-pill {{ empty($slotWindow) ? 'is-active' : '' }}" href="{{ route('admin.appointments.index', ['search' => $search, 'service_type' => $serviceType, 'status' => request('status')]) }}"><span>All Slots</span></a>
                    @foreach ($slotWindows as $win)
                        <a class="slot-cap-pill {{ ($slotWindow ?? null) === $win['key'] ? 'is-active' : '' }} {{ $win['is_full'] ? 'is-full' : '' }}" href="{{ route('admin.appointments.index', ['slot_window' => $win['key'], 'search' => $search, 'service_type' => $serviceType, 'status' => request('status')]) }}">
                            <span>{{ $win['short_label'] }}</span>
                            <small>{{ $win['booked'] }}/{{ $win['capacity'] }}</small>
                        </a>
                    @endforeach
                </div>
            @endif
            <form class="search-form search-unified" method="GET" action="{{ route('admin.appointments.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search #ID, patient, doctor, queue, or status...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search || request("status") || ($serviceType ?? null) || ($slotWindow ?? null))
                        <a class="text-link" href="{{ route('admin.appointments.index') }}">Clear</a>
                    @endif
                </div>
                <div class="search-filters-row">
                    <select name="service_type" aria-label="Filter visit type">
                        <option value="">All visit types</option>
                        <option value="outpatient" @selected(($serviceType ?? null) === 'outpatient')>Outpatient</option>
                        <option value="medical_checkup" @selected(($serviceType ?? null) === 'medical_checkup')>Medical Checkup</option>
                    </select>
                    <select name="slot_window" aria-label="Filter 2-hour slot window">
                        <option value="">All 2-hour slots</option>
                        @foreach (($slotWindows ?? []) as $win)
                            <option value="{{ $win['key'] }}" @selected(($slotWindow ?? null) === $win['key'])>{{ $win['label'] }} ({{ $win['booked'] }}/{{ $win['capacity'] }})</option>
                        @endforeach
                    </select>
                    <select name="status" aria-label="Filter status">
                        <option value="">All statuses</option>
                        <option value="booked" @selected(request("status") === "booked")>Booked</option>
                        <option value="awaiting_qr_scan" @selected(request("status") === "awaiting_qr_scan")>Awaiting Qr Scan</option>
                        <option value="waiting" @selected(request("status") === "waiting")>Waiting</option>
                        <option value="in_consultation" @selected(request("status") === "in_consultation")>In Consultation</option>
                        <option value="payment_required" @selected(request("status") === "payment_required")>Payment Required</option>
                        <option value="completed" @selected(request("status") === "completed")>Completed</option>
                        <option value="cancelled" @selected(request("status") === "cancelled")>Cancelled</option>
                    </select>
                </div>
            </form>
        </section>

        @foreach ($sections as $section)
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <h2 style="margin:0;">{{ $section['title'] }}</h2>
                        <span class="status-pill pill-compact {{ $section['tone'] }}">{{ $section['prefix'] }}</span>
                    </div>
                    <span class="status-pill pill-compact">{{ $section['rows']->count() }} patient{{ $section['rows']->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table table-slim-aligned">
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
                            @forelse ($section['rows'] as $row)
                                @php
                                    $patient = $row['patient'];
                                    $latest = $row['latest'];
                                @endphp
                                <tr>
                                    <td><strong>#{{ $patient->id }}</strong></td>
                                    <td>{{ $patient->patient_name }}<br><span class="muted">{{ $patient->ic_number }}</span></td>
                                    <td class="nowrap-cell">{{ $row['dateRange'] }}</td>
                                    <td class="nowrap-cell">{{ $row['appointments']->count() }} records</td>
                                    <td>{{ $latest->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                    <td class="nowrap-cell"><strong>{{ $latest->queue?->queue_number ?? 'Pending' }}</strong></td>
                                    <td class="nowrap-cell"><span class="status-pill pill-compact">{{ $latest->careStatus() }}</span></td>
                                    <td>
                                        <details class="row-details">
                                            <summary class="btn btn-secondary btn-small btn-icon-only" title="View Details" aria-label="View Details"><i data-lucide="eye" aria-hidden="true"></i></summary>
                                            <div class="row-details-panel wide-details">
                                                <div class="table-wrap">
                                                    <table class="data-table compact-table table-slim-aligned">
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
                                                                    <td class="nowrap-cell">{{ $appointment->appointment_date->format('d M Y') }}<br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                                                    <td><span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span></td>
                                                                    <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}<br><span class="muted">{{ $appointment->doctor?->room ?? $appointment->queue?->room ?? 'Pending doctor' }}</span></td>
                                                                    <td class="cell-wrap">{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                                                                    <td>
                                                                        @if ($appointment->payment)
                                                                            <strong>RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</strong><br>
                                                                        @endif
                                                                        <span class="status-pill pill-compact">{{ $appointment->payment?->payment_status ?? 'pending' }}</span>
                                                                    </td>
                                                                    <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                                                    <td>{{ $appointment->displayHeight() }} / {{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : '—' }} / {{ $appointment->displayBmi() }}<br><span class="muted">Temp: {{ $appointment->screening?->temperature_c !== null ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : '—' }}</span></td>
                                                                    <td><span class="status-pill pill-compact">{{ $appointment->careStatus() }}</span></td>
                                                                    <td class="action-bar">
                                                                        <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.appointments.show', $appointment) }}" title="View" aria-label="View"><i data-lucide="eye" aria-hidden="true"></i></a>
                                                                        <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.appointments.edit', $appointment) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                                                                        <form class="delete-form" method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}" onsubmit="return confirm('Are you sure you want to permanently delete this appointment detail?')">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button class="btn btn-danger btn-small btn-icon-only" type="submit" title="Delete" aria-label="Delete"><i data-lucide="trash-2" aria-hidden="true"></i></button>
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
                                <tr><td colspan="8">No matching {{ strtolower($section['title']) }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection
