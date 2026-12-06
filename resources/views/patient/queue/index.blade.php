@extends('layouts.app')

@section('title', 'My Queue - Blossom Clinic')
@section('eyebrow', 'Patient / Digital Queue')
@section('page_title', 'My Queue')

@section('content')
    {{-- My queue page: patient tracks current serving number and their own queue status. --}}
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
                        <span class="muted">{{ $activeQueue?->room ?? 'Waiting for room' }}</span>
                    </div>
                    <span class="queue-divider"></span>
                    <div>
                        <span class="muted">Your Number</span>
                        <span class="queue-number rose">{{ $activeQueue?->queue_number ?? ($activeQueue?->queue_status === 'awaiting_scan' ? 'Scan QR' : 'Pending') }}</span>
                        <span class="status-pill {{ $activeQueue?->queue_status === 'waiting' ? 'success' : 'warning' }}">{{ $activeQueue?->queue_status ? str_replace('_', ' ', $activeQueue->queue_status) : 'No active queue' }}</span>
                    </div>
                </div>
            </div>

            <div class="panel announcement">
                <h2>Queue Reminder</h2>
                <p>{{ $patientsAhead }} patient{{ $patientsAhead === 1 ? '' : 's' }} ahead of you. The timeline refreshes every 15 seconds and estimates 10–20 minutes per consultation.</p>
            </div>
        </section>

        @if ($activeAppointment)
            @include('patient.queue.tracker', ['appointment' => $activeAppointment, 'progress' => $progress])
            @include('patient.partials.booking-pass', ['appointment' => $activeAppointment])
        @endif

        <section class="panel">
            <div class="panel-title">
                <h2>Queue Timeline</h2>
            </div>
            <form class="search-form" method="GET" action="{{ route('patient.queue.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search queue number, status, patient, doctor, payment, date, room, QR, or amount">
                <button class="btn btn-secondary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('patient.queue.index') }}">Clear</a>
                @endif
            </form>
            <div class="timeline">
                @forelse ($appointments as $appointment)
                    <div class="timeline-item">
                        <span class="timeline-dot">{{ $appointment->queue?->queue_number ? substr($appointment->queue->queue_number, -3) : '-' }}</span>
                        <div>
                            <strong>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong>
                            <p class="muted">{{ $appointment->appointment_date->format('M d, Y') }} &middot; {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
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
