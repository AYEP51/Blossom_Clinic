@extends('layouts.app')

@section('title', 'Clinic Menu - Blossom Clinic')
@section('eyebrow', 'Patient / Clinic Menu')
@section('page_title', 'Clinic Menu')

@section('content')
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <h2>Clinic Services</h2>
                <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus"></i> Book Appointment</a>
            </div>
            <div class="admin-grid">
                @foreach ($services as $service)
                    <article class="panel">
                        <h3>{{ $service['name'] }}</h3>
                        <p class="muted">{{ $service['room'] }} · {{ $service['duration'] }}</p>
                        <p>{{ $service['description'] }}</p>
                        <span class="status-pill">Fee handled privately by clinic staff</span>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>About Blossom Clinic</h2>
                    <span class="status-pill success">Registered Clinic</span>
                </div>
                <div class="detail-grid">
                    <div class="detail-item"><span>Company</span><strong>{{ $clinicInfo['name'] }}</strong></div>
                    <div class="detail-item"><span>Phone</span><strong>{{ $clinicInfo['phone'] }}</strong></div>
                    <div class="detail-item"><span>Email</span><strong>{{ $clinicInfo['email'] }}</strong></div>
                    <div class="detail-item"><span>Opening Hours</span><strong>{{ $clinicInfo['hours'] }}</strong></div>
                    <div class="detail-item full-detail"><span>Address</span><strong>{{ $clinicInfo['address'] }}</strong></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">
                    <h2>Clinic Location</h2>
                    <span class="status-pill"><i data-lucide="map-pin"></i> Map</span>
                </div>
                <iframe class="clinic-map" src="{{ $mapEmbedUrl }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Blossom Clinic map"></iframe>
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
                <div class="panel-title">
                    <h2>Available Doctors</h2>
                </div>
                <form class="search-form" method="GET" action="{{ route('patient.menu') }}">
                    <input name="search" value="{{ $search }}" placeholder="Search doctor, specialization, room, phone, or email">
                    <button class="btn btn-secondary" type="submit"><i data-lucide="search"></i> Search</button>
                    @if ($search)
                        <a class="text-link" href="{{ route('patient.menu') }}">Clear</a>
                    @endif
                </form>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Room</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($doctors as $doctor)
                                <tr>
                                    <td>{{ $doctor->doctor_name }}</td>
                                    <td>{{ $doctor->specialization }}</td>
                                    <td>{{ $doctor->room }}</td>
                                    <td>{{ $doctor->phone_number }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">No doctors found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel announcement">
                <h2>Clinic Announcements</h2>
                @foreach ($announcements as $announcement)
                    <p>{{ $announcement }}</p>
                @endforeach
            </div>
        </section>
    </div>
@endsection
