<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fbf3f1">
    <meta name="description" content="Blossom Clinic: book your visit, check in with your QR, follow your queue and keep your consultation records together.">
    <title>{{ $clinicInfo['name'] }} · Care that feels personal</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-home.css') }}">
    @vite('resources/js/blossom-home.js')
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <link rel="stylesheet" href="{{ asset('css/blossom-loading.css') }}">
    <script src="{{ asset('js/blossom-ui.js') }}" defer></script>
</head>
@php
    $dashboardRoute = auth()->check() ? match(auth()->user()->role) { 'admin'=>'admin.dashboard', 'doctor'=>'doctor.dashboard', 'staff'=>'staff.dashboard', default=>'patient.dashboard' } : null;
    $visitUrl = auth()->check() ? (auth()->user()->role === 'patient' ? route('patient.appointments.create') : route($dashboardRoute)) : route('login');
@endphp
<body class="bloom-home">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/blossom-logo.svg') }}" alt="" width="42" height="42"><span>Blossom<span class="brand-light">Clinic</span><small>Bloom with love. Heal with heart.</small></span></a>
    <button class="menu-toggle" aria-controls="home-nav" aria-expanded="false" aria-label="Open menu"><i data-lucide="menu"></i></button>
    <nav id="home-nav" aria-label="Main navigation"><a href="#care">Our care</a><a href="#journey">Your visit</a><a href="#team">Our team</a><a href="#visit">Find us</a></nav>
    <a class="button button-small header-action" href="{{ auth()->check() ? route($dashboardRoute) : route('login') }}">{{ auth()->check() ? 'My dashboard' : 'Sign in' }}<i data-lucide="arrow-up-right"></i></a>
</header>
<main id="main">
<div class="welcome-banner" aria-label="Welcome to Blossom Clinic">
    <div class="welcome-banner-track" aria-hidden="true">
        @for ($copy = 0; $copy < 3; $copy++)
        <span>Welcome to Blossom Clinic <span>✿</span> Bloom with love. Heal with heart. <span>✿</span></span>
        @endfor
    </div>
</div>
<section class="hero section-shell">
    <div class="hero-copy" data-reveal>
        <span class="eyebrow"><span class="tiny-flower">✿</span> Thoughtful care. Connected to you.</span>
        <h1>A little care.<br>A brighter<br><em>every day.</em></h1>
        <p>From your first appointment to your next step forward. Your care, your queue and your records—all together at Blossom Clinic.</p>
        <div class="button-row"><a class="button" href="{{ $visitUrl }}">Book a visit<i data-lucide="calendar-plus"></i></a><a class="text-link" href="#care">Explore our care<i data-lucide="arrow-down-right"></i></a></div>
        <div class="hero-footnote"><span class="round-icon"><i data-lucide="heart-handshake"></i></span><span>A familiar place.<br><strong>A clearer way to care.</strong></span></div>
    </div>
    <div class="hero-visual" data-reveal>
        <div class="hero-image"><img src="{{ asset('images/homepage/blossom-care-team-cutout.png') }}" alt="Three studio portraits styled in Blossom Clinic medical attire" width="1536" height="1024" fetchpriority="high"></div>
        <span class="visual-label"><span class="status-dot"></span> People at the heart of every visit</span>
        <div class="floating-note"><i data-lucide="scan-line"></i><span>Less wondering.<strong>Follow your visit, step by step.</strong></span><a href="#journey" aria-label="Explore the visit journey"><i data-lucide="arrow-up-right"></i></a></div>
        <span class="hero-flower" aria-hidden="true">✿</span>
    </div>
</section>
<section class="quick-strip section-shell" aria-label="Visit essentials" data-reveal>
    <div><i data-lucide="calendar-check"></i><span><strong>Same-day appointments</strong><small>Choose an available time</small></span></div>
    <div><i data-lucide="qr-code"></i><span><strong>Personal booking QR</strong><small>Check in when you arrive</small></span></div>
    <div><i data-lucide="list-ordered"></i><span><strong>Your queue, in view</strong><small>Follow your visit from your account</small></span></div>
    <a href="#visit"><i data-lucide="clock-3"></i><span><strong>8 AM — 11 PM</strong><small>Monday to Saturday · Malaysia time</small></span></a>
</section>
<section class="section-shell section-space" id="care">
    <div class="section-heading" data-reveal><div><span class="eyebrow">01 / Care at Blossom</span><h2>Everyday care.<br><em>All in one place.</em></h2></div><p>A consultation is just one part of your visit. Our patient portal keeps the steps before and after it connected.</p></div>
    <div class="care-grid">
        @foreach ($services as $service)
        <article class="care-card" data-reveal><div class="care-card-top"><span class="card-number">0{{ $loop->iteration }}</span><i data-lucide="{{ $service['icon'] }}"></i></div><h3>{{ $service['name'] }}</h3><p>{{ $service['description'] }}</p><a href="{{ $visitUrl }}">Plan your visit<i data-lucide="arrow-up-right"></i></a></article>
        @endforeach
        <article class="care-feature" data-reveal><span class="eyebrow">Your patient portal</span><h3>One account.<br>Your whole visit.</h3><p>Bookings, consultation notes and invoices, ready when you need them.</p><a class="button button-cream" href="{{ auth()->check() ? route($dashboardRoute) : route('register') }}">{{ auth()->check() ? 'Open dashboard' : 'Create an account' }}<i data-lucide="arrow-up-right"></i></a><span aria-hidden="true">✿</span></article>
    </div>
</section>
<section class="section-shell section-space" id="journey">
    <div class="journey-panel">
        <div class="journey-intro" data-reveal><span class="eyebrow">02 / A visit with a clear next step</span><h2>Know where you are.<br><em>Know what's next.</em></h2><p>Start in your patient account. Our clinic team takes it from there.</p><a class="button button-cream" href="{{ $visitUrl }}">Start your visit<i data-lucide="arrow-up-right"></i></a><div class="journey-art" aria-hidden="true"><i data-lucide="heart-pulse"></i><span>Care, connected.</span></div></div>
        <ol class="journey-list">
            @foreach ([['calendar-plus','Book & share symptoms','Choose a free slot and complete your symptom pre-check.'],['scan-line','Arrive & scan your QR','Arrive before your appointment time. Staff scan your booking QR to issue your queue number.'],['ruler','Complete your measurements','Staff guide your height measurement. Weight and BMI appear when a weight reading is available.'],['stethoscope','Meet your doctor','Follow your queue and wait for the next available doctor to call you.'],['receipt','Review & complete your visit','Review your consultation invoice, payment status and any prescribed medicine in your account.']] as [$icon,$title,$description])
            <li data-reveal><span class="step-icon"><i data-lucide="{{ $icon }}"></i></span><div><h3>{{ $title }}</h3><p>{{ $description }}</p></div><span class="step-index">0{{ $loop->iteration }}</span></li>
            @endforeach
        </ol>
    </div>
</section>
<section class="section-shell section-space" id="team">
    <div class="section-heading" data-reveal><div><span class="eyebrow">03 / The people behind your care</span><h2>A human connection.<br><em>At every step.</em></h2></div><p>Your consultation is assigned through the clinic queue. See your assigned doctor and room in your patient account after you are called.</p></div>
    <div class="team-grid">
        @foreach ([['Dr. Ilyana','left'],['Dr. Arif','center'],['Dr. Batrisya','right']] as [$name,$position])
        <article class="doctor-card" data-reveal><div class="doctor-photo doctor-photo-{{ $position }}" role="img" aria-label="{{ $name }} portrait styled from the supplied reference photograph"></div><div class="doctor-caption"><div><span>Blossom Clinic</span><h3>{{ $name }}</h3></div><i data-lucide="stethoscope"></i></div></article>
        @endforeach
    </div>
</section>
<section class="section-shell section-space">
    <div class="why-grid">
        <div class="why-intro" data-reveal><span class="eyebrow">04 / Designed around your visit</span><h2>Small details.<br><em>A clearer experience.</em></h2><p>The information you need, without having to ask where to go next.</p><div class="portal-preview"><i data-lucide="ticket-check"></i><span>Your queue number<strong>Always close at hand.</strong></span></div></div>
        <div class="benefit-list">
        @foreach ([['01','A booking that belongs to you','Your personal QR is saved in your account and used once to check in.'],['02','An easier wait','See your number, the queue currently being served and how many people are waiting ahead.'],['03','Your records stay together','Return to your consultation history and saved measurements from your patient account.'],['04','A clear next step','Your visit progress shows when it is time for measurements, consultation or payment.']] as [$number,$title,$description])
        <div class="benefit" data-reveal><span>{{ $number }}</span><div><h3>{{ $title }}</h3><p>{{ $description }}</p></div><i data-lucide="arrow-up-right"></i></div>
        @endforeach
        </div>
    </div>
</section>
<section class="section-shell section-space" id="visit">
    <div class="section-heading" data-reveal><div><span class="eyebrow">05 / Find us</span><h2>Your next visit<br><em>starts here.</em></h2></div><p>Choose an available same-day appointment and arrive before your selected time for QR check-in.</p></div>
    <div class="visit-grid">
        <div class="contact-card" data-reveal><h3>{{ $clinicInfo['name'] }}</h3><address>{{ $clinicInfo['address'] }}</address><div class="contact-row"><i data-lucide="clock-3"></i><span>{{ config('clinic.hours') }}<small>Last appointment 10:30 PM. Closed on Sunday.</small></span></div><div class="contact-row"><i data-lucide="phone"></i><a href="tel:{{ preg_replace('/[^+0-9]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></div><div class="button-row"><a class="button" href="{{ $visitUrl }}">Book a visit<i data-lucide="arrow-up-right"></i></a><a class="text-link" href="{{ $directionsUrl }}" target="_blank" rel="noopener">Directions<i data-lucide="navigation"></i></a></div></div>
        <div class="faq-card" data-reveal><span class="eyebrow">Before you arrive</span><h3>A few helpful answers.</h3>
            <details><summary>When can I book?<i data-lucide="plus"></i></summary><p>Book a same-day slot during opening hours, Monday to Saturday, 8 AM–11 PM. The last appointment is 10:30 PM; slots need more than 10 minutes' notice and may fill earlier.</p></details>
            <details><summary>What should I bring for check-in?<i data-lucide="plus"></i></summary><p>Open your booking QR from your patient account and show it to staff before your appointment time. A missed check-in cancels the booking automatically.</p></details>
            <details><summary>Can I choose my doctor?<i data-lucide="plus"></i></summary><p>The next available doctor calls patients through the clinic queue. Your assigned doctor and room will appear in your account.</p></details>
            <details><summary>Where can I find my invoice?<i data-lucide="plus"></i></summary><p>Your consultation invoice becomes available after the doctor completes the consultation. Open Payments in your patient account to view its status.</p></details>
        </div>
    </div>
</section>
<section class="section-shell final-cta" data-reveal><span class="eyebrow">Bloom with love. Heal with heart.</span><h2>Make room for<br><em>a little care.</em></h2><a class="button" href="{{ $visitUrl }}">Plan your visit<i data-lucide="arrow-up-right"></i></a><span aria-hidden="true">✿</span></section>
</main>
<footer class="site-footer"><div class="footer-top"><a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/blossom-logo.svg') }}" alt="" width="42" height="42"><span>BlossomClinic<small>Bloom with love. Heal with heart.</small></span></a><div><h3>Explore</h3><a href="#care">Our care</a><a href="#team">Our team</a><a href="#journey">Your visit</a></div><div><h3>Your account</h3><a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Create account</a><a href="{{ $visitUrl }}">Book an appointment</a></div><div><h3>Visit Blossom</h3><p>{{ $clinicInfo['address'] }}</p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></div></div><div class="footer-bottom"><span>© {{ date('Y') }} {{ $clinicInfo['name'] }}</span><span>For urgent medical concerns, seek urgent medical care.</span><a href="#main">Back to top ↑</a></div></footer>
</body>
</html>
