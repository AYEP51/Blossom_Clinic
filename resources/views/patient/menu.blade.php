@extends('layouts.app')

@section('title', 'Clinic Menu - Blossom Clinic')
@section('eyebrow', 'Patient / Clinic Menu')
@section('page_title', 'Clinic Menu')

@section('content')
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <h2>Clinic Services</h2>
                <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}">Book Appointment</a>
            </div>
            <div class="admin-grid">
                @foreach ($services as $service)
                    <article class="panel">
                        <h3>{{ $service['name'] }}</h3>
                        <p class="muted">{{ $service['room'] }} · {{ $service['duration'] }}</p>
                        <p><strong>Fee:</strong> RM {{ number_format($service['fee'], 2) }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="dashboard-grid">
            <div class="panel">
            <div class="panel-title">
                <h2>Available Doctors</h2>
            </div>
                <form class="search-form" method="GET" action="{{ route('patient.menu') }}">
                    <input name="search" value="{{ $search }}" placeholder="Search doctor, specialization, or room">
                    <button class="btn btn-secondary" type="submit">Search</button>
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
                            @foreach ($doctors as $doctor)
                                <tr>
                                    <td>{{ $doctor->doctor_name }}</td>
                                    <td>{{ $doctor->specialization }}</td>
                                    <td>{{ $doctor->room }}</td>
                                    <td>{{ $doctor->phone_number }}</td>
                                </tr>
                            @endforeach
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
