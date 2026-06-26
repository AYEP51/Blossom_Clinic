@extends('layouts.app')

@section('title', 'Appointment Details - Blossom Clinic')
@section('eyebrow', 'Admin / Appointment Details')
@section('page_title', 'Appointment Details')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Manage Appointment Details</h2>
            <span class="status-pill">{{ $appointments->count() }} records</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>Date</th>
                        <th>Symptoms</th>
                        <th>Payment</th>
                        <th>Queue</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        <tr>
                            <td>{{ $appointment->patient->patient_name }}</td>
                            <td>{{ $appointment->doctor->doctor_name }}</td>
                            <td>{{ $appointment->appointment_date->format('M d, Y') }}<br>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</td>
                            <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                            <td>{{ $appointment->payment?->payment_status ?? 'pending' }}</td>
                            <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                            <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small" href="{{ route('admin.appointments.show', $appointment) }}">View</a>
                                <a class="btn btn-primary btn-small" href="{{ route('admin.appointments.edit', $appointment) }}">Update</a>
                                <form class="delete-form" method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
