@extends('layouts.app')

@section('title', 'Patient Account - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Account')
@section('page_title', 'Patient Account')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Manage Patient Account</h2>
            <span class="status-pill">{{ $patients->count() }} patients</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>IC Number</th>
                        <th>Contact</th>
                        <th>Appointments</th>
                        <th>Reports</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($patients as $patient)
                        <tr>
                            <td>{{ $patient->patient_name }}<br><span class="muted">{{ $patient->email }}</span></td>
                            <td>{{ $patient->ic_number }}</td>
                            <td>{{ $patient->phone_number }}</td>
                            <td>{{ $patient->appointments_count }}</td>
                            <td>{{ $patient->medical_records_count }}</td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small" href="{{ route('admin.patients.show', $patient) }}">View</a>
                                <a class="btn btn-primary btn-small" href="{{ route('admin.patients.edit', $patient) }}">Update</a>
                                <form class="delete-form" method="POST" action="{{ route('admin.patients.destroy', $patient) }}">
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
