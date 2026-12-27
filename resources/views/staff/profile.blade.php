<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Staff Profile &amp; Settings · Blossom Clinic</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <link rel="stylesheet" href="{{ asset('css/staff-station.css') }}?v={{ filemtime(public_path('css/staff-station.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}?v={{ filemtime(public_path('css/blossom-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/clinic-enhancements.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-loading.css') }}">
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script src="{{ asset('js/blossom-ui.js') }}?v={{ filemtime(public_path('js/blossom-ui.js')) }}" defer></script>
    <script src="{{ asset('js/clinic-inputs.js') }}?v={{ filemtime(public_path('js/clinic-inputs.js')) }}" defer></script>
    <script>document.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());</script>
</head>
<body class="clinic-portal clinic-station staff-profile-page">
    <header class="station-header">
        <div class="brand">
            <img class="blossom-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="Blossom Clinic" width="32" height="32">
            <div><strong>Blossom Clinic</strong><small>Staff · Account &amp; Settings</small></div>
        </div>
        <div class="header-actions">
            <a href="{{ route('staff.dashboard') }}" class="header-back-btn">
                <i data-lucide="arrow-left" aria-hidden="true"></i> Back to IoT Station
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><i data-lucide="log-out" aria-hidden="true"></i> Log out</button>
            </form>
        </div>
    </header>
    <main>
        @if (session('status'))
            <div class="alert-toast success" role="status" style="margin-bottom:14px;">
                <i data-lucide="badge-check" aria-hidden="true"></i>
                <p>{{ session('status') }}</p>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert-toast danger" role="alert" style="margin-bottom:14px;">
                <i data-lucide="triangle-alert" aria-hidden="true"></i>
                <div>
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        @php ob_start(); @endphp
        <form class="form-stack profile-form-compact" method="POST" action="{{ route('staff.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.avatar-picker')
            <div class="profile-editor">
                <div class="avatar-preview">
                    @if (auth()->user()->avatar)
                        <img src="{{ asset(auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}">
                    @else
                        <span>{{ collect(explode(' ', auth()->user()->name))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('') }}</span>
                    @endif
                </div>
                <div class="field">
                    <label for="staff_avatar">Profile Picture</label>
                    <input id="staff_avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp">
                    @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-grid profile-form-grid">
                <div class="field">
                    <label for="staff_name">Full Name (as per IC)</label>
                    <input id="staff_name" name="name" value="{{ old('name', auth()->user()->name) }}" required>
                </div>
                <div class="field">
                    <label for="staff_display_name">Display Name (Website · Letters Only)</label>
                    <input id="staff_display_name" name="display_name" value="{{ old('display_name', auth()->user()->display_name) }}" placeholder="e.g. Mei" pattern="[A-Za-z]+( [A-Za-z]+)*" title="Letters and spaces only, no numbers or symbols">
                    <small class="field-hint">Top bar &amp; greeting (letters only)</small>
                </div>
                <div class="field">
                    <label for="staff_ic">IC Number</label>
                    <input id="staff_ic" name="ic_number" value="{{ old('ic_number', auth()->user()->ic_number) }}" placeholder="e.g. 960514-10-5432" maxlength="14">
                </div>
                <div class="field">
                    <label for="staff_phone">Phone Number</label>
                    <input id="staff_phone" name="phone_number" value="{{ old('phone_number', auth()->user()->phone_number) }}" placeholder="e.g. 012-3456789">
                </div>
                <div class="field">
                    <label for="staff_email">Email Address (Managed by Admin)</label>
                    <input id="staff_email" value="{{ auth()->user()->email }}" disabled>
                </div>
                <div class="field">
                    <label for="staff_gender">Gender</label>
                    <select id="staff_gender" name="gender">
                        <option value="">Select gender</option>
                        <option value="Male" @selected(old('gender', auth()->user()->gender) === 'Male')>Male</option>
                        <option value="Female" @selected(old('gender', auth()->user()->gender) === 'Female')>Female</option>
                        <option value="Other" @selected(old('gender', auth()->user()->gender) === 'Other')>Other</option>
                    </select>
                </div>
                <div class="field">
                    <label for="staff_dob">Date of Birth</label>
                    <input id="staff_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', auth()->user()->date_of_birth?->format('Y-m-d')) }}">
                </div>
                <div class="field full">
                    <label for="staff_address">Address</label>
                    <input id="staff_address" name="address" value="{{ old('address', auth()->user()->address) }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                </div>
            </div>
            <div>
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button>
            </div>
        </form>
        @php $profileFormHtml = ob_get_clean(); @endphp

        @include('partials.profile-settings-shell', ['profileFormHtml' => $profileFormHtml])
    </main>
</body>
</html>
