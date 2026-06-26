@php
    $user = auth()->user();
    $displayName = $user->patient?->patient_name
        ?? $user->doctor?->doctor_name
        ?? $user->adminProfile?->admin_name
        ?? $user->name;
    $initials = collect(explode(' ', $displayName))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('');
    $profileRoute = match ($user->role) {
        'doctor' => route('doctor.profile'),
        'admin' => route('admin.profile'),
        default => route('patient.profile'),
    };
    $notifications = match ($user->role) {
        'doctor' => [
            'Queue patients are ready for consultation.',
            'Complete medical records after each consultation.',
        ],
        'admin' => [
            'Review paid and pending payment records daily.',
            'Confirm before updating or deleting clinic records.',
        ],
        default => [
            'Scan the clinic QR after payment to activate your queue.',
            'Arrive 15 minutes before appointment time.',
        ],
    };

    $patientActive = $activeAppointment ?? null;
    $navs = [
        'patient' => [
            ['label' => 'Dashboard', 'route' => route('patient.dashboard'), 'match' => 'patient.dashboard', 'symbol' => 'H'],
            ['label' => 'My Appointments', 'route' => route('patient.appointments.index'), 'match' => 'patient.appointments.index', 'symbol' => 'A'],
            ['label' => 'Book Appointment', 'route' => route('patient.appointments.create'), 'match' => 'patient.appointments.create|patient.appointments.store', 'symbol' => '+'],
            ['label' => 'My Queue', 'route' => route('patient.queue.index'), 'match' => 'patient.queue.*', 'symbol' => 'Q'],
            ['label' => 'Payments', 'route' => route('patient.payments.index'), 'match' => 'patient.payments.*|patient.payment*', 'symbol' => 'RM'],
            ['label' => 'Medical Records', 'route' => route('patient.records.index'), 'match' => 'patient.records.*', 'symbol' => 'R'],
            ['label' => 'Clinic Menu', 'route' => route('patient.menu'), 'match' => 'patient.menu', 'symbol' => 'M'],
            ['label' => 'Profile', 'route' => route('patient.profile'), 'match' => 'patient.profile', 'symbol' => 'P'],
        ],
        'doctor' => [
            ['label' => 'Dashboard', 'route' => route('doctor.dashboard'), 'match' => 'doctor.dashboard', 'symbol' => 'D'],
            ['label' => 'Appointment List', 'route' => route('doctor.appointments.index'), 'match' => 'doctor.appointments.*', 'symbol' => 'A'],
            ['label' => 'Patient Queue', 'route' => route('doctor.queue.index'), 'match' => 'doctor.queue.*', 'symbol' => 'Q'],
            ['label' => 'History Report', 'route' => route('doctor.records.index'), 'match' => 'doctor.records.*', 'symbol' => 'R'],
        ],
        'admin' => [
            ['label' => 'Dashboard', 'route' => route('admin.dashboard'), 'match' => 'admin.dashboard', 'symbol' => 'D'],
            ['label' => 'Patient Account', 'route' => route('admin.patients.index'), 'match' => 'admin.patients.*', 'symbol' => 'P'],
            ['label' => 'Doctor Account', 'route' => route('admin.doctors.index'), 'match' => 'admin.doctors.*', 'symbol' => 'DR'],
            ['label' => 'Appointment Details', 'route' => route('admin.appointments.index'), 'match' => 'admin.appointments.*', 'symbol' => 'A'],
            ['label' => 'Patient Queue', 'route' => route('admin.queue.index'), 'match' => 'admin.queue.*', 'symbol' => 'Q'],
            ['label' => 'Payment Record', 'route' => route('admin.payments.index'), 'match' => 'admin.payments.*', 'symbol' => '$'],
            ['label' => 'Report', 'route' => route('admin.reports.index'), 'match' => 'admin.reports.*', 'symbol' => 'R'],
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
                    @php
                        $isActive = collect(explode('|', $item['match']))->contains(fn ($pattern) => request()->routeIs($pattern));
                    @endphp
                    <a class="nav-link @if($isActive) active @endif" href="{{ $item['route'] }}">
                        <span class="nav-icon">{{ $item['symbol'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="content-shell">
            <header class="topbar">
                <div>
                    <small>@yield('eyebrow', 'Good morning,')</small>
                    <h1 class="page-title">@yield('page_title', $displayName)</h1>
                </div>
                <div class="topbar-actions">
                    <details class="notification-menu">
                        <summary>
                            <span class="status-pill">{{ count($notifications) }} alerts</span>
                        </summary>
                        <div class="dropdown-panel">
                            <h3>Notifications</h3>
                            @foreach ($notifications as $notification)
                                <p>{{ $notification }}</p>
                            @endforeach
                        </div>
                    </details>

                    <details class="profile-menu">
                        <summary class="user-chip">
                            <span class="avatar">{{ $initials }}</span>
                            <span>{{ $displayName }}</span>
                        </summary>
                        <div class="dropdown-panel">
                            <a class="dropdown-link" href="{{ $profileRoute }}">Edit Profile</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-link danger" type="submit">Log Out</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            <main class="main-content">
                @if (session('status'))
                    <div class="panel" style="margin-bottom:18px;">
                        <strong>{{ session('status') }}</strong>
                    </div>
                @endif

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
