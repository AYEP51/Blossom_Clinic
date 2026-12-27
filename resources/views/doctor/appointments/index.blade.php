@extends('layouts.app')

@section('title', 'Appointment List - Blossom Clinic')
@section('eyebrow', 'Doctor / Appointment List')
@section('page_title', 'Appointment List')

@section('content')
    @php
        $buildGroupRows = function ($isCheckup) use ($appointmentRows) {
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
        if (!$serviceType || $serviceType === 'outpatient') {
            $sections[] = ['title' => 'Outpatient Appointments', 'prefix' => 'A001+', 'tone' => 'success', 'rows' => $buildGroupRows(false)];
        }
        if (!$serviceType || $serviceType === 'medical_checkup') {
            $sections[] = ['title' => 'Medical Checkup Appointments', 'prefix' => 'B001+', 'tone' => 'warning', 'rows' => $buildGroupRows(true)];
        }
    @endphp

    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Patient Pre-Check Appointments</h2>
                <div class="action-bar">
                    <a class="btn {{ !$serviceType ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.appointments.index', ['search' => $search]) }}">All</a>
                    <a class="btn {{ $serviceType === 'outpatient' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.appointments.index', ['service_type' => 'outpatient', 'search' => $search]) }}">Outpatient</a>
                    <a class="btn {{ $serviceType === 'medical_checkup' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.appointments.index', ['service_type' => 'medical_checkup', 'search' => $search]) }}">Medical Checkup</a>
                    <a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.index') }}"><i data-lucide="list-checks"></i> View Patient Queue</a>
                </div>
            </div>

            <form class="search-form search-unified" method="GET" action="{{ route('doctor.appointments.index') }}">
                @if ($serviceType)
                    <input type="hidden" name="service_type" value="{{ $serviceType }}">
                @endif
                @if ($slotWindow ?? null)
                    <input type="hidden" name="slot_window" value="{{ $slotWindow }}">
                @endif
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search #ID, patient, IC, phone, symptoms, queue, or status...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search || ($slotWindow ?? null))
                        <a class="text-link" href="{{ route('doctor.appointments.index', ['service_type' => $serviceType]) }}">Clear</a>
                    @endif
                </div>
            </form>
            @if (!empty($slotWindows))
                <div class="slot-capacity-strip" aria-label="Today's 7 independent 2-hour slots">
                    <a class="slot-cap-pill {{ empty($slotWindow) ? 'is-active' : '' }}" href="{{ route('doctor.appointments.index', ['service_type' => $serviceType, 'search' => $search]) }}"><span>All Slots</span></a>
                    @foreach ($slotWindows as $win)
                        <a class="slot-cap-pill {{ ($slotWindow ?? null) === $win['key'] ? 'is-active' : '' }} {{ $win['is_full'] ? 'is-full' : '' }}" href="{{ route('doctor.appointments.index', ['service_type' => $serviceType, 'slot_window' => $win['key'], 'search' => $search]) }}">
                            <span>{{ $win['short_label'] }}</span>
                            <small>{{ $win['booked'] }}/{{ $win['capacity'] }}</small>
                        </a>
                    @endforeach
                </div>
            @endif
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
                <div class="table-wrap table-scroll-20">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Date / Slot</th>
                                <th>Patient ID</th>
                                <th>Patient</th>
                                <th>Temp</th>
                                <th>Queue</th>
                                <th>Status</th>
                                <th>Fee &amp; Payment</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php($flatAppointments = $section['rows']->flatMap(fn ($row) => $row['appointments'])->values())
                            @forelse ($flatAppointments as $appointment)
                                <tr>
                                    <td class="nowrap-cell"><strong>{{ $appointment->appointment_date->format('d M Y') }}</strong><br><span class="muted">{{ $appointment->slotWindowLabel() }}</span></td>
                                    <td><strong>#{{ $appointment->patient->id }}</strong></td>
                                    <td>
                                        <strong>{{ $appointment->patient->patient_name }}</strong><br>
                                        <span class="muted">{{ $appointment->patient->ic_number }} &middot; {{ $appointment->patient->phone_number }}</span>
                                    </td>
                                    <td>{{ $appointment->screening?->temperature_c !== null ? number_format((float) $appointment->screening->temperature_c, 1).' °C' : '—' }}</td>
                                    <td class="nowrap-cell"><strong>{{ $appointment->queue?->queue_number ?? 'Pending' }}</strong></td>
                                    <td class="nowrap-cell"><span class="status-pill pill-compact">{{ $appointment->careStatus() }}</span></td>
                                    <td class="nowrap-cell">
                                        @if ($appointment->payment)
                                            <strong>RM {{ number_format((float) $appointment->payment->payment_amount, 2) }}</strong> <span class="muted">({{ $appointment->payment->payment_status }})</span>
                                        @else
                                            <span class="muted">pending</span>
                                        @endif
                                    </td>
                                    <td class="action-bar nowrap-cell">
                                        <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('doctor.appointments.show', $appointment) }}" title="View Details" aria-label="View Details"><i data-lucide="eye" aria-hidden="true"></i></a>
                                        <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('doctor.appointments.screening.edit', $appointment) }}" title="Edit Screening" aria-label="Edit Screening"><i data-lucide="pencil" aria-hidden="true"></i></a>
                                        @if ($appointment->queue)
                                            <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('doctor.queue.show', $appointment->queue) }}" title="Consultation Area" aria-label="Consultation Area"><i data-lucide="file-pen-line" aria-hidden="true"></i></a>
                                        @endif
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
