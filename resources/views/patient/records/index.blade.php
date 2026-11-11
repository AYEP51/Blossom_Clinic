@extends('layouts.app')

@section('title', 'Medical Records - Blossom Clinic')
@section('eyebrow', 'Patient / Medical Records')
@section('page_title', 'Medical Records')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Consultation Records</h2>
            <span class="status-pill">{{ $records->count() }} records</span>
        </div>
        <form class="search-form" method="GET" action="{{ route('patient.records.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search diagnosis, treatment, medicine, doctor, date, payment, queue, or notes">
            <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('patient.records.index') }}">Clear</a>
            @endif
        </form>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Report Date</th>
                        <th>Doctor</th>
                        <th>Diagnosis</th>
                        <th>Medicine</th>
                        <th>Height</th><th>Weight</th><th>BMI</th>
                        <th>Follow-Up</th>
                        <th>Report</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $record)
                        <tr>
                            <td>{{ $record->record_date->format('M d, Y') }}</td>
                            <td>{{ $record->doctor->doctor_name }}<br><span class="muted">{{ $record->doctor->specialization }}</span></td>
                            <td>{{ $record->diagnosis }}</td>
                            <td>{{ $record->medicine ?: '-' }}</td>
                            <td>{{ $record->appointment?->height_cm ? $record->appointment->height_cm . ' cm' : '—' }}</td>
                            <td>{{ $record->appointment?->weight_kg ? $record->appointment->weight_kg . ' kg' : '—' }}</td>
                            <td>{{ $record->appointment?->bmi ?? '—' }}</td>
                            <td>{{ $record->follow_up_at?->format('M d, Y h:i A') ?? '-' }}</td>
                            <td><a class="btn btn-primary btn-small" href="{{ route('patient.records.report', $record) }}"><i data-lucide="file-text"></i> View Report</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">No medical records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
