@extends('layouts.app')

@section('title', 'Patient Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Detail')
@section('page_title', $patient->patient_name)

@section('content')
    {{-- Patient detail page: admin reviews selected patient profile and appointment history. --}}
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('admin.patients.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <a class="btn btn-primary btn-icon-only" href="{{ route('admin.patients.edit', $patient) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                    <h2 style="margin:0;">Patient Detail</h2>
                </div>
            </div>
            <div class="detail-grid">
                <div class="detail-item"><span>Name</span><strong>{{ $patient->patient_name }}</strong></div>
                <div class="detail-item"><span>IC Number</span><strong>{{ $patient->ic_number }}</strong></div>
                <div class="detail-item"><span>Phone</span><strong>{{ $patient->phone_number }}</strong></div>
                <div class="detail-item"><span>Email</span><strong>{{ $patient->email }}</strong></div>
                <div class="detail-item"><span>Gender</span><strong>{{ $patient->gender }}</strong></div>
                <div class="detail-item"><span>Date of Birth</span><strong>{{ $patient->date_of_birth?->format('Y-m-d') ?? '-' }}</strong></div>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Appointment History</h2>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Doctor</th>
                            <th>Payment</th>
                            <th>Queue</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($patient->appointments as $appointment)
                            <tr>
                                <td>{{ $appointment->appointment_date->format('M d, Y') }}</td>
                                <td>{{ $appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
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
