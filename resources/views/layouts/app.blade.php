@php
    $user = auth()->user();
    $displayName = $user->patient?->patient_name
        ?? $user->doctor?->doctor_name
        ?? $user->adminProfile?->admin_name
        ?? $user->name;
    $initials = collect(explode(' ', $displayName))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('');

    $patientActive = $activeAppointment ?? null;
    $patientQueueRoute = $patientActive
        ? route('patient.queue.status', $patientActive)
        : route('patient.dashboard');

    $navs = [
        'patient' => [
            ['label' => 'Dashboard', 'route' => route('patient.dashboard'), 'match' => 'patient.dashboard', 'symbol' => 'H'],
            ['label' => 'My Appointments', 'route' => route('patient.history'), 'match' => 'patient.history', 'symbol' => 'A'],
            ['label' => 'Book Appointment', 'route' => route('patient.appointments.create'), 'match' => 'patient.appointments.*', 'symbol' => '+'],
            ['label' => 'My Queue', 'route' => $patientQueueRoute, 'match' => 'patient.queue.*', 'symbol' => 'Q'],
            ['label' => 'Payments', 'route' => route('patient.history'), 'match' => 'patient.payment*', 'symbol' => 'RM'],
            ['label' => 'Medical Records', 'route' => route('patient.records.latest'), 'match' => 'patient.records.*', 'symbol' => 'R'],
            ['label' => 'Clinic Menu', 'route' => route('patient.dashboard'), 'match' => 'patient.menu', 'symbol' => 'M'],
            ['label' => 'Profile', 'route' => route('patient.profile'), 'match' => 'patient.profile', 'symbol' => 'P'],
        ],
        'doctor' => [
            ['label' => 'Dashboard', 'route' => route('doctor.dashboard'), 'match' => 'doctor.dashboard', 'symbol' => 'D'],
            ['label' => 'Appointment List', 'route' => route('doctor.dashboard'), 'match' => 'doctor.appointments.*', 'symbol' => 'A'],
            ['label' => 'Patient Queue', 'route' => route('doctor.dashboard'), 'match' => 'doctor.queue.*', 'symbol' => 'Q'],
            ['label' => 'History Report', 'route' => route('doctor.dashboard'), 'match' => 'doctor.records.*', 'symbol' => 'R'],
        ],
        'admin' => [
            ['label' => 'Dashboard', 'route' => route('admin.dashboard'), 'match' => 'admin.dashboard', 'symbol' => 'D'],
            ['label' => 'Patient Account', 'route' => route('admin.dashboard'), 'match' => 'admin.patients.*', 'symbol' => 'P'],
            ['label' => 'Doctor Account', 'route' => route('admin.dashboard'), 'match' => 'admin.doctors.*', 'symbol' => 'DR'],
            ['label' => 'Appointment Details', 'route' => route('admin.dashboard'), 'match' => 'admin.appointments.*', 'symbol' => 'A'],
            ['label' => 'Patient Queue', 'route' => route('admin.dashboard'), 'match' => 'admin.queue.*', 'symbol' => 'Q'],
            ['label' => 'Payment Record', 'route' => route('admin.dashboard'), 'match' => 'admin.payments.*', 'symbol' => '$'],
            ['label' => 'Report', 'route' => route('admin.dashboard'), 'match' => 'admin.reports.*', 'symbol' => 'R'],
        ],
    ];
@endphp

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Blossom Clinic')</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="sidebar-logo" href="{{ $navs[$user->role][0]['route'] }}">
                <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
            </a>

            <nav class="nav-list" aria-label="Primary">
                @foreach ($navs[$user->role] as $item)
                    <a class="nav-link @if(request()->routeIs($item['match'])) active @endif" href="{{ $item['route'] }}">
                        <span class="nav-icon">{{ $item['symbol'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <form class="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout-button" type="submit">
                    <span class="nav-icon">X</span>
                    <span>Log Out</span>
                </button>
            </form>
        </aside>

        <div class="content-shell">
            <header class="topbar">
                <div>
                    <small>@yield('eyebrow', 'Good morning,')</small>
                    <h1 class="page-title">@yield('page_title', $displayName)</h1>
                </div>
                <div class="user-chip">
                    <span class="status-pill">2 alerts</span>
                    <span class="avatar">{{ $initials }}</span>
                    <span>{{ $displayName }}</span>
                </div>
            </header>

            <main class="main-content">
                @if ($errors->any())
                    <div class="panel" style="border-color:#f5b5b5; margin-bottom:18px;">
                        @foreach ($errors->all() as $error)
                            <p class="field-error">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
