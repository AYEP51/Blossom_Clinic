@extends('layouts.app')

@section('title', 'Staff Detail - Blossom Clinic')
@section('eyebrow', 'Admin / Staff Detail')
@section('page_title', $staff->name)

@section('content')
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('admin.staff.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <a class="btn btn-primary btn-icon-only" href="{{ route('admin.staff.edit', $staff) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                    <h2 style="margin:0;">Staff Detail</h2>
                </div>
                <span class="status-pill pill-compact success">QR &amp; Screening Station</span>
            </div>
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Staff Personal Details &amp; IoT Station Profile</th></tr>
                        <tr>
                            <th>Staff ID</th>
                            <td>#{{ $staff->id }}</td>
                            <th>Full Name</th>
                            <td>{{ $staff->name }}</td>
                        </tr>
                        <tr>
                            <th>Display Name</th>
                            <td>{{ $staff->display_name ?: '—' }}</td>
                            <th>IC Number</th>
                            <td>{{ $staff->ic_number ?: '—' }}</td>
                        </tr>
                        <tr>
                            <th>Phone Number</th>
                            <td>{{ $staff->phone_number ?: '—' }}</td>
                            <th>Email</th>
                            <td>{{ $staff->email }}</td>
                        </tr>
                        <tr>
                            <th>Gender</th>
                            <td>{{ $staff->gender ?: '—' }}</td>
                            <th>Date of Birth</th>
                            <td>{{ $staff->date_of_birth?->format('d M Y') ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Joined</th>
                            <td>{{ $staff->created_at?->format('d M Y') ?? '—' }}</td>
                            <th>Screenings Saved</th>
                            <td>{{ $screenings->count() }} ({{ $screenings->filter(fn ($s) => $s->hasTemperature())->count() }} temps)</td>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <td colspan="3">{{ $staff->address ?: '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Recent Screenings Recorded</h2>
                <span class="status-pill pill-compact">{{ $screenings->count() }} records</span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr><th>Queue</th><th>Patient</th><th>Visit Type</th><th>Temp</th><th>Recorded At</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($screenings->take(15) as $scr)
                            <tr>
                                <td><strong>{{ $scr->appointment?->queue?->queue_number ?? '—' }}</strong></td>
                                <td>{{ $scr->appointment?->patient?->patient_name ?? '—' }}</td>
                                <td>{{ $scr->appointment?->serviceTypeLabel() ?? '—' }}</td>
                                <td>{{ $scr->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : '—' }}</td>
                                <td>{{ $scr->updated_at?->format('d M Y h:i A') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No screenings recorded by this staff member yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
