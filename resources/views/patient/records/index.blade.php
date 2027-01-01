@extends('layouts.app')

@section('title', 'Medical Records - Blossom Clinic')
@section('eyebrow', 'Patient / Medical Records')
@section('page_title', 'Medical Records')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <h2>Consultation Records</h2>
            <span class="status-pill pill-compact">{{ $records->count() }} records</span>
        </div>
        <form class="search-form search-unified" method="GET" action="{{ route('patient.records.index') }}">
            <div class="search-primary-row">
                <div class="search-input-wrap">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input name="search" value="{{ $search }}" placeholder="Search diagnosis, treatment, medication, doctor, or date...">
                </div>
                <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('patient.records.index') }}">Clear</a>
                @endif
            </div>
        </form>
        <div class="table-wrap">
            <table class="data-table table-slim-aligned">
                <thead>
                    <tr>
                        <th>Report Date</th>
                        <th>Visit Type</th>
                        <th>Doctor</th>
                        <th>Diagnosis &amp; Medication</th>
                        <th>Body Metrics</th>
                        <th>Follow-Up</th>
                        <th>Report</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td class="nowrap-cell"><strong>{{ $record->record_date->format('d M Y') }}</strong></td>
                            <td class="nowrap-cell"><span class="status-pill pill-compact {{ $record->appointment?->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $record->appointment?->serviceTypeLabel() ?? 'Outpatient' }}</span></td>
                            <td>{{ $record->doctor->doctor_name }}<br><span class="muted">{{ $record->doctor->specialization }}</span></td>
                            <td class="cell-wrap"><strong>{{ $record->diagnosis }}</strong><br><span class="muted">{{ $record->medicine ?: 'No medication prescribed' }}</span></td>
                            <td class="nowrap-cell">{{ $record->appointment?->displayHeight() ?? '—' }} · {{ $record->appointment?->weight_kg ? $record->appointment->weight_kg . ' kg' : '—' }}<br><span class="muted">BMI @include('partials.bmi-badge', ['bmi' => $record->appointment?->bmi, 'compact' => true, 'empty' => '—'])</span></td>
                            <td class="nowrap-cell">{{ $record->follow_up_date?->format('d M Y') ?? $record->follow_up_at?->format('d M Y') ?? '—' }}</td>
                            <td class="action-bar nowrap-cell">
                                <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('patient.records.report', $record) }}" title="View Report" aria-label="View Report"><i data-lucide="eye" aria-hidden="true"></i></a>
                                <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('patient.records.download', $record) }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No medical records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
