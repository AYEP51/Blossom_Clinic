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
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr>
                            <th>Queue Number</th>
                            <td>{{ $queue->queue_number ?? 'Pending' }}</td>
                            <th>Patient</th>
                            <td>{{ $queue->appointment?->patient?->patient_name ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Visit Type</th>
                            <td>{{ $queue->appointment?->serviceTypeLabel() ?? '—' }}</td>
                            <th>Doctor</th>
                            <td>{{ $queue->appointment?->doctor?->doctor_name ?? 'Waiting pool' }}</td>
                        </tr>
                        <tr>
                            <th>Room</th>
                            <td>{{ $queue->room ?? '—' }}</td>
                            <th>Status</th>
                            <td>{{ str_replace('_', ' ', $queue->queue_status) }}</td>
                        </tr>
                        <tr>
                            <th>Check-In</th>
                            <td>{{ $queue->check_in_time?->format('d M Y, h:i A') ?? '—' }}</td>
                            <th>Called At</th>
                            <td>{{ $queue->called_at?->format('d M Y, h:i A') ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Completed At</th>
                            <td>{{ $queue->completed_at?->format('d M Y, h:i A') ?? '—' }}</td>
                            <th>Payment</th>
                            <td>{{ $queue->appointment?->payment ? ucfirst($queue->appointment->payment->payment_status) . ' · RM ' . number_format((float) $queue->appointment->payment->payment_amount, 2) : 'Pending' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
