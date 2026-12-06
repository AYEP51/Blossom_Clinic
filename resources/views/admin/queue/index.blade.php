@extends('layouts.app')

@section('title', 'Patient Queue - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Queue')
@section('page_title', 'Patient Queue')

@section('content')
    <div class="grid">
        <section class="metric-grid">
            <div class="metric-card"><span class="metric-icon">W</span><div><div class="metric-value">{{ $waitingCount }}</div><span class="muted">Waiting</span></div></div>
            <div class="metric-card"><span class="metric-icon">C</span><div><div class="metric-value">{{ $calledCount }}</div><span class="muted">Called</span></div></div>
            <div class="metric-card"><span class="metric-icon">D</span><div><div class="metric-value">{{ $completedCount }}</div><span class="muted">Completed</span></div></div>
            <div class="metric-card"><span class="metric-icon">Q</span><div><div class="metric-value">{{ $queues->count() }}</div><span class="muted">Total Queue</span></div></div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Manage Patient Queue</h2>
            </div>
            <form class="search-form" method="GET" action="{{ route('admin.queue.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search patient ID, patient, doctor, queue number, room, or status">
                <select name="status" aria-label="Filter status"><option value="">All statuses</option><option value="awaiting_scan" @selected(request("status") === "awaiting_scan")>Awaiting Scan</option><option value="waiting" @selected(request("status") === "waiting")>Waiting</option><option value="called" @selected(request("status") === "called")>Called</option><option value="in_consultation" @selected(request("status") === "in_consultation")>In Consultation</option><option value="completed" @selected(request("status") === "completed")>Completed</option></select><button class="btn btn-secondary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search / Filter</button>
                @if ($search || request("status"))
                    <a class="text-link" href="{{ route('admin.queue.index') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Latest Queue</th>
                            <th>Doctor</th>
                            <th>Room</th>
                            <th>Check-In</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Admin queue summary: one row per patient, full queue history stays in the Details page. -->
                        @foreach ($queueRows as $row)
                            @php
                                $queue = $row['latestQueue'];
                                $patient = $row['patient'];
                            @endphp
                            <tr>
                                <td><strong>#{{ $patient->id }}</strong></td>
                                <td>{{ $patient->patient_name }}<br><span class="muted">{{ $patient->ic_number }}</span></td>
                                <td><strong>{{ $queue->queue_number ?? 'Pending' }}</strong></td>
                                <td>{{ $queue->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                                <td>{{ $queue->room }}</td>
                                <td>{{ $queue->check_in_time?->format('M d, h:i A') ?? '-' }}</td>
                                <td><span class="status-pill">{{ str_replace('_', ' ', $queue->queue_status) }}</span></td>
                                <td>{{ $row['totalQueues'] }} records<br><span class="muted">{{ $row['completedQueues'] }} completed</span></td>
                                <td class="action-bar">
                                    <a class="btn btn-secondary btn-small" href="{{ route('admin.patients.show', $patient) }}">Details</a>
                                    <a class="btn btn-primary btn-small" href="{{ route('admin.queue.edit', $queue) }}"><i data-lucide="save" aria-hidden="true"></i> Update</a>
                                    <form class="delete-form" method="POST" action="{{ route('admin.queue.destroy', $queue) }}" onsubmit="return confirm('Are you sure you want to permanently delete this queue detail?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger btn-small" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
