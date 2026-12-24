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
        @include('reports.partials.report-styles', ['isPdf' => false])
        <div class="report-view-frame no-table-search">
            @include('reports.clinical-report', [
                'appointment' => $record->appointment,
                'viewerRole' => 'patient',
                'isMultiSheet' => false,
            ])
        </div>

        <div class="action-bar no-print" style="margin-top:12px;justify-content:center;">
            <a class="btn btn-secondary btn-small" href="{{ route('patient.records.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back to Medical Records</a>
            <a class="btn btn-primary btn-small" href="{{ route('patient.records.download', $record) }}" download data-no-loader><i data-lucide="file-down" aria-hidden="true"></i> Download PDF</a>
            <button class="btn btn-secondary btn-small" type="button" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i> Print Report</button>
        </div>
    @endif
@endsection
