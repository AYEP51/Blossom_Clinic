@extends('layouts.app')

@section('title', 'My Queue - Blossom Clinic')
@section('eyebrow', 'Patient / Digital Queue')
@section('page_title', 'My Queue')

@section('content')
    {{-- My queue page: patient tracks current serving number and their own queue status. --}}
    <div class="grid">
        @if ($activeAppointment)
            <section class="panel panel-slim">
                <div class="live-queue-bar">
                    <div class="live-queue-head">
                        <h2>Live Queue Status</h2>
                        <span class="muted">{{ $patientsAhead }} ahead · auto-refresh 15s</span>
                    </div>
                    <div class="queue-card-slim">
                        <div class="queue-stat-chip">
                            <span class="muted">Now Serving</span>
                            <strong>{{ $nowServing }}</strong>
                        </div>
                        <span class="queue-divider-slim"></span>
                        <div class="queue-stat-chip">
                            <span class="muted">Your Number</span>
                            <strong class="is-rose">{{ $activeQueue?->queue_number ?? ($activeQueue?->queue_status === 'awaiting_scan' ? 'Scan QR' : 'Pending') }}</strong>
                        </div>
                        <span class="queue-divider-slim"></span>
                        <div class="queue-stat-chip">
                            <span class="muted">Room</span>
                            <strong>{{ $activeQueue?->room ?? 'Waiting' }}</strong>
                        </div>
                        <span class="status-pill pill-compact {{ $activeQueue?->queue_status === 'waiting' ? 'success' : 'warning' }}">{{ $activeQueue?->queue_status ? ucwords(str_replace('_', ' ', $activeQueue->queue_status)) : 'No active queue' }}</span>
                    </div>
                </div>
            </section>

            @include('patient.queue.tracker', ['appointment' => $activeAppointment, 'progress' => $progress])
            @include('patient.partials.booking-pass', ['appointment' => $activeAppointment])
        @endif

        <section class="panel panel-slim">
            <div class="panel-title">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 style="margin:0;">Queue Timeline</h2>
                    <span class="status-pill pill-compact">{{ $appointments->count() }} entries</span>
                </div>
                @if (! $activeAppointment)
                    <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create') }}">
                        <i data-lucide="calendar-plus" aria-hidden="true"></i> Book Appointment
                    </a>
                @endif
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('patient.queue.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search queue number, doctor, date, or status...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search)
                        <a class="text-link" href="{{ route('patient.queue.index') }}">Clear</a>
                    @endif
                </div>
            </form>
            <div class="timeline timeline-slim">
                @forelse ($appointments as $appointment)
                    <div class="timeline-item">
                        <span class="timeline-dot">{{ $appointment->queue?->queue_number ?? '—' }}</span>
                        <div class="timeline-copy">
                            <strong class="timeline-doctor">{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</strong>
                            <span class="timeline-meta muted">{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</span>
                        </div>
                        <span class="status-pill pill-compact {{ $appointment->appointment_status === 'cancelled' || $appointment->missed_check_in_at ? 'warning' : ($appointment->appointment_status === 'completed' ? 'success' : '') }}">
                            @if ($appointment->appointment_status === 'cancelled' || $appointment->missed_check_in_at)
                                {{ $appointment->careStatus() }}
                            @else
                                {{ $appointment->queue?->queue_status ? ucwords(str_replace('_', ' ', $appointment->queue->queue_status)) : 'Not assigned' }}
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="muted">No queue activity yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
