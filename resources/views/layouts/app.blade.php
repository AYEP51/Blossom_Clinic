@php
    $user = auth()->user();
    $displayName = $user->preferredDisplayName();
    $initials = collect(explode(' ', $displayName))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('');
    $profileImage = $user->patient?->avatar
        ?? $user->doctor?->avatar
        ?? $user->adminProfile?->avatar
        ?? $user->avatar;
    $isProfileRoute = request()->routeIs('patient.profile') || request()->routeIs('doctor.profile') || request()->routeIs('admin.profile');
    $profileRoute = match ($user->role) {
        'doctor' => route('doctor.profile'),
        'admin' => route('admin.profile'),
        'staff' => route('staff.profile'),
        default => route('patient.profile'),
    };
    $patientActive = $activeAppointment ?? null;
    $navs = [
        'patient' => [
            ['label' => 'Dashboard', 'route' => route('patient.dashboard'), 'match' => 'patient.dashboard', 'icon' => 'layout-dashboard'],
            ['label' => 'My Appointments', 'route' => route('patient.appointments.index'), 'match' => 'patient.appointments.index', 'icon' => 'calendar-check'],
            ['label' => 'Book Appointment', 'route' => route('patient.appointments.create'), 'match' => 'patient.appointments.create|patient.appointments.store', 'icon' => 'calendar-plus'],
            ['label' => 'Outpatient', 'route' => route('patient.outpatient'), 'match' => 'patient.outpatient', 'icon' => 'stethoscope'],
            ['label' => 'Medical Checkup', 'route' => route('patient.medical-checkup'), 'match' => 'patient.medical-checkup', 'icon' => 'clipboard-plus'],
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
            ['label' => 'Staff & IoT', 'route' => route('admin.staff.index'), 'match' => 'admin.staff.*', 'icon' => 'scan-face'],
            ['label' => 'Patient Account', 'route' => route('admin.patients.index'), 'match' => 'admin.patients.*', 'icon' => 'users'],
            ['label' => 'Doctor Account', 'route' => route('admin.doctors.index'), 'match' => 'admin.doctors.*', 'icon' => 'user-round-check'],
            ['label' => 'Appointment Details', 'route' => route('admin.appointments.index'), 'match' => 'admin.appointments.*', 'icon' => 'calendar-days'],
            ['label' => 'Patient Queue', 'route' => route('admin.queue.index'), 'match' => 'admin.queue.*', 'icon' => 'list-ordered'],
            ['label' => 'Payment Record', 'route' => route('admin.payments.index'), 'match' => 'admin.payments.*', 'icon' => 'wallet-cards'],
            ['label' => 'Expense Ledger', 'route' => route('admin.expenses.index'), 'match' => 'admin.expenses.*', 'icon' => 'receipt-text'],
            ['label' => 'Report', 'route' => route('admin.reports.index'), 'match' => 'admin.reports.*', 'icon' => 'chart-no-axes-combined'],
        ],
    ];
    $dashboardRoute = $navs[$user->role][0]['route'];
    $isDashboardPage = request()->routeIs($user->role . '.dashboard');
@endphp

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'Blossom Clinic')</title>
    <script>document.documentElement.dataset.theme = 'light';</script>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-experience.css') }}">
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script src="{{ asset('js/blossom-ui.js') }}?v={{ filemtime(public_path('js/blossom-ui.js')) }}" defer></script>
    <script src="{{ asset('js/clinic-inputs.js') }}?v={{ filemtime(public_path('js/clinic-inputs.js')) }}" defer></script>
    <script src="{{ asset('js/live-search.js') }}?v={{ filemtime(public_path('js/live-search.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/clinic-enhancements.css') }}"><script src="{{ asset('js/clinic-enhancements.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/blossom-refresh.css') }}">
    <script src="{{ asset('js/clinic-vitals.js') }}?v={{ filemtime(public_path('js/clinic-vitals.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}?v={{ filemtime(public_path('css/blossom-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-loading.css') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
</head>
<body class="clinic-portal">
    <div class="app-shell @if($isProfileRoute) settings-only @endif" data-app-shell data-dashboard-url="{{ $dashboardRoute }}" data-is-dashboard="{{ $isDashboardPage ? '1' : '0' }}">
        @unless ($isProfileRoute)
            <div class="mobile-nav-backdrop" data-mobile-nav-backdrop hidden></div>
            <aside class="sidebar">
                <div class="sidebar-heading">
                    <a class="sidebar-logo" href="{{ $navs[$user->role][0]['route'] }}">
                        <img class="blossom-emblem sidebar-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="Blossom Clinic" width="38" height="38">
                        <span class="sidebar-brand-copy">
                            <strong class="sidebar-brand-name">Blossom <span>Clinic</span></strong>
                            <span class="sidebar-tagline">Bloom with love, <strong>Heal with heart</strong></span>
                        </span>
                    </a>
                    <button class="utility-button sidebar-toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-label="Collapse navigation" title="Collapse navigation"><i data-lucide="panel-left-close"></i><span>Collapse</span></button>
                    <button class="utility-button mobile-nav-close" type="button" data-mobile-nav-close aria-label="Close navigation"><i data-lucide="x"></i></button>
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
                <div class="sidebar-footer-card" aria-hidden="true">
                    <strong>Your Health, Our Priority</strong>
                    <span>Bloom with love, heal with heart ✿</span>
                </div>
                <div class="sidebar-blossom-motif" aria-hidden="true">
                    <span class="motif-flower">✿</span><span class="motif-heart">♡</span><span class="motif-sparkle">✧</span>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="sidebar-logout-form">
                    @csrf
                    <button class="nav-link sidebar-logout-btn" type="submit" data-nav-label="Log Out" title="Log Out" aria-label="Log Out">
                        <span class="nav-icon"><i data-lucide="log-out"></i></span>
                        <span>Log Out</span>
                    </button>
                </form>
            </aside>
        @endunless

        <div class="content-shell">
            <header class="topbar">
                <div class="topbar-lead">
                    @unless ($isProfileRoute)
                        <button class="utility-button mobile-menu-trigger" type="button" data-mobile-nav-toggle aria-expanded="false" aria-label="Open navigation menu"><i data-lucide="menu"></i></button>
                    @endunless
                    @if (! $isDashboardPage && ! $isProfileRoute)
                        <a id="dashboard-back-btn" class="btn btn-secondary btn-small dashboard-back-pill" href="{{ $dashboardRoute }}" hidden title="Back to Dashboard" aria-label="Back to Dashboard">
                            <i data-lucide="arrow-left" aria-hidden="true"></i><span>Back</span>
                        </a>
                    @endif
                    <div>
                        <small>@yield('eyebrow', 'Good morning,')</small>
                        <h1 class="page-title">@yield('page_title', $displayName)</h1>
                    </div>
                </div>
                <div class="topbar-actions">
                    <button class="utility-button theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch theme"><i data-lucide="moon"></i><span>Dark mode</span></button>
                    <details class="profile-menu">
                        <summary class="user-chip">
                            <span class="avatar">
                                @if ($profileImage)
                                    <img src="{{ asset($profileImage) }}" alt="{{ $displayName }}">
                                @else
                                    {{ $initials }}
                                @endif
                            </span>
                            <span style="text-align:left;line-height:1.2;">
                                <span style="display:block;">{{ $displayName }}</span>
                                <small style="display:block;font-size:.66rem;text-transform:capitalize;color:#8c6378;">{{ $user->role }}</small>
                            </span>
                        </summary>
                        <div class="dropdown-panel">
                            <a class="dropdown-link" href="{{ route($user->role . '.profile', ['section' => 'profile']) }}"><i data-lucide="user-round"></i> My Profile</a>
                            <a class="dropdown-link" href="{{ route($user->role . '.profile', ['section' => 'security']) }}"><i data-lucide="shield-check"></i> Security</a>
                            <a class="dropdown-link" href="{{ route($user->role . '.profile', ['section' => 'privacy']) }}"><i data-lucide="file-lock-2"></i> Privacy &amp; Policy</a>
                            <a class="dropdown-link" href="{{ route($user->role . '.profile', ['section' => 'help']) }}"><i data-lucide="life-buoy"></i> Help &amp; Support</a>
                            @if ($user->role === 'admin')
                                <a class="dropdown-link" href="{{ route('account.settings') }}"><i data-lucide="mail-check"></i> Clinic Email &amp; ID Desk</a>
                            @endif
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
