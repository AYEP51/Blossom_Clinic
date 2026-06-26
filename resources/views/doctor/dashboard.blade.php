@extends('layouts.app')

@section('title', 'Doctor Dashboard - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', $doctor->doctor_name)

@section('content')
    <div class="grid">
        <section class="metric-grid">
            <div class="metric-card">
                <span class="metric-icon">A</span>
                <div>
                    <div class="metric-value">{{ $todayAppointments }}</div>
                    <span class="muted">Today Appointments</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">Q</span>
                <div>
                    <div class="metric-value">{{ $waitingQueues->where('queue_status', 'waiting')->count() }}</div>
                    <span class="muted">Waiting Queue</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">R</span>
                <div>
                    <div class="metric-value">{{ $pendingRecords }}</div>
                    <span class="muted">Records To Update</span>
                </div>
            </div>
            <div class="metric-card">
                <span class="metric-icon">C</span>
                <div>
                    <div class="metric-value">{{ $todayCompleted }}</div>
                    <span class="muted">Completed</span>
                </div>
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Doctor Workspace</h2>
                    <span class="status-pill success">{{ $doctor->room }}</span>
                </div>
                <div class="quick-grid">
                    <a class="quick-action" href="{{ route('doctor.appointments.index') }}">Appointment List</a>
                    <a class="quick-action" href="{{ route('doctor.queue.index') }}">Patient Queue</a>
                    <a class="quick-action" href="{{ route('doctor.records.index') }}">History Report</a>
                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                        @csrf
                        <button class="quick-action" type="submit">Call Next Patient</button>
                    </form>
                </div>
            </div>

            <div class="panel announcement">
                <h2>Clinic Announcements</h2>
                <p>Use Patient Queue to call the next queue number. Use Appointment List to complete consultation notes and prescriptions.</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-title">
                <h2>Next Patients</h2>
                <a class="text-link" href="{{ route('doctor.queue.index') }}">View full queue</a>
            </div>
            <div class="timeline">
                @forelse ($waitingQueues->take(4) as $queue)
                    <div class="timeline-item">
                        <span class="timeline-dot">{{ $queue->queue_number ? substr($queue->queue_number, -3) : '-' }}</span>
                        <div>
                            <strong>{{ $queue->appointment->patient->patient_name }}</strong>
                            <p class="muted">{{ $queue->check_in_time?->format('h:i A') ?? 'Not checked in' }} · {{ str_replace('_', ' ', $queue->queue_status) }}</p>
                        </div>
                        <span class="status-pill">{{ $queue->queue_number ?? 'Pending' }}</span>
                    </div>
                @empty
                    <p>No waiting patients right now.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
