@extends('layouts.app')

@section('title', 'Queue Activation - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Your Digital Queue Access')

@section('content')
    <div class="grid">
        <section class="panel">
            <h2>Queue Activation &amp; Check-In</h2>
            <div class="stepper" style="--steps:4">
                <div class="step done">1. Booking Complete</div>
                <div class="step done">2. Payment Successful</div>
                <div class="step active">3. At-Counter Check-In</div>
                <div class="step">4. Wait in Queue</div>
            </div>

            <div class="two-column">
                <div class="qr-panel">
                    <h2>Attendance Confirmation QR</h2>
                    <p class="muted">This unique QR belongs to this paid appointment only. Scan it physically at Blossom Clinic reception to confirm attendance and receive your queue number.</p>
                    <div class="qr-art">
                        {!! \App\Support\QrCodeSvg::render($appointment->queue->qr_code) !!}
                    </div>
                    <div class="qr-box">{{ $appointment->queue->qr_code }}</div>
                    <p>Your final queue number will be generated after physical scan.</p>
                    <form method="POST" action="{{ route('patient.queue.scan', $appointment) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Open Physical QR Scanner</button>
                    </form>
                </div>

                <aside class="grid">
                    <div class="panel">
                        <h3>My Appointment Info</h3>
                        <h2>{{ $appointment->doctor->doctor_name }}</h2>
                        <p class="muted">{{ $appointment->doctor->specialization }}</p>
                        <p>{{ $appointment->appointment_date->format('M d, Y') }}, {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                    </div>
                    <div class="panel">
                        <span class="muted">Recently Serving</span>
                        <span class="queue-number">{{ $nowServing }}</span>
                    </div>
                </aside>
            </div>
        </section>
    </div>
@endsection
