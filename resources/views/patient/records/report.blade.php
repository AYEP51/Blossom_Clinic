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
        @include('reports.clinical-report', ['appointment' => $record->appointment, 'viewerRole' => 'patient'])

        <div class="form-row" style="margin-top:18px; justify-content:center;">
            <button class="btn btn-primary" type="button" onclick="window.print()"><i data-lucide="download" aria-hidden="true"></i> Download Official PDF Report</button>
            <button class="btn btn-muted" type="button" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i> Print Report</button>
        </div>
    @endif
@endsection
