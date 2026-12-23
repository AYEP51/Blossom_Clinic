@extends('layouts.app')

@section('title', 'Doctor Account - Blossom Clinic')
@section('eyebrow', 'Admin / Doctor Account')
@section('page_title', 'Doctor Account')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <div>
                <h2>Manage Doctor Account</h2>
                <p class="muted" style="margin:2px 0 0;font-size:.76rem;">Full clinical team overview with A/B visit split and paid revenue. Password editing is restricted to doctors.</p>
            </div>
            <div class="action-bar">
                <span class="status-pill">{{ $doctors->count() }} doctors</span>
                <a class="btn btn-primary btn-small" href="{{ route('admin.doctors.create') }}"><i data-lucide="user-plus"></i> Create Doctor</a>
            </div>
        </div>
        <form class="search-form search-bar-wide" method="GET" action="{{ route('admin.doctors.index') }}">
            <div class="search-input-wrap">
                <i data-lucide="search" aria-hidden="true"></i>
                <input name="search" value="{{ $search }}" placeholder="Search doctor ID (#1), name, specialization, room, phone, or email">
            </div>
            <select name="sort" aria-label="Sort order">
                <option value="id">ID / Newest</option>
                <option value="name" @selected(request('sort') === 'name')>Name: A &rarr; Z</option>
            </select>
            <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('admin.doctors.index') }}">Clear</a>
            @endif
        </form>
        <div class="table-wrap">
            <table class="data-table compact-table table-slim-aligned">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Doctor &amp; Contact</th>
                        <th>Specialization</th>
                        <th>Room</th>
                        <th>Visits (A / B)</th>
                        <th>Reports</th>
                        <th>Total Revenue</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($doctors as $doctor)
                        <tr>
                            <td><strong>#{{ $doctor->id }}</strong></td>
                            <td><strong>{{ $doctor->doctor_name }}</strong><br><span class="muted">{{ $doctor->email }} · {{ $doctor->phone_number }}</span></td>
                            <td>{{ $doctor->specialization }}</td>
                            <td><span class="status-pill pill-compact">{{ $doctor->room }}</span></td>
                            <td>{{ $doctor->appointments_count }} <span class="muted">(A:{{ $doctor->outpatient_count ?? 0 }} · B:{{ $doctor->checkup_count ?? 0 }})</span></td>
                            <td>{{ $doctor->medical_records_count }}</td>
                            <td><strong>RM {{ number_format((float) ($doctor->total_paid ?? 0), 2) }}</strong></td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="eye" aria-hidden="true"></i> View</a>
                                <a class="btn btn-primary btn-small" href="{{ route('admin.doctors.edit', $doctor) }}"><i data-lucide="pencil" aria-hidden="true"></i> Update</a>
                                <form class="delete-form" method="POST" action="{{ route('admin.doctors.destroy', $doctor) }}" onsubmit="return confirm('Are you sure you want to permanently delete this doctor account?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr data-empty-row><td colspan="8">No doctors matched your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
