<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Edit Screening · Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/staff-station.css') }}?v={{ filemtime(public_path('css/staff-station.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}?v={{ filemtime(public_path('css/blossom-portal.css')) }}">
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
</head>
<body class="clinic-station clinic-portal">
    <header class="station-header">
        <div class="brand"><span class="flower">✿</span><div><strong>Blossom Clinic</strong><small>Staff · Edit Screening</small></div></div>
        <div class="header-actions">
            <a class="btn btn-secondary btn-compact" href="{{ route('staff.appointments.show', $appointment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
        </div>
    </header>
    <main class="main-content" style="max-width:1040px;">
        @if ($errors->any())
            <div class="alert-toast danger" style="margin-bottom:10px;">
                @foreach ($errors->all() as $error)
                    <p style="margin:0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <section class="panel panel-slim">
            <div class="panel-title">
                <div class="panel-title-lead">
                    <a class="btn btn-secondary btn-compact" href="{{ route('staff.appointments.show', $appointment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    <h2 style="margin:0;">Edit Screening · {{ $appointment->patient->patient_name }}</h2>
                    <span class="status-pill pill-compact {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
                </div>
                <span class="status-pill pill-compact">{{ $appointment->queue?->queue_number ?? 'No queue' }}</span>
            </div>

            @include('partials.screening-edit-form', [
                'appointment' => $appointment,
                'actionUrl' => route('staff.appointments.screening.update', $appointment),
            ])
        </section>
    </main>
    <script>window.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());</script>
</body>
</html>
