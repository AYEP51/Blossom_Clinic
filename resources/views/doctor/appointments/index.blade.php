@extends('layouts.app')

@section('title', 'Appointment List - Blossom Clinic')
@section('eyebrow', 'Doctor / Appointment List')
@section('page_title', 'Appointment List')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Patient Pre-Check Appointments</h2>
            <a class="btn btn-secondary" href="{{ route('doctor.queue.index') }}"><i data-lucide="list-checks"></i> View Patient Queue</a>
        </div>

        <form class="search-form" method="GET" action="{{ route('doctor.appointments.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search patient ID, patient name, IC, phone, symptoms, status, date, payment, queue, or room">
            <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('doctor.appointments.index') }}">Clear</a>
            @endif
        </form>

        <!-- Doctor appointment list: Patient ID is first so doctors can monitor records like SQLyog IDs. -->
        <div class="table-wrap">
            <table class="data-table compact-table">
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Symptoms</th>
                        <th>Queue</th>
                        <th>Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                        <tr>
                            <td><strong>#{{ $appointment->patient->id }}</strong></td>
                            <td>
                                <strong>{{ $appointment->appointment_date->format('M d, Y') }}</strong><br>
                                <span class="muted">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</span>
                            </td>
                            <td>
                                <strong>{{ $appointment->patient->patient_name }}</strong><br>
                                <span class="muted">{{ $appointment->patient->ic_number }} · {{ $appointment->patient->phone_number }}</span>
                            </td>
                            <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                            <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                            <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                            <td>
                                <details class="row-details">
                                    <summary class="btn btn-secondary btn-small"><i data-lucide="eye"></i> View Details</summary>
                                    <div class="row-details-panel">
                                        <div class="detail-grid compact-details">
                                            <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '-' }}</strong></div>
                                            <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment?->payment_status ?? 'pending' }}</strong></div>
                                            <div class="detail-item"><span>Room</span><strong>{{ $appointment->doctor->room }}</strong></div>
                                        </div>
                                        <p class="muted">Medicine and consultation records are updated from Patient Queue after the patient is called.</p>
                                        @if ($appointment->queue)
                                            <a class="btn btn-primary btn-small" href="{{ route('doctor.queue.show', $appointment->queue) }}"><i data-lucide="file-pen-line"></i> Open Queue Detail</a>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No appointments assigned.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
