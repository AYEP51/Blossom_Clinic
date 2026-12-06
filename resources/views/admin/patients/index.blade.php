@extends('layouts.app')

@section('title', 'Patient Account - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Account')
@section('page_title', 'Patient Account')

@section('content')
    {{-- Admin patient page: search, view, update, delete, or create patient records. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>Manage Patient Account</h2>
            <div class="action-bar">
                <span class="status-pill">{{ $patients->count() }} patients</span>
                <a class="btn btn-primary btn-small" href="{{ route('admin.patients.create') }}"><i data-lucide="user-plus"></i> Create Patient</a>
            </div>
        </div>
        <form class="search-form" method="GET" action="{{ route('admin.patients.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search patient ID, name, IC, phone, email, gender, address, or status">
            <select name="sort" aria-label="Sort order"><option value="id">ID: 1 â†’ 10</option><option value="name" @selected(request("sort") === "name")>Name: A â†’ Z</option></select><button class="btn btn-secondary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('admin.patients.index') }}">Clear</a>
            @endif
        </form>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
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
                            <td><strong>#{{ $patient->id }}</strong></td>
                            <td>{{ $patient->patient_name }}<br><span class="muted">{{ $patient->email }}</span></td>
                            <td>{{ $patient->ic_number }}</td>
                            <td>{{ $patient->phone_number }}</td>
                            <td>{{ $patient->appointments_count }}</td>
                            <td>{{ $patient->medical_records_count }}</td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small" href="{{ route('admin.patients.show', $patient) }}"><i data-lucide="eye" aria-hidden="true"></i> View</a>
                                <a class="btn btn-primary btn-small" href="{{ route('admin.patients.edit', $patient) }}"><i data-lucide="save" aria-hidden="true"></i> Update</a>
                                <form class="delete-form" method="POST" action="{{ route('admin.patients.destroy', $patient) }}" onsubmit="return confirm('Are you sure you want to permanently delete this patient account?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
