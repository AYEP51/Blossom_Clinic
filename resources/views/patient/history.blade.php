@extends('layouts.app')

@section('title', 'Booking and Payment History - Blossom Clinic')
@section('eyebrow', 'Medical Records / History')
@section('page_title', 'Booking and Payment History')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Booking and Payment History</h2>
            <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus" aria-hidden="true"></i> Book Next Appointment</a>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Doctor</th>
                        <th>Symptoms</th>
                        <th>Payment</th>
                        <th>Queue</th>
                        <th>Status</th>
                        <th>Report</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($appointments as $appointment)
                        <tr>
                            <td>{{ $appointment->appointment_date->format('M d, Y') }}<br>{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</td>
                            <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}<br><span class="muted">{{ $appointment->doctor?->specialization ?? 'Assigned by queue' }}</span></td>
                            <td>{{ implode(', ', $appointment->symptom_details ?? []) }}</td>
                            <td>RM {{ number_format($appointment->payment?->payment_amount ?? 0, 2) }}<br><span class="status-pill {{ $appointment->payment?->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $appointment->payment?->payment_status ?? 'pending' }}</span></td>
                            <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                            <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                            <td>
                                @if ($appointment->medicalRecord)
                                    <a class="text-link" href="{{ route('patient.records.report', $appointment->medicalRecord) }}">View</a>
                                @else
                                    <span class="muted">Not ready</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No appointments yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
