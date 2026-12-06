@extends('layouts.app')

@section('title', 'Doctor Account - Blossom Clinic')
@section('eyebrow', 'Admin / Doctor Account')
@section('page_title', 'Doctor Account')

@section('content')
    {{-- Admin doctor page: search, view, update, delete, or create doctor records. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>Manage Doctor Account</h2>
            <div class="action-bar">
                <span class="status-pill">{{ $doctors->count() }} doctors</span>
                <a class="btn btn-primary btn-small" href="{{ route('admin.doctors.create') }}"><i data-lucide="user-plus"></i> Create Doctor</a>
            </div>
        </div>
        <form class="search-form" method="GET" action="{{ route('admin.doctors.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search doctor ID, name, specialization, room, phone, or email">
            <select name="sort" aria-label="Sort order"><option value="id">ID: 1 â†’ 10</option><option value="name" @selected(request("sort") === "name")>Name: A â†’ Z</option></select><button class="btn btn-secondary" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('admin.doctors.index') }}">Clear</a>
            @endif
        </form>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Room</th>
                        <th>Patients Handled</th>
                        <th>Reports</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($doctors as $doctor)
                        <tr>
                            <td><strong>#{{ $doctor->id }}</strong></td>
                            <td>{{ $doctor->doctor_name }}<br><span class="muted">{{ $doctor->email }}</span></td>
                            <td>{{ $doctor->specialization }}</td>
                            <td>{{ $doctor->room }}</td>
                            <td>{{ $doctor->appointments_count }}</td>
                            <td>{{ $doctor->medical_records_count }}</td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="eye" aria-hidden="true"></i> View</a>
                                <a class="btn btn-primary btn-small" href="{{ route('admin.doctors.edit', $doctor) }}"><i data-lucide="save" aria-hidden="true"></i> Update</a>
                                <form class="delete-form" method="POST" action="{{ route('admin.doctors.destroy', $doctor) }}" onsubmit="return confirm('Are you sure you want to permanently delete this doctor account?')">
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
