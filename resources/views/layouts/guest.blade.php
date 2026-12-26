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
    <script src="{{ asset('js/blossom-ui.js') }}" defer></script>
    <script src="{{ asset('js/clinic-inputs.js') }}?v={{ filemtime(public_path('js/clinic-inputs.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/clinic-enhancements.css') }}"><script src="{{ asset('js/clinic-enhancements.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/blossom-refresh.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}?v={{ filemtime(public_path('css/blossom-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-loading.css') }}">
    @stack('auth_head')
</head>
<body class="auth-page clinic-portal">
    @yield('auth_background')
    <button class="utility-button floating-theme-toggle theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch theme"><i data-lucide="moon"></i><span>Dark mode</span></button>
    <div class="auth-love-motif" aria-hidden="true"><span>🌸</span><span>♡</span><span>✿</span></div>
    @yield('content')
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>
</html>
