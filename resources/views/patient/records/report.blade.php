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
            <div class="report-action-toolbar no-print">
                <a class="btn btn-secondary btn-compact" href="{{ route('patient.records.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <div class="report-action-group">
                    <a class="btn btn-secondary btn-icon-only" href="{{ route('patient.records.download', $record) }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                    <button class="btn btn-primary btn-icon-only" type="button" onclick="window.print()" title="Print Report" aria-label="Print Report"><i data-lucide="printer" aria-hidden="true"></i></button>
                </div>
            </div>
            @include('reports.clinical-report', [
                'appointment' => $record->appointment,
                'viewerRole' => 'patient',
                'isMultiSheet' => false,
            ])
        </div>
    @endif
@endsection
