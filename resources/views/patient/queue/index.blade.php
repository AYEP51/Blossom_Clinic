@extends('layouts.app')

@section('title', 'My Queue - Blossom Clinic')
@section('eyebrow', 'Patient / Digital Queue')
@section('page_title', 'My Queue')

@section('content')
    <div class="grid">
        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Live Queue Status</h2>
                    @if ($activeAppointment)
                        <span class="status-pill">{{ str_replace('_', ' ', $activeAppointment->appointment_status) }}</span>
                    @endif
                </div>
                <div class="queue-card">
                    <div>
                        <span class="muted">Now Serving</span>
                        <span class="queue-number">{{ $nowServing }}</span>
                        <span class="muted">{{ $activeAppointment?->doctor->room ?? 'Room 2' }}</span>
                    </div>
                    <span class="queue-divider"></span>
                    <div>
                        <span class="muted">Your Number</span>
                        <span class="queue-number rose">{{ $activeQueue?->queue_number ?? 'Pending' }}</span>
                        <span class="status-pill {{ $activeQueue?->queue_status === 'waiting' ? 'success' : 'warning' }}">{{ $activeQueue?->queue_status ? str_replace('_', ' ', $activeQueue->queue_status) : 'No active queue' }}</span>
                    </div>
                </div>
            </div>

            <div class="panel announcement">
                <h2>Queue Reminder</h2>
                <p>{{ $patientsAhead }} patient{{ $patientsAhead === 1 ? '' : 's' }} ahead of you. Keep this page open after QR activation for your latest queue state.</p>
                @if ($activeAppointment && $activeQueue?->queue_status === 'awaiting_scan')
                    <a class="btn btn-primary" href="{{ route('patient.queue.activation', $activeAppointment) }}">Open QR Activation</a>
                @endif
            </div>
        </section>

        @if ($activeAppointment && $activeQueue?->queue_status === 'awaiting_scan')
            <section class="panel qr-compact-panel">
                <div class="panel-title">
                    <h2>Attendance QR</h2>
                    <span class="status-pill warning">Not scanned yet</span>
                </div>
                <div class="qr-compact">
                    <div class="qr-art">{!! \App\Support\QrCodeSvg::render($activeQueue->qr_code, 6) !!}</div>
                    <div>
                        <strong>{{ $activeQueue->qr_code }}</strong>
                        <p class="muted">Show this QR at Blossom Clinic reception. After physical scan, your queue number will be generated automatically.</p>
                        <a class="btn btn-secondary" href="{{ route('patient.queue.activation', $activeAppointment) }}">Open Full QR</a>
                    </div>
                </div>
            </section>
        @endif

        <section class="panel">
            <div class="panel-title">
                <h2>Queue Timeline</h2>
            </div>
            <form class="search-form" method="GET" action="{{ route('patient.queue.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search queue number, status, or doctor">
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('patient.queue.index') }}">Clear</a>
                @endif
            </form>
            <div class="timeline">
                @forelse ($appointments as $appointment)
                    <div class="timeline-item">
                        <span class="timeline-dot">{{ $appointment->queue?->queue_number ? substr($appointment->queue->queue_number, -3) : '-' }}</span>
                        <div>
                            <strong>{{ $appointment->doctor->doctor_name }}</strong>
                            <p class="muted">{{ $appointment->appointment_date->format('M d, Y') }} · {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                        </div>
                        <span class="status-pill">{{ $appointment->queue?->queue_status ? str_replace('_', ' ', $appointment->queue->queue_status) : 'not assigned' }}</span>
                    </div>
                @empty
                    <p>No queue activity yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
