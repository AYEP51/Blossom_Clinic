@extends('layouts.app')

@section('title', 'History Report - Blossom Clinic')
@section('eyebrow', 'Doctor / History Report')
@section('page_title', 'History Report')

@section('content')
    {{-- Doctor history report page: search, print, or download completed reports. --}}
    <div class="grid">
        <section class="metric-grid">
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

        <section class="panel">
            <div class="panel-title">
                <h2>Consultation History</h2>
            </div>
            <form class="search-form" method="GET" action="{{ route('doctor.records.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search patient ID, patient, diagnosis, treatment, medicine, notes, payment, date, or queue">
                <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('doctor.records.index') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Diagnosis</th>
                            <th>Medicine</th>
                            <th>Height</th><th>Weight</th><th>BMI</th>
                            <th>Follow-Up</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            <tr>
                                <td>{{ $record->record_date->format('M d, Y') }}</td>
                                <td><strong>#{{ $record->patient->id }}</strong></td>
                                <td>{{ $record->patient->patient_name }}</td>
                                <td>{{ $record->diagnosis }}</td>
                                <td>{{ $record->medicine ?: '-' }}</td>
                                <td>{{ $record->appointment?->height_cm ? $record->appointment->height_cm . ' cm' : '—' }}</td>
                                <td>{{ $record->appointment?->weight_kg ? $record->appointment->weight_kg . ' kg' : '—' }}</td>
                                <td>{{ $record->appointment?->bmi ?? '—' }}</td>
                                <td>{{ $record->follow_up_at?->format('M d, Y h:i A') ?? '-' }}</td>
                                <td><span class="status-pill success">report generated</span></td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small" href="{{ route('doctor.records.print', $record->appointment) }}"><i data-lucide="printer"></i> Print</a>
                                    <a class="btn btn-primary btn-small" href="{{ route('doctor.records.download', $record->appointment) }}"><i data-lucide="download"></i> Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11">No reports generated yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
