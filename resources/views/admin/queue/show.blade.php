@extends('layouts.app')

@section('title', 'Queue Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Queue Detail')
@section('page_title', 'Queue Detail')

@section('content')
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('admin.queue.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <a class="btn btn-primary btn-icon-only" href="{{ route('admin.queue.edit', $queue) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                    <h2 style="margin:0;">Queue {{ $queue->queue_number ?? 'Pending' }} · {{ $queue->appointment?->patient?->patient_name ?? 'Patient' }}</h2>
                </div>
                <span class="status-pill pill-compact">{{ str_replace('_', ' ', $queue->queue_status) }}</span>
            </div>
            <div class="detail-grid">
                <div class="detail-item"><span>Queue Number</span><strong>{{ $queue->queue_number ?? 'Pending' }}</strong></div>
                <div class="detail-item"><span>Patient</span><strong>{{ $queue->appointment?->patient?->patient_name ?? '—' }}</strong></div>
                <div class="detail-item"><span>Visit Type</span><strong>{{ $queue->appointment?->serviceTypeLabel() ?? '—' }}</strong></div>
                <div class="detail-item"><span>Doctor</span><strong>{{ $queue->appointment?->doctor?->doctor_name ?? 'Waiting pool' }}</strong></div>
                <div class="detail-item"><span>Room</span><strong>{{ $queue->room ?? '—' }}</strong></div>
                <div class="detail-item"><span>Status</span><strong>{{ str_replace('_', ' ', $queue->queue_status) }}</strong></div>
                <div class="detail-item"><span>Check-In</span><strong>{{ $queue->check_in_time?->format('d M Y, h:i A') ?? '—' }}</strong></div>
                <div class="detail-item"><span>Called At</span><strong>{{ $queue->called_at?->format('d M Y, h:i A') ?? '—' }}</strong></div>
                <div class="detail-item"><span>Completed At</span><strong>{{ $queue->completed_at?->format('d M Y, h:i A') ?? '—' }}</strong></div>
                <div class="detail-item"><span>Payment</span><strong>{{ $queue->appointment?->payment ? ucfirst($queue->appointment->payment->payment_status) . ' · RM ' . number_format((float) $queue->appointment->payment->payment_amount, 2) : 'Pending' }}</strong></div>
            </div>
        </section>
    </div>
@endsection
