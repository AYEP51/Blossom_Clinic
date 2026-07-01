@extends('layouts.app')

@section('title', 'Patient Queue - Blossom Clinic')
@section('eyebrow', 'Doctor / Patient Queue')
@section('page_title', 'Patient Queue')

@section('content')
    {{-- Doctor queue page: doctor calls next patient and opens consultation form. --}}
    <div class="grid">
        <section class="metric-grid">
            <div class="metric-card"><span class="metric-icon"><i data-lucide="hourglass"></i></span><div><div class="metric-value">{{ $waitingQueues->where('queue_status', 'waiting')->count() }}</div><span class="muted">Waiting</span></div></div>
            <div class="metric-card"><span class="metric-icon"><i data-lucide="volume-2"></i></span><div><div class="metric-value">{{ $waitingQueues->where('queue_status', 'called')->count() }}</div><span class="muted">Called</span></div></div>
            <div class="metric-card"><span class="metric-icon"><i data-lucide="door-open"></i></span><div><div class="metric-value">{{ $doctor->room }}</div><span class="muted">Consultation Room</span></div></div>
            <div class="metric-card"><span class="metric-icon"><i data-lucide="check-check"></i></span><div><div class="metric-value">{{ $completedToday }}</div><span class="muted">Completed Today</span></div></div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Called & Waiting Patients</h2>
                <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit"><i data-lucide="megaphone"></i> Call Next Patient</button>
                </form>
            </div>
            <form class="search-form" method="GET" action="{{ route('doctor.queue.index') }}">
                <input name="search" value="{{ $search }}" placeholder="Search patient ID, patient, appointment, payment, queue, status, date, room, or amount">
                <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('doctor.queue.index') }}">Clear</a>
                @endif
            </form>
            <div class="table-wrap">
                <table class="data-table compact-table">
                    <thead>
                        <tr>
                            <th>Queue</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Payment</th>
                            <th>Check-In</th>
                            <th>Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($waitingQueues as $queue)
                            <tr>
                                <td><strong>{{ $queue->queue_number }}</strong></td>
                                <td><strong>#{{ $queue->appointment->patient->id }}</strong></td>
                                <td>{{ $queue->appointment->patient->patient_name }}<br><span class="muted">{{ $queue->appointment->patient->ic_number }}</span></td>
                                <td>{{ $queue->appointment->payment?->payment_status ?? 'pending' }}</td>
                                <td>{{ $queue->check_in_time?->format('h:i A') ?? '-' }}</td>
                                <td><span class="status-pill {{ $queue->queue_status === 'called' ? 'warning' : 'success' }}">{{ str_replace('_', ' ', $queue->queue_status) }}</span></td>
                                <td><a class="btn btn-primary btn-small" href="{{ route('doctor.queue.show', $queue) }}"><i data-lucide="file-pen-line"></i> Details</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">No waiting patients.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Completed Today</h2>
                <span class="status-pill success">{{ $completedQueues->count() }} done</span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table">
                    <thead>
                        <tr>
                            <th>Queue</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Completed</th>
                            <th>Report</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($completedQueues as $queue)
                            <tr>
                                <td><strong>{{ $queue->queue_number }}</strong></td>
                                <td><strong>#{{ $queue->appointment->patient->id }}</strong></td>
                                <td>{{ $queue->appointment->patient->patient_name }}</td>
                                <td>{{ $queue->completed_at?->format('h:i A') ?? '-' }}</td>
                                <td><a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.show', $queue) }}"><i data-lucide="eye"></i> View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">No completed patients today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
