@extends('layouts.app')

@section('title', 'Patient Queue - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Queue')
@section('page_title', 'Patient Queue')

@section('content')
    <div class="grid">
        <section class="metric-grid kpi-strip-slim">
            <div class="metric-card is-pending-glow"><span class="metric-icon"><i data-lucide="hourglass"></i></span><div><div class="metric-value">{{ $waitingCount }}</div><span class="muted">Waiting</span></div></div>
            <div class="metric-card kpi-glow-violet"><span class="metric-icon"><i data-lucide="megaphone"></i></span><div><div class="metric-value">{{ $calledCount }}</div><span class="muted">Called</span></div></div>
            <div class="metric-card is-paid-glow"><span class="metric-icon"><i data-lucide="check-check"></i></span><div><div class="metric-value">{{ $completedCount }}</div><span class="muted">Completed</span></div></div>
            <div class="metric-card kpi-glow-sky"><span class="metric-icon"><i data-lucide="list-ordered"></i></span><div><div class="metric-value">{{ $queues->count() }}</div><span class="muted">Total Queue</span></div></div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Manage Patient Queue (A001+ Outpatient · B001+ Checkup)</h2>
                <span class="status-pill pill-compact">{{ $queueRows->count() }} patients</span>
            </div>
            <form class="search-form search-unified search-inline-bar" method="GET" action="{{ route('admin.queue.index') }}">
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search #ID, patient, doctor, queue (A001/B001), or room...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search || request('status'))
                        <a class="text-link" href="{{ route('admin.queue.index') }}">Clear</a>
                    @endif
                </div>
                <div class="search-filters-row">
                    <select name="status" aria-label="Filter status">
                        <option value="">All statuses</option>
                        <option value="awaiting_scan" @selected(request('status') === 'awaiting_scan')>Awaiting Scan</option>
                        <option value="waiting" @selected(request('status') === 'waiting')>Waiting</option>
                        <option value="called" @selected(request('status') === 'called')>Called</option>
                        <option value="in_consultation" @selected(request('status') === 'in_consultation')>In Consultation</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
                    </select>
                </div>
            </form>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>#Pt ID</th>
                            <th>Patient</th>
                            <th>Latest Queue / Type</th>
                            <th>Doctor</th>
                            <th>Room</th>
                            <th>Check-In</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Total</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($queueRows as $row)
                            @php
                                $queue = $row['latestQueue'];
                                $patient = $row['patient'];
                            @endphp
                            <tr>
                                <td><strong>#{{ $patient->id }}</strong></td>
                                <td><strong>{{ $patient->patient_name }}</strong><br><span class="muted">{{ $patient->ic_number }}</span></td>
                                <td>
                                    <strong>{{ $queue->queue_number ?? 'Pending' }}</strong><br>
                                    <span class="status-pill pill-compact {{ $queue->appointment?->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $queue->appointment?->isMedicalCheckup() ? 'Checkup B' : 'Outp. A' }}</span>
                                </td>
                                <td>{{ $queue->appointment->doctor?->doctor_name ?? 'Next available' }}</td>
                                <td>{{ $queue->room }}</td>
                                <td>{{ $queue->check_in_time?->format('d M, h:i A') ?? '—' }}</td>
                                <td>
                                    @if ($queue->appointment?->appointment_status === 'cancelled' || $queue->appointment?->missed_check_in_at)
                                        <span class="status-pill pill-compact warning">{{ $queue->appointment->careStatus() }}</span>
                                    @else
                                        <span class="status-pill pill-compact">{{ str_replace('_', ' ', $queue->queue_status) }}</span>
                                    @endif
                                </td>
                                <td><span class="status-pill pill-compact {{ ($queue->appointment?->payment?->payment_status ?? 'pending') === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($queue->appointment?->payment?->payment_status ?? 'pending') }}</span></td>
                                <td>{{ $row['totalQueues'] }} records<br><span class="muted">{{ $row['completedQueues'] }} done</span></td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.queue.show', $queue) }}" title="View Queue" aria-label="View Queue"><i data-lucide="eye" aria-hidden="true"></i></a>
                                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.queue.edit', $queue) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                                    <form class="delete-form" method="POST" action="{{ route('admin.queue.destroy', $queue) }}" onsubmit="return confirm('Are you sure you want to permanently delete this queue detail?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-small btn-icon-only" type="submit" title="Delete" aria-label="Delete"><i data-lucide="trash-2" aria-hidden="true"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr data-empty-row><td colspan="10">No queue records matched your search.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
