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
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr>
                            <th>Name</th>
                            <td>{{ $patient->patient_name }}</td>
                            <th>IC Number</th>
                            <td>{{ $patient->ic_number }}</td>
                        </tr>
                        <tr>
                            <th>Phone</th>
                            <td>{{ $patient->phone_number }}</td>
                            <th>Email</th>
                            <td>{{ $patient->email }}</td>
                        </tr>
                        <tr>
                            <th>Gender</th>
                            <td>{{ $patient->gender }}</td>
                            <th>Date of Birth</th>
                            <td>{{ $patient->date_of_birth?->format('Y-m-d') ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <td colspan="3">{{ $patient->address ?: '—' }}</td>
                        </tr>
                    </tbody>
                </table>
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
