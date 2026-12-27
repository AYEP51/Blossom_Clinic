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
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Personal, Clinical Profile &amp; Performance</th></tr>
                        <tr>
                            <th>Full Name</th>
                            <td>{{ $doctor->doctor_name }}</td>
                            <th>Display Name</th>
                            <td>{{ $doctor->user?->display_name ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>IC Number</th>
                            <td>{{ $doctor->ic_number ?: '—' }}</td>
                            <th>Phone Number</th>
                            <td>{{ $doctor->phone_number }}</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>{{ $doctor->email }}</td>
                            <th>Gender</th>
                            <td>{{ $doctor->gender ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>Date of Birth</th>
                            <td>{{ $doctor->date_of_birth?->format('d M Y') ?? '—' }}</td>
                            <th>Specialization</th>
                            <td>{{ $doctor->specialization }}</td>
                        </tr>
                        <tr>
                            <th>Room</th>
                            <td>{{ $doctor->room }}</td>
                            <th>Income Handled</th>
                            <td><strong>RM {{ number_format($incomeTotal, 2) }}</strong> ({{ $doctor->appointments->count() }} visits)</td>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <td colspan="3">{{ $doctor->address ?: '—' }}</td>
                        </tr>
                    </tbody>
                </table>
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
