@extends('layouts.app')

@section('title', 'Queue Status - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Queue Status')

@section('content')
    <div class="grid">
        @if ($appointment->appointment_status !== 'completed')
            @include('patient.queue.tracker', ['appointment' => $appointment, 'progress' => $progress])
        @endif

        @include('partials.qr-window-alert', [
            'pendingVisit' => $appointment->appointment_status === 'awaiting_qr_scan' ? $appointment : null,
            'missedVisit' => $appointment->missed_check_in_at ? $appointment : null,
        ])

        @if ($appointment->payment?->payment_status === 'paid')
            <section class="slim-alert-ribbon is-emerald" role="status">
                <span class="slim-alert-icon"><i data-lucide="badge-check" aria-hidden="true"></i></span>
                <div class="slim-alert-copy">
                    <span class="status-pill pill-compact success">Paid · {{ $appointment->payment->payment_method }}</span>
                    <strong>Receipt &amp; Report Ready</strong>
                </div>
                <div class="action-bar" style="gap:5px;flex-wrap:nowrap;">
                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('patient.payments.receipt', $appointment->payment) }}" title="Print Receipt" aria-label="Print Receipt"><i data-lucide="printer" aria-hidden="true"></i></a>
                    @if ($appointment->medicalRecord)
                        <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('patient.records.report', $appointment->medicalRecord) }}" title="View Report" aria-label="View Report"><i data-lucide="eye" aria-hidden="true"></i></a>
                    @endif
                </div>
            </section>
        @endif

        @include('patient.partials.booking-pass', ['appointment' => $appointment])

        <section class="panel panel-slim appointment-summary-slim">
            <div><span class="muted">Slot</span><strong>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</strong></div>
            <div><span class="muted">Currently Serving</span><strong data-now-serving>{{ $nowServing }}</strong></div>
            <div><span class="muted">Room</span><strong data-queue-room>{{ $appointment->queue?->room ?? 'Pending doctor' }}</strong></div>
            <div><span class="muted">Check-In Status</span><strong>{{ $appointment->queue?->queue_number ? 'Queue number activated successfully.' : 'Show QR at camera' }}</strong></div>
        </section>
    </div>
@endsection
