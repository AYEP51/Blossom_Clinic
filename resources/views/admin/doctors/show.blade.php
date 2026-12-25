@extends('layouts.app')

@section('title', 'Doctor Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Doctor Detail')
@section('page_title', $doctor->doctor_name)

@section('content')
    {{-- Doctor detail page: admin reviews selected doctor profile, workload, and income. --}}
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <a class="btn btn-primary btn-icon-only" href="{{ route('admin.doctors.edit', $doctor) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                    <h2 style="margin:0;">Doctor Detail</h2>
                </div>
            </div>
            <div class="detail-grid">
                <div class="detail-item"><span>Name</span><strong>{{ $doctor->doctor_name }}</strong></div>
                <div class="detail-item"><span>Specialization</span><strong>{{ $doctor->specialization }}</strong></div>
                <div class="detail-item"><span>Room</span><strong>{{ $doctor->room }}</strong></div>
                <div class="detail-item"><span>Phone</span><strong>{{ $doctor->phone_number }}</strong></div>
                <div class="detail-item"><span>Email</span><strong>{{ $doctor->email }}</strong></div>
                <div class="detail-item"><span>Income Handled</span><strong>RM {{ number_format($incomeTotal, 2) }}</strong></div>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Handled Appointments</h2>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Payment</th>
                            <th>Queue</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($doctor->appointments as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                                <td>{{ $appointment->patient->patient_name }}</td>
                                <td>{{ $appointment->payment?->payment_status ?? 'pending' }}</td>
                                <td>{{ $appointment->queue?->queue_number ?? 'Pending' }}</td>
                                <td>{{ str_replace('_', ' ', $appointment->appointment_status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
