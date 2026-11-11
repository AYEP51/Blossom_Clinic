<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Blossom Clinic')</title>
    <script>document.documentElement.dataset.theme = 'light';</script>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-experience.css') }}">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js" defer></script>
    <script src="{{ asset('js/blossom-ui.js') }}" defer></script>
    <script src="{{ asset('js/clinic-inputs.js') }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/clinic-enhancements.css') }}"><script src="{{ asset('js/clinic-enhancements.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/blossom-refresh.css') }}">
</head>
<body class="auth-page">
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
