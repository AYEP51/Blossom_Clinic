@extends('layouts.app')

@section('title', 'History Report - Blossom Clinic')
@section('eyebrow', 'Doctor / History Report')
@section('page_title', 'History Report')

@section('content')
    {{-- Doctor history report page: search, print, or download completed reports. --}}
    <div class="grid">
        <section class="metric-grid kpi-strip-slim">
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="file-heart"></i></span>
                <div>
                    <div class="metric-value">{{ $records->count() }}</div>
                    <span class="muted">Medical Records</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="calendar-check"></i></span>
                <div>
                    <div class="metric-value">{{ $completedAppointments->count() }}</div>
                    <span class="muted">Completed Appointments</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="users"></i></span>
                <div>
                    <div class="metric-value">{{ $records->pluck('patient_id')->unique()->count() }}</div>
                    <span class="muted">Patients Handled</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon"><i data-lucide="stethoscope"></i></span>
                <div>
                    <div class="metric-value">{{ $doctor->room }}</div>
                    <span class="muted">{{ $doctor->specialization }}</span>
                </div>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Consultation History</h2>
                <div class="action-bar">
                    <a class="btn {{ !$serviceType ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.records.index', ['search' => $search]) }}">All</a>
                    <a class="btn {{ $serviceType === 'outpatient' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.records.index', ['service_type' => 'outpatient', 'search' => $search]) }}">Outpatient</a>
                    <a class="btn {{ $serviceType === 'medical_checkup' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.records.index', ['service_type' => 'medical_checkup', 'search' => $search]) }}">Medical Checkup</a>
                </div>
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('doctor.records.index') }}">
                @if ($serviceType)
                    <input type="hidden" name="service_type" value="{{ $serviceType }}">
                @endif
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search #ID, patient, diagnosis, medication, date, or queue...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search)
                        <a class="text-link" href="{{ route('doctor.records.index') }}">Clear</a>
                    @endif
                </div>
            </form>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Visit Type</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Diagnosis</th>
                            <th>Medication</th>
                            <th>Height</th><th>Weight</th><th>BMI</th><th>Temp</th>
                            <th>Fee (RM)</th>
                            <th>Follow-Up</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td>{{ $record->record_date->format('M d, Y') }}</td>
                                <td><span class="status-pill {{ $record->appointment?->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $record->appointment?->serviceTypeLabel() ?? 'Outpatient' }}</span></td>
                                <td><strong>#{{ $record->patient->id }}</strong></td>
                                <td>{{ $record->patient->patient_name }}</td>
                                <td class="cell-wrap">{{ $record->diagnosis }}</td>
                                <td class="cell-wrap">{{ $record->medicine ?: '-' }}</td>
                                <td>{{ $record->appointment?->displayHeight() ?? '—' }}</td>
                                <td>{{ $record->appointment?->weight_kg ? $record->appointment->weight_kg . ' kg' : '—' }}</td>
                                <td>@include('partials.bmi-badge', ['bmi' => $record->appointment?->bmi, 'compact' => true, 'empty' => '—'])</td>
                                <td>{{ $record->appointment?->screening?->temperature_c !== null ? number_format((float) $record->appointment->screening->temperature_c, 1).' °C' : '—' }}</td>
                                <td>RM {{ number_format((float) ($record->consultation_fee ?? $record->appointment?->payment?->payment_amount ?? 80), 2) }}</td>
                                <td>{{ $record->follow_up_date?->format('M d, Y') ?? $record->follow_up_at?->format('M d, Y') ?? '—' }}</td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('doctor.records.print', $record->appointment) }}" title="View Report" aria-label="View Report"><i data-lucide="eye" aria-hidden="true"></i></a>
                                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('doctor.records.download', $record->appointment) }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13">No reports generated yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
