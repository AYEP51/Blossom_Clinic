@extends('layouts.app')

@section('title', 'Patient Account - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Account')
@section('page_title', 'Patient Account')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div>
                <h2>Manage Patient Account</h2>
                <p class="muted" style="margin:2px 0 0;font-size:.76rem;">Full patient register with visit history, medical reports, and paid lifetime value. Password editing is restricted to patients.</p>
            </div>
            <div class="action-bar">
                <span class="status-pill">{{ $patients->count() }} patients</span>
                <a class="btn btn-primary btn-small" href="{{ route('admin.patients.create') }}"><i data-lucide="user-plus"></i> Create Patient</a>
            </div>
        </div>
        <form class="search-form search-unified search-inline-bar" method="GET" action="{{ route('admin.patients.index') }}">
            <div class="search-primary-row">
                <div class="search-input-wrap">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input name="search" value="{{ $search }}" placeholder="Search #ID, name, IC, phone, email, or status...">
                </div>
                <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                @if ($search)
                    <a class="text-link" href="{{ route('admin.patients.index') }}">Clear</a>
                @endif
            </div>
            <div class="search-filters-row">
                <select name="sort" aria-label="Sort order">
                    <option value="id">ID / Newest</option>
                    <option value="name" @selected(request('sort') === 'name')>Name: A &rarr; Z</option>
                </select>
            </div>
        </form>
        <div class="table-wrap">
            <table class="data-table compact-table table-slim-aligned">
                <thead>
                    <tr>
                        <th>#ID</th>
                        <th>Patient &amp; Email</th>
                        <th>IC / Gender</th>
                        <th>Contact</th>
                        <th>Visits / Reports</th>
                        <th>Last Visit</th>
                        <th>Total Paid</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <td><strong>#{{ $patient->id }}</strong></td>
                            <td><strong>{{ $patient->patient_name }}</strong><br><span class="muted">{{ $patient->email }}</span></td>
                            <td>{{ $patient->ic_number }}<br><span class="muted">{{ $patient->gender ?? '—' }}@if($patient->date_of_birth) · {{ $patient->date_of_birth->age }}y @endif</span></td>
                            <td>{{ $patient->phone_number }}</td>
                            <td>{{ $patient->appointments_count }} visits / {{ $patient->medical_records_count }} reports</td>
                            <td>{{ $patient->latest_visit_date ? \Carbon\Carbon::parse($patient->latest_visit_date)->format('d M Y') : '—' }}</td>
                            <td><strong>RM {{ number_format((float) ($patient->total_paid ?? 0), 2) }}</strong></td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.patients.show', $patient) }}" title="View" aria-label="View"><i data-lucide="eye" aria-hidden="true"></i></a>
                                <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.patients.edit', $patient) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                                <form class="delete-form" method="POST" action="{{ route('admin.patients.destroy', $patient) }}" onsubmit="return confirm('Are you sure you want to permanently delete this patient account?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small btn-icon-only" type="submit" title="Delete" aria-label="Delete"><i data-lucide="trash-2" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr data-empty-row><td colspan="8">No patients matched your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
