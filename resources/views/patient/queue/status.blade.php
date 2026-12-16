@extends('layouts.app')

@section('title', 'Queue Status - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Queue Status')

@section('content')
    <div class="grid">
        @include('partials.qr-window-alert', [
            'pendingVisit' => $appointment->appointment_status === 'awaiting_qr_scan' ? $appointment : null,
            'missedVisit' => $appointment->missed_check_in_at ? $appointment : null,
        ])
        @include('patient.partials.booking-pass', ['appointment' => $appointment])
        @include('patient.queue.tracker', ['appointment' => $appointment, 'progress' => $progress])

        <section class="panel appointment-summary">
            <div>
                <span class="muted">Appointment</span>
                <strong>{{ $appointment->appointment_date->format('M d, Y') }} · {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</strong>
            </div>
            <div>
                <span class="muted">Currently serving</span>
                <strong data-now-serving>{{ $nowServing }}</strong>
            </div>
            <div>
                <span class="muted">Room</span>
                <strong data-queue-room>{{ $appointment->queue?->room ?? 'Pending doctor' }}</strong>
            </div>
            <p class="muted">{{ $appointment->queue?->queue_number ? 'Queue number activated successfully.' : 'Your queue number is assigned after the clinic camera scans your QR.' }}</p>
        </section>
    </div>
@endsection
