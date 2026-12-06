@extends('layouts.app')

@section('title', 'Appointment List - Blossom Clinic')
@section('eyebrow', 'Doctor / Appointment List')
@section('page_title', 'Appointment List')

@section('content')
    {{-- Doctor appointment list: one row per patient, all visits inside View Details. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>Patient Pre-Check Appointments</h2>
            <a class="btn btn-secondary" href="{{ route('doctor.queue.index') }}"><i data-lucide="list-checks"></i> View Patient Queue</a>
        </div>

        <form class="search-form" method="GET" action="{{ route('doctor.appointments.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search patient ID (#1), patient name, IC, phone, symptoms, status, date, payment, queue, or room">
            <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('doctor.appointments.index') }}">Clear</a>
            @endif
        </form>

        <!-- Doctor appointment list: one row per patient ID, with all appointment records inside View Details. -->
        <div class="table-wrap">
            <table class="data-table compact-table">
                <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Patient</th>
                        <th>Date Range</th>
                        <th>Appointments</th>
                        <th>Latest Queue</th>
                        <th>Latest Status</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointmentRows as $row)
                        @php
                            $patient = $row['patient'];
                            $latest = $row['latest'];
                        @endphp
                        <tr>
                            <td><strong>#{{ $patient->id }}</strong></td>
                            <td>
                                <strong>{{ $patient->patient_name }}</strong><br>
                                <span class="muted">{{ $patient->ic_number }} &middot; {{ $patient->phone_number }}</span>
                            </td>
                            <td>{{ $row['dateRange'] }}</td>
                            <td>{{ $row['appointments']->count() }} records</td>
                            <td>{{ $latest->queue?->queue_number ?? 'Pending' }}</td>
                            <td><span class="status-pill">{{ $latest->careStatus() }}</span></td>
                            <td>
                                <details class="row-details">
                                    <summary class="btn btn-secondary btn-small"><i data-lucide="eye"></i> View Details</summary>
                                    <div class="row-details-panel wide-details">
                                        <div class="table-wrap">
                                            <table class="data-table compact-table">
                                                <thead>
                                                    <tr>
                                                        <th>Date / Time</th>
                                                        <th>Patient</th>
                                                        <th>Symptoms</th>
                                                        <th>Queue</th>
                                                        <th>Status</th>
                                                        <th>Payment</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($row['appointments'] as $appointment)
                                                        <tr>
                                                            <td>{{ $appointment->appointment_date->format('M d, Y') }}<br><span class="muted">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</span></td>
                                                            <td>{{ $appointment->patient->patient_name }}<br><span class="muted">#{{ $appointment->patient->id }}</span></td>
                                                            <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                                                            <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                                            <td><span class="status-pill">{{ $appointment->careStatus() }}</span></td>
                                                            <td>{{ $appointment->payment?->payment_status ?? 'pending' }}</td>
                                                            <td>
                                                                @if ($appointment->queue)
                                                                    <a class="btn btn-primary btn-small" href="{{ route('doctor.queue.show', $appointment->queue) }}"><i data-lucide="file-pen-line"></i> Queue Detail</a>
                                                                @else
                                                                    <span class="muted">No queue</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <p class="muted">Medicine and consultation records are updated from Patient Queue after the patient is called.</p>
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
