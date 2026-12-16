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
    <nav id="home-nav" aria-label="Main navigation"><a href="#care">Our care</a><a href="#journey">Visit flows</a><a href="#achievements">Achievements</a><a href="#reviews">Reviews</a><a href="#visit">Find us</a></nav>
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

    @php
        $outpatientFlow = [
            ['calendar-check', 'Booking'],
            ['qr-code', 'Scan QR Code'],
            ['ruler', 'Sensor Height & Weight'],
            ['thermometer', 'Temperature'],
            ['stethoscope', 'Consultation'],
            ['credit-card', 'Payment'],
            ['pill', 'Medicine'],
            ['check-circle-2', 'Complete'],
        ];
        $checkupFlow = [
            ['calendar-check', 'Booking'],
            ['qr-code', 'Scan QR Code'],
            ['ruler', 'Sensor Height & Weight'],
            ['thermometer', 'Temperature'],
            ['heart-pulse', 'Blood Pressure'],
            ['flask-conical', 'Urine Test'],
            ['eye', 'Eyes Test'],
            ['palette', 'Colour Blindness'],
            ['stethoscope', 'Consultation'],
            ['credit-card', 'Payment'],
            ['pill', 'Medicine'],
            ['check-circle-2', 'Complete'],
        ];
    @endphp

    <div class="dual-flow-showcase" data-reveal>
        <article class="flow-board flow-board-outpatient">
            <div class="flow-board-head">
                <div>
                    <span class="flow-badge is-outpatient">Outpatient Flow · 8 Steps</span>
                    <h3>Outpatient Consultation Path</h3>
                </div>
                <p>Staff station finishes at Temperature before your doctor consultation, invoice &amp; medicine collection.</p>
            </div>
            <div class="flow-chain" aria-label="Outpatient 8-step clinic workflow">
                @foreach ($outpatientFlow as [$stepIcon, $stepLabel])
                    <div class="flow-step-chip">
                        <span class="flow-step-icon"><i data-lucide="{{ $stepIcon }}" aria-hidden="true"></i></span>
                        <strong>{{ $loop->iteration }}. {{ $stepLabel }}</strong>
                    </div>
                    @if (! $loop->last)
                        <span class="flow-step-arrow" aria-hidden="true">&rarr;</span>
                    @endif
                @endforeach
            </div>
        </article>

        <article class="flow-board flow-board-checkup">
            <div class="flow-board-head">
                <div>
                    <span class="flow-badge is-checkup">Medical Checkup Flow · 12 Steps</span>
                    <h3>Full Medical Checkup Path</h3>
                </div>
                <p>Includes full sequential screening (BP, Urine, Eyes &amp; Colour Blindness) turning green live on your dashboard.</p>
            </div>
            <div class="flow-chain" aria-label="Medical checkup 12-step clinic workflow">
                @foreach ($checkupFlow as [$stepIcon, $stepLabel])
                    <div class="flow-step-chip">
                        <span class="flow-step-icon"><i data-lucide="{{ $stepIcon }}" aria-hidden="true"></i></span>
                        <strong>{{ $loop->iteration }}. {{ $stepLabel }}</strong>
                    </div>
                    @if (! $loop->last)
                        <span class="flow-step-arrow" aria-hidden="true">&rarr;</span>
                    @endif
                @endforeach
            </div>
        </article>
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
<section class="section-shell section-space" id="achievements">
    <div class="section-heading" data-reveal>
        <div>
            <span class="eyebrow">04 / Trusted Excellence &amp; Recognition</span>
            <h2>500,000+ patients cared for.<br><em>Built for speed &amp; trust.</em></h2>
        </div>
        <p>Recognized for modern smart clinic automation, fast FCFS patient flow, dedicated doctors, and consistent 5.0-star patient satisfaction.</p>
    </div>

    <div class="impact-metrics-grid" data-reveal>
        <div class="impact-stat is-highlight">
            <strong>500,000+</strong>
            <span>Trusted Patients &amp; Portal Users</span>
            <small>Served across outpatient &amp; screening care</small>
        </div>
        <div class="impact-stat">
            <strong>{{ $averageRating ?? '5.0' }} ★</strong>
            <span>Verified Patient Rating</span>
            <small>Consistent 5.0-star clinical experience</small>
        </div>
        <div class="impact-stat">
            <strong>&lt; 12 Min</strong>
            <span>Fastest Check-In Flow</span>
            <small>2-hour capped slots · max 10 patients/window</small>
        </div>
        <div class="impact-stat">
            <strong>99.4%</strong>
            <span>Service Quality Score</span>
            <small>Transparent billing &amp; itemized clinic reports</small>
        </div>
    </div>

    <div class="awards-grid" data-reveal>
        <article class="award-card">
            <span class="award-icon"><i data-lucide="award" aria-hidden="true"></i></span>
            <h3>Best Smart Digital Clinic</h3>
            <p>Automated QR reception check-in paired with ESP32 height &amp; weight sensors and live 12-stage clinical flow tracking.</p>
        </article>
        <article class="award-card">
            <span class="award-icon"><i data-lucide="zap" aria-hidden="true"></i></span>
            <h3>Fastest Queue &amp; Slot Flow</h3>
            <p>Zero overcrowding thanks to strict 10-patient 2-hour booking windows and First-Come, First-Served queue dispatch.</p>
        </article>
        <article class="award-card">
            <span class="award-icon"><i data-lucide="stethoscope" aria-hidden="true"></i></span>
            <h3>Best Clinical Care Doctors</h3>
            <p>Led by Dr. Arif Hakim, Dr. Ilyana Farah &amp; Dr. Batrisya Sofea — attentive outpatient consultations and thorough checkups.</p>
        </article>
        <article class="award-card">
            <span class="award-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
            <h3>Top Rated Privacy &amp; Service</h3>
            <p>PDPA-compliant reporting where sensitive screening tests remain confidential to Doctors &amp; Admin with official invoice seals.</p>
        </article>
    </div>
</section>

<section class="section-shell section-space" id="reviews">
    <div class="section-heading" data-reveal>
        <div>
            <span class="eyebrow">05 / Patient Reviews &amp; Feedback</span>
            <h2>Rated {{ $averageRating ?? '5.0' }} ★ by our<br><em>Blossom community.</em></h2>
        </div>
        <div class="rating-pill-summary">
            <strong>{{ $averageRating ?? '5.0' }}</strong>
            <div>
                <span class="rating-stars" aria-label="{{ $averageRating ?? '5.0' }} out of 5 stars">★★★★★</span>
                <small>Based on {{ $reviewCount ?? $feedbacks->count() }} verified feedback entries</small>
            </div>
        </div>
    </div>

    @if (session('feedback_status'))
        <div class="feedback-alert-success" role="status">{{ session('feedback_status') }}</div>
    @endif

    <div class="reviews-layout">
        <div class="reviews-list-panel" data-reveal>
            <div class="reviews-list-head">
                <h3>Patient Comments ({{ $feedbacks->count() }})</h3>
                <span>Latest feedback appears first</span>
            </div>
            <div class="reviews-grid">
                @foreach ($feedbacks as $item)
                    @php
                        $reviewInitials = collect(explode(' ', $item->reviewer_name))->filter()->map(fn ($p) => substr($p, 0, 1))->take(2)->implode('');
                    @endphp
                    <article class="review-card">
                        <div class="review-card-top">
                            <div class="review-author">
                                <span class="review-avatar">{{ $reviewInitials ?: 'BC' }}</span>
                                <div>
                                    <strong>{{ $item->reviewer_name }}</strong>
                                    <small>{{ $item->visitLabel() }}@if($item->created_at) · {{ $item->created_at->format('d M Y') }}@endif</small>
                                </div>
                            </div>
                            <span class="review-stars" aria-label="{{ $item->rating }} stars">{{ str_repeat('★', $item->rating) }}{{ str_repeat('☆', max(0, 5 - $item->rating)) }}</span>
                        </div>
                        <p>{{ $item->comment }}</p>
                    </article>
                @endforeach
            </div>
        </div>

        <form class="review-submit-panel" method="POST" action="{{ route('home.feedback.store') }}" data-reveal>
            @csrf
            <span class="eyebrow">Share Your Experience</span>
            <h3>Leave a Review</h3>
            <p class="muted">Visited Blossom Clinic recently? Rate your experience and help others discover trusted care.</p>

            @if ($errors->hasAny(['reviewer_name', 'visit_type', 'rating', 'comment']))
                <div class="feedback-alert-error">
                    @foreach ($errors->only(['reviewer_name', 'visit_type', 'rating', 'comment']) as $errList)
                        @foreach ($errList as $msg)
                            <p>{{ $msg }}</p>
                        @endforeach
                    @endforeach
                </div>
            @endif

            <div class="review-form-fields">
                <label>
                    <span>Your Name</span>
                    <input name="reviewer_name" type="text" maxlength="80" required value="{{ old('reviewer_name', auth()->user()?->name ?? '') }}" placeholder="e.g. Siti Nurhaliza">
                </label>
                <div class="review-form-row">
                    <label>
                        <span>Visit Type</span>
                        <select name="visit_type" required>
                            <option value="outpatient" @selected(old('visit_type') === 'outpatient')>Outpatient</option>
                            <option value="medical_checkup" @selected(old('visit_type') === 'medical_checkup')>Medical Checkup</option>
                            <option value="general" @selected(old('visit_type', 'general') === 'general')>General Feedback</option>
                        </select>
                    </label>
                    <label>
                        <span>Rating</span>
                        <select name="rating" required>
                            <option value="5" @selected((int) old('rating', 5) === 5)>5.0 ★★★★★ (Excellent)</option>
                            <option value="4" @selected((int) old('rating') === 4)>4.0 ★★★★☆ (Very Good)</option>
                            <option value="3" @selected((int) old('rating') === 3)>3.0 ★★★☆☆ (Good)</option>
                            <option value="2" @selected((int) old('rating') === 2)>2.0 ★★☆☆☆ (Fair)</option>
                            <option value="1" @selected((int) old('rating') === 1)>1.0 ★☆☆☆☆ (Poor)</option>
                        </select>
                    </label>
                </div>
                <label>
                    <span>Your Comment</span>
                    <textarea name="comment" rows="4" maxlength="600" required placeholder="Share how our doctors, staff, or checkup flow helped you...">{{ old('comment') }}</textarea>
                </label>
                <button class="button" type="submit">Post Feedback <i data-lucide="send" aria-hidden="true"></i></button>
            </div>
        </form>
    </div>
</section>

<section class="section-shell section-space" id="visit">
    <div class="section-heading" data-reveal><div><span class="eyebrow">06 / Find us</span><h2>Your next visit<br><em>starts here.</em></h2></div><p>Visit Blossom Clinic using our live Google Maps location below or book an available 2-hour slot online.</p></div>
    <div class="visit-grid visit-grid-with-map">
        <div class="contact-card" data-reveal><h3>{{ $clinicInfo['name'] }}</h3><address>{{ $clinicInfo['address'] }}</address><div class="contact-row"><i data-lucide="clock-3"></i><span>{{ config('clinic.hours') }}<small>Last appointment 10:30 PM. Closed on Sunday.</small></span></div><div class="contact-row"><i data-lucide="phone"></i><a href="tel:{{ preg_replace('/[^+0-9]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></div><div class="button-row"><a class="button" href="{{ $visitUrl }}">Book a visit<i data-lucide="arrow-up-right"></i></a><a class="text-link" href="{{ $directionsUrl }}" target="_blank" rel="noopener">Open in Google Maps<i data-lucide="navigation"></i></a></div></div>
        <div class="map-embed-card" data-reveal>
            <div class="map-embed-head">
                <span><i data-lucide="map-pin" aria-hidden="true"></i> Live Google Maps Location</span>
                <a href="{{ $directionsUrl }}" target="_blank" rel="noopener">Get Directions &rarr;</a>
            </div>
            <iframe
                src="{{ $mapEmbedUrl }}"
                title="Blossom Clinic Live Google Maps Location"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen></iframe>
        </div>
        <div class="faq-card" data-reveal><span class="eyebrow">Before you arrive</span><h3>A few helpful answers.</h3>
            <details><summary>When can I book?<i data-lucide="plus"></i></summary><p>Book a same-day 2-hour slot during opening hours, Monday to Saturday, 8 AM–10 PM (max 10 patients per slot window).</p></details>
            <details><summary>What should I bring for check-in?<i data-lucide="plus"></i></summary><p>Open your booking QR from your patient account and scan it during your booked slot window. A missed check-in cancels automatically so you can choose a new slot.</p></details>
            <details><summary>Can I choose my doctor?<i data-lucide="plus"></i></summary><p>The next available doctor calls patients through the First-Come, First-Served clinic queue. Your assigned doctor and room appear in your account.</p></details>
            <details><summary>Where can I find my invoice &amp; report?<i data-lucide="plus"></i></summary><p>Your itemized consultation invoice and official Blossom Clinic report become available after consultation and FPX payment.</p></details>
        </div>
    </div>
</section>
<section class="section-shell final-cta" data-reveal><span class="eyebrow">Bloom with love. Heal with heart.</span><h2>Make room for<br><em>a little care.</em></h2><a class="button" href="{{ $visitUrl }}">Plan your visit<i data-lucide="arrow-up-right"></i></a><span aria-hidden="true">✿</span></section>
</main>
<footer class="site-footer"><div class="footer-top"><a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/blossom-logo.svg') }}" alt="" width="42" height="42"><span>BlossomClinic<small>Bloom with love. Heal with heart.</small></span></a><div><h3>Explore</h3><a href="#care">Our care</a><a href="#team">Our team</a><a href="#journey">Your visit</a></div><div><h3>Your account</h3><a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Create account</a><a href="{{ $visitUrl }}">Book an appointment</a></div><div><h3>Visit Blossom</h3><p>{{ $clinicInfo['address'] }}</p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></div></div><div class="footer-bottom"><span>© {{ date('Y') }} {{ $clinicInfo['name'] }}</span><span>For urgent medical concerns, seek urgent medical care.</span><a href="#main">Back to top ↑</a></div></footer>
</body>
</html>
