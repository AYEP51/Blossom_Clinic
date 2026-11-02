@php
    $user = auth()->user();
    $displayName = $user->patient?->patient_name
        ?? $user->doctor?->doctor_name
        ?? $user->adminProfile?->admin_name
        ?? $user->name;
    $initials = collect(explode(' ', $displayName))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('');
    $profileImage = $user->patient?->avatar
        ?? $user->doctor?->avatar
        ?? $user->adminProfile?->avatar
        ?? null;
    $isProfileRoute = request()->routeIs('patient.profile') || request()->routeIs('doctor.profile') || request()->routeIs('admin.profile');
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
            'Show your saved booking QR at the clinic camera to check in.',
            'Arrive 15 minutes before appointment time.',
        ],
    };

    $patientActive = $activeAppointment ?? null;
    $navs = [
        'patient' => [
            ['label' => 'Dashboard', 'route' => route('patient.dashboard'), 'match' => 'patient.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'My Appointments', 'route' => route('patient.appointments.index'), 'match' => 'patient.appointments.index', 'icon' => 'calendar-check'],
            ['label' => 'Book Appointment', 'route' => route('patient.appointments.create'), 'match' => 'patient.appointments.create|patient.appointments.store', 'icon' => 'calendar-plus'],
            ['label' => 'My Queue', 'route' => route('patient.queue.index'), 'match' => 'patient.queue.*', 'icon' => 'list-ordered'],
            ['label' => 'Payments', 'route' => route('patient.payments.index'), 'match' => 'patient.payments.*|patient.payment*', 'icon' => 'credit-card'],
            ['label' => 'Medical Records', 'route' => route('patient.records.index'), 'match' => 'patient.records.*', 'icon' => 'file-heart'],
          //  ['label' => 'Clinic Menu', 'route' => route('patient.menu'), 'match' => 'patient.menu', 'icon' => 'stethoscope'],
        ],
        'doctor' => [
            ['label' => 'Dashboard', 'route' => route('doctor.dashboard'), 'match' => 'doctor.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'Appointment List', 'route' => route('doctor.appointments.index'), 'match' => 'doctor.appointments.*', 'icon' => 'clipboard-list'],
            ['label' => 'Patient Queue', 'route' => route('doctor.queue.index'), 'match' => 'doctor.queue.*', 'icon' => 'list-ordered'],
            ['label' => 'History Report', 'route' => route('doctor.records.index'), 'match' => 'doctor.records.*', 'icon' => 'file-clock'],
        ],
        'admin' => [
            ['label' => 'Dashboard', 'route' => route('admin.dashboard'), 'match' => 'admin.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'Patient Account', 'route' => route('admin.patients.index'), 'match' => 'admin.patients.*', 'icon' => 'users'],
            ['label' => 'Doctor Account', 'route' => route('admin.doctors.index'), 'match' => 'admin.doctors.*', 'icon' => 'user-round-check'],
            ['label' => 'Appointment Details', 'route' => route('admin.appointments.index'), 'match' => 'admin.appointments.*', 'icon' => 'calendar-days'],
            ['label' => 'Patient Queue', 'route' => route('admin.queue.index'), 'match' => 'admin.queue.*', 'icon' => 'list-ordered'],
            ['label' => 'Payment Record', 'route' => route('admin.payments.index'), 'match' => 'admin.payments.*', 'icon' => 'wallet-cards'],
            ['label' => 'Expense Ledger', 'route' => route('admin.expenses.index'), 'match' => 'admin.expenses.*', 'icon' => 'receipt-text'],
            ['label' => 'Report', 'route' => route('admin.reports.index'), 'match' => 'admin.reports.*', 'icon' => 'chart-no-axes-combined'],
        ],
    ];
@endphp

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Blossom Clinic')</title>
    <script>try { if (localStorage.getItem('blossom-theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (_) {}</script>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-experience.css') }}">
    @vite('resources/js/blossom-experience.js')
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js" defer></script>
    <script src="{{ asset('js/blossom-ui.js') }}" defer></script>
</head>
<body>
    <div class="app-shell @if($isProfileRoute) settings-only @endif" data-app-shell>
        @unless ($isProfileRoute)
            <aside class="sidebar">
                <div class="sidebar-heading">
                    <a class="sidebar-logo" href="{{ $navs[$user->role][0]['route'] }}">
                        <img src="{{ asset('images/blossom-logo.svg') }}" alt="Blossom Clinic">
                        <span class="sidebar-tagline">Bloom with love,<br><strong>Heal with heart</strong></span>
                    </a>
                    <button class="utility-button sidebar-toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-label="Collapse navigation" title="Collapse navigation"><i data-lucide="panel-left-close"></i><span>Collapse</span></button>
                </div>

                <nav class="nav-list" aria-label="Primary">
                    @foreach ($navs[$user->role] as $item)
                        @php
                            $isActive = collect(explode('|', $item['match']))->contains(fn ($pattern) => request()->routeIs($pattern));
                        @endphp
                        <a class="nav-link @if($isActive) active @endif" href="{{ $item['route'] }}" data-nav-label="{{ $item['label'] }}">
                            <span class="nav-icon"><i data-lucide="{{ $item['icon'] }}"></i></span>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
                <div class="sidebar-blossom-motif" aria-hidden="true">
                    <span class="motif-flower">✿</span><span class="motif-heart">♡</span><span class="motif-sparkle">✧</span>
                </div>
            </aside>
        @endunless

        <div class="content-shell">
            <header class="topbar">
                <div>
                    <small>@yield('eyebrow', 'Good morning,')</small>
                    <h1 class="page-title">@yield('page_title', $displayName)</h1>
                </div>
                <div class="topbar-actions">
                    <button class="utility-button theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch theme"><i data-lucide="moon"></i><span>Dark mode</span></button>
                    <details class="notification-menu">
                        <summary>
                            <span class="status-pill"><i data-lucide="bell"></i> {{ count($notifications) }} alerts</span>
                        </summary>
                        <div class="dropdown-panel">
                            <h3>Notifications</h3>
                            @foreach ($notifications as $notification)
                                <p><i data-lucide="info"></i> {{ $notification }}</p>
                            @endforeach
                        </div>
                    </details>

                    <details class="profile-menu">
                        <summary class="user-chip">
                            <span class="avatar">
                                @if ($profileImage)
                                    <img src="{{ asset($profileImage) }}" alt="{{ $displayName }}">
                                @else
                                    {{ $initials }}
                                @endif
                            </span>
                            <span>{{ $displayName }}</span>
                        </summary>
                        <div class="dropdown-panel">
                            <a class="dropdown-link" href="{{ $profileRoute }}"><i data-lucide="settings"></i> Profile Settings</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-link danger" type="submit"><i data-lucide="log-out"></i> Log Out</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            <main class="main-content">
                @if (session('status'))
                    <div class="alert-toast success" style="margin-bottom:18px;">
                        <i data-lucide="check-circle-2"></i>
                        <strong>{{ session('status') }}</strong>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert-toast danger" style="margin-bottom:18px;">
                        <i data-lucide="triangle-alert"></i>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </main>
            <footer class="app-brand-footer"><span>Bloom with love, Heal with heart</span><span aria-hidden="true">✿ <i>♡</i></span></footer>
        </div>
    </div>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>
