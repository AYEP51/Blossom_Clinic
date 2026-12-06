@extends('layouts.app')

@section('title', 'Detailed Consultation Report - Blossom Clinic')
@section('eyebrow', 'Medical Records / Detailed Consultation Report')
@section('page_title', 'Detailed Consultation Report')

@section('content')
    @if (! $record)
        <section class="panel">
            <h2>No consultation report yet</h2>
            <p class="muted">Your official report will appear after the doctor completes a consultation record.</p>
            <a class="btn btn-primary" href="{{ route('patient.history') }}"><i data-lucide="eye" aria-hidden="true"></i> View History</a>
        </section>
    @else
        <section class="report-sheet">
            <div class="report-header">
                <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
                <h2>Detailed Consultation Report</h2>
            </div>

            <div class="form-row" style="margin-top:14px;">
                <strong>Patient Name: {{ $patient->patient_name }}</strong>
                <strong>Patient ID: BC-NA-{{ $patient->id }}{{ $record->record_date->format('Ymd') }}</strong>
                <strong>Report Date: {{ $record->record_date->format('M d, Y') }}</strong>
            </div>

            <div class="report-grid">
                <div class="report-section">
                    <h3>Consultation Details</h3>
                    <p><strong>Consulting Physician</strong><br>{{ $record->doctor->doctor_name }}</p>
                    <p><strong>Consultation Date</strong><br>{{ $record->appointment->appointment_date->format('M d, Y') }}, {{ \Carbon\Carbon::parse($record->appointment->appointment_time)->format('h:i A') }}</p>
                    <p><strong>Clinic measurements</strong><br>Height: {{ $record->appointment->displayHeight() }} · Weight: {{ $record->appointment->weight_kg ? $record->appointment->weight_kg . ' kg' : 'Not recorded' }} · BMI: {{ $record->appointment->displayBmi() }}</p>

                    <h3>Physician&apos;s Notes</h3>
                    <p><strong>Chief Complaint</strong><br>{{ $record->notes }}</p>
                    <p><strong>Assessment &amp; Diagnosis</strong><br>{{ $record->diagnosis }}</p>
                    <p><strong>Treatment Plan</strong><br>{{ $record->treatment }}</p>
                </div>

                <div class="report-section">
                    <h3>Prescription Record</h3>
                    <p>{{ $record->prescription_record ?: $record->medicine }}</p>

                    <h3>Follow-Up &amp; Appointment Plan</h3>
                    <p>{{ $record->follow_up_at ? $record->follow_up_at->format('M d, Y h:i A') : 'Follow-up required when symptoms continue.' }}</p>

                    <h3>Next Steps &amp; Checklist</h3>
                    <p>Pay the consultation invoice before collecting any prescribed medication. Review your treatment plan and book a follow-up appointment if required.</p>

                    <h3>Administrative &amp; Pharmacy Info</h3>
                    <p>Payment Status: {{ $record->appointment->payment?->payment_status ?? 'pending' }}. Pharmacy collection status will be updated at the counter.</p>
                </div>
            </div>
        </section>

        <div class="form-row" style="margin-top:18px; justify-content:center;">
            <button class="btn btn-primary" type="button" onclick="window.print()"><i data-lucide="download" aria-hidden="true"></i> Download Official PDF Report</button>
            <button class="btn btn-muted" type="button" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i> Print Report</button>
        </div>
    @endif
@endsection
