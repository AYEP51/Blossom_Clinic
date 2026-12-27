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
                        <tr class="kv-section-row"><th colspan="4">Personal &amp; Identity Details</th></tr>
                        <tr>
                            <th>Full Name</th>
                            <td>{{ $patient->patient_name }}</td>
                            <th>Display Name</th>
                            <td>{{ $patient->user?->display_name ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>IC Number</th>
                            <td>{{ $patient->ic_number }}</td>
                            <th>Phone Number</th>
                            <td>{{ $patient->phone_number }}</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>{{ $patient->email }}</td>
                            <th>Gender</th>
                            <td>{{ $patient->gender }}</td>
                        </tr>
                        <tr>
                            <th>Date of Birth</th>
                            <td>{{ $patient->date_of_birth?->format('d M Y') ?? '—' }}</td>
                            <th>Total Visits / Records</th>
                            <td>{{ $patient->appointments->count() }} visits · {{ $patient->medicalRecords->count() }} reports</td>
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
