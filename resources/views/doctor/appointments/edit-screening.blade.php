@extends('layouts.app')

@section('title', 'Edit Vital Signs - Blossom Clinic')
@section('eyebrow', 'Doctor / Edit Vital Signs')
@section('page_title', 'Edit Vital Signs & Screening')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ $backUrl }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">{{ $appointment->patient->patient_name }}</h2>
                <span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
            </div>
            <span class="status-pill pill-compact">{{ $appointment->queue?->queue_number ?? 'No queue' }}</span>
        </div>

        @include('partials.screening-edit-form', [
            'appointment' => $appointment,
            'actionUrl' => route('doctor.appointments.screening.update', $appointment),
        ])
    </section>
@endsection
