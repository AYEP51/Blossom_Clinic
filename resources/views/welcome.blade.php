<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#fbf3f1">
    <meta name="description" content="Blossom Clinic: book your visit, check in with your QR, follow your queue and keep your consultation records together.">
    <title>{{ $clinicInfo['name'] }} · Care that feels personal</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-home.css') }}?v={{ filemtime(public_path('css/blossom-home.css')) }}">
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
    <a class="brand" href="{{ route('home') }}"><img class="blossom-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="" width="44" height="44"><span>Blossom<span class="brand-light">Clinic</span><small>Bloom with love. Heal with heart.</small></span></a>
    <button class="menu-toggle" aria-controls="home-nav" aria-expanded="false" aria-label="Open menu"><i data-lucide="menu"></i></button>
    <nav id="home-nav" aria-label="Main navigation"><a href="#care">Platform</a><a href="#journey">Flows &amp; Edge</a><a href="#team">Doctors</a><a href="#achievements">Awards</a><a href="#reviews">Reviews</a><a href="#visit">Find us</a></nav>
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
        <div class="hero-pill-row">
            <span class="hero-live-badge"><span class="live-pulse-dot"></span> 7 Independent Slots · Max 10 Patients / Window</span>
        </div>
        <span class="eyebrow"><span class="tiny-flower">✿</span> Thoughtful care. Connected to you.</span>
        <h1>A little care.<br>A brighter<br><em>every day.</em></h1>
        <p>Every 2-hour window holds up to 10 bookings independently—so booking 8–10 AM never blocks 10–12 PM or evening slots. Check in with QR, vitals sensors, checkups, and digital reports in one seamless portal.</p>
        <div class="button-row"><a class="button" href="{{ $visitUrl }}">Book a visit<i data-lucide="calendar-plus"></i></a><a class="text-link" href="#journey">Watch live visit flow<i data-lucide="arrow-down-right"></i></a></div>
        <div class="hero-trust-chips">
            <span><i data-lucide="users" aria-hidden="true"></i> 500,000+ Users</span>
            <span><i data-lucide="star" aria-hidden="true"></i> {{ $averageRating ?? '5.0' }} ★ Rated Care</span>
            <span><i data-lucide="qr-code" aria-hidden="true"></i> 7 Slots × 10 Patients</span>
        </div>
        <div class="hero-footnote"><span class="round-icon"><i data-lucide="heart-handshake"></i></span><span>A familiar place.<br><strong>A clearer way to care.</strong></span></div>
    </div>
    <div class="hero-visual" data-reveal>
        <div class="hero-pulse-stage hero-frameless-stage">
            <div class="hero-ambient-layer" aria-hidden="true">
                <span class="hero-aura-orb is-1"></span>
                <span class="hero-aura-orb is-2"></span>
                <svg class="hero-petal is-p1" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(244,114,182,0.52)"/></svg>
                <svg class="hero-petal is-p2" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(251,182,206,0.68)"/></svg>
                <svg class="hero-petal is-p3" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(225,29,116,0.34)"/></svg>
                <svg class="hero-petal is-p4" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(249,168,212,0.62)"/></svg>
                <svg class="hero-petal is-p5" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(253,186,116,0.42)"/></svg>
                <svg class="hero-petal is-p6" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(244,63,142,0.36)"/></svg>
                <div class="hero-ecg-ribbon">
                    <svg class="hero-ecg-svg" viewBox="0 0 600 72" fill="none">
                        <path data-ecg-path d="M0 38 H115 L134 38 L148 16 L165 60 L182 8 L200 54 L214 38 H335 L354 38 L368 18 L385 56 L402 10 L418 52 L432 38 H600" stroke="#e11d74" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
            </div>

            <div class="hero-doctors-cutout" data-hero-parallax="0.1">
                <img src="{{ asset('images/homepage/blossom-care-team-cutout.png') }}" alt="Three studio portraits styled in Blossom Clinic medical attire" width="1536" height="1024" fetchpriority="high">
                <span class="hero-floor-glow" aria-hidden="true"></span>
            </div>

            <div class="hero-float-deck">
                <div class="hero-float-chip is-top-left" data-float-item data-hero-parallax="-0.18">
                    <span class="live-pulse-dot" aria-hidden="true"></span>
                    <span><strong>Blossom Care Team</strong><small>Dr. Arif · Dr. Ilyana · Dr. Batrisya</small></span>
                </div>
                <div class="hero-float-chip is-top-right" data-float-item data-hero-parallax="0.16">
                    <span class="hero-chip-icon" aria-hidden="true"><i data-lucide="scan-qr-code"></i></span>
                    <span><strong>Instant QR Check-In</strong><small>7 Slots × 10 Patients</small></span>
                </div>
                <a class="hero-float-chip is-bottom-left is-link" href="#journey" data-float-item data-hero-parallax="-0.14">
                    <span class="hero-chip-icon" aria-hidden="true"><i data-lucide="activity"></i></span>
                    <span><strong>Live Visit Tracker</strong><small>Outpatient &amp; 11-Stage Checkup</small></span>
                    <span class="hero-note-arrow" aria-hidden="true"><i data-lucide="arrow-up-right"></i></span>
                </a>
                <div class="hero-float-chip is-bottom-right" data-float-item data-hero-parallax="0.2">
                    <span class="hero-chip-icon is-sage" aria-hidden="true"><i data-lucide="shield-check"></i></span>
                    <span><strong>500,000+ Trusted Visits</strong><small>Mon – Sat · 8 AM – 10 PM</small></span>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="quick-strip section-shell" aria-label="Visit essentials" data-reveal>
    <div><i data-lucide="calendar-check"></i><span><strong>7 Separate 2-Hr Slots</strong><small>8 AM–10 PM · 10 patients per window</small></span></div>
    <div><i data-lucide="qr-code"></i><span><strong>Slot-Timed Booking QR</strong><small>Live countdown &amp; instant check-in</small></span></div>
    <div><i data-lucide="activity"></i><span><strong>Outpatient &amp; Checkup</strong><small>8-step &amp; 12-step guided care</small></span></div>
    <a href="#visit"><i data-lucide="clock-3"></i><span><strong>8 AM — 10 PM</strong><small>Monday to Saturday · Malaysia time</small></span></a>
</section>
<section class="section-shell section-space" id="care">
    <div class="section-heading" data-reveal>
        <div>
            <span class="eyebrow">01 / Interactive Platform Explorer</span>
            <h2>Smart clinic technology.<br><em>Built around clarity.</em></h2>
        </div>
        <p>Click each capability below to preview how Blossom Clinic streamlines appointments, IoT sensors, strict clinical privacy, and digital reporting.</p>
    </div>

    <div class="cap-explorer" data-reveal>
        <div class="cap-tabs" role="tablist" aria-label="Blossom Clinic smart features">
            <button type="button" class="cap-tab is-active" role="tab" aria-selected="true" data-cap-tab="slots">
                <span class="cap-tab-icon"><i data-lucide="clock-3" aria-hidden="true"></i></span>
                <span><strong>2-Hour Smart Slots</strong><small>Max 10 patients per open window</small></span>
            </button>
            <button type="button" class="cap-tab" role="tab" aria-selected="false" data-cap-tab="iot">
                <span class="cap-tab-icon"><i data-lucide="cpu" aria-hidden="true"></i></span>
                <span><strong>ESP32 IoT Sensors</strong><small>Auto height, weight, BMI &amp; temp</small></span>
            </button>
            <button type="button" class="cap-tab" role="tab" aria-selected="false" data-cap-tab="privacy">
                <span class="cap-tab-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
                <span><strong>PDPA Role Privacy</strong><small>Confidential checkup protection</small></span>
            </button>
            <button type="button" class="cap-tab" role="tab" aria-selected="false" data-cap-tab="reports">
                <span class="cap-tab-icon"><i data-lucide="file-badge" aria-hidden="true"></i></span>
                <span><strong>Flower-Seal Reports</strong><small>Itemized billing &amp; follow-up alerts</small></span>
            </button>
        </div>

        <div class="cap-stage">
            <div class="cap-panel" data-cap-panel="slots">
                <div class="cap-panel-head">
                    <span class="flow-badge is-outpatient">7 Separate Windows · Zero Overcrowding</span>
                    <h3>Independent 2-Hour Windows &amp; Slot-Locked QR</h3>
                </div>
                <p>Each of our 7 daily clinic windows (8 AM – 10 PM) holds 10 bookings independently. Booking 8–10 AM leaves 9/10 open there while 10–12 PM through 8–10 PM stay 10/10 open until patients book each window.</p>
                <div class="cap-slots-grid">
                    @foreach (($todaySlots ?? []) as $slot)
                        @php
                            $boxClass = $slot['is_full'] ? 'is-full' : ($slot['is_past'] || ! $slot['is_available'] ? 'is-ended' : ($slot['booked'] >= 7 ? 'is-busy' : 'is-open'));
                        @endphp
                        <div class="cap-mini-box {{ $boxClass }}">
                            <strong>{{ $slot['short_label'] ?? $slot['label'] }}</strong>
                            <span>
                                @if ($slot['is_full'])
                                    10 / 10 · Closed
                                @elseif ($slot['is_past'])
                                    Ended Today
                                @elseif (! $slot['is_available'])
                                    Closed · {{ $slot['booked'] }} / 10
                                @else
                                    {{ $slot['booked'] }} / 10 · {{ $slot['remaining'] }} left
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="cap-panel" data-cap-panel="iot" hidden>
                <div class="cap-panel-head">
                    <span class="flow-badge is-checkup">Hardware Synchronized</span>
                    <h3>Reception ESP32-CAM &amp; Vitals Station</h3>
                </div>
                <p>Patients scan their QR to receive an instant FCFS queue number, then step onto calibrated height and weight sensors while staff enter body temperature and clinical screenings step-by-step.</p>
                <div class="cap-demo-grid">
                    <div class="cap-mini-box"><strong>168.4 cm</strong><span>HC-SR04 Ultrasonic Height</span></div>
                    <div class="cap-mini-box"><strong>61.2 kg · 21.6 BMI</strong><span>Auto-Calculated Body Index</span></div>
                    <div class="cap-mini-box"><strong>36.6 °C</strong><span>Synced Live to Supabase</span></div>
                </div>
            </div>

            <div class="cap-panel" data-cap-panel="privacy" hidden>
                <div class="cap-panel-head">
                    <span class="flow-badge is-outpatient">Strict Clinical Access</span>
                    <h3>Patient Simplicity, Doctor &amp; Admin Detail</h3>
                </div>
                <p>Patients see basic vitals and completion checkmarks (✓) for Blood Pressure, Urine Test, Eyes Test, and Colour Blindness—keeping sensitive clinical findings strictly between attending Doctors and Administrators.</p>
                <div class="cap-demo-grid">
                    <div class="cap-mini-box"><strong>Patient Portal</strong><span>Height, Weight, Temp + ✓ Status Only</span></div>
                    <div class="cap-mini-box"><strong>Doctor Workroom</strong><span>Full Lab Findings + FCFS Queues</span></div>
                    <div class="cap-mini-box"><strong>Admin Security</strong><span>Doctor Passwords Locked From Edit</span></div>
                </div>
            </div>

            <div class="cap-panel" data-cap-panel="reports" hidden>
                <div class="cap-panel-head">
                    <span class="flow-badge is-checkup">Official Documentation</span>
                    <h3>Blossom Seal Reports &amp; Calendar Follow-Ups</h3>
                </div>
                <p>After your doctor sets consultation billing and optional follow-up dates, pay securely via FPX Login + TAC code and download an itemized Blossom Clinic statement or 1-page Admin audit report.</p>
                <div class="cap-demo-grid">
                    <div class="cap-mini-box"><strong>FPX 2-Step Verify</strong><span>Username + Password + 6-Digit TAC</span></div>
                    <div class="cap-mini-box"><strong>Dashboard Alerts</strong><span>Follow-Up Return Calendar Banner</span></div>
                    <div class="cap-mini-box"><strong>1-Page Admin PDF</strong><span>Compact Landscape Audit Ledger</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="compare-strip" data-reveal>
        <div class="compare-card" data-spotlight-card>
            <span class="flow-badge is-outpatient">Outpatient · 8 Stages</span>
            <h3>Fast Consultation &amp; Fever Care</h3>
            <p>Booking, QR check-in, IoT height/weight &amp; temperature straight into Doctor consultation, medicine, and FPX verification.</p>
            <div class="compare-meta"><span>Fast-Track Care</span><a href="{{ $visitUrl }}">Book Outpatient &rarr;</a></div>
        </div>
        <div class="compare-card is-checkup-card" data-spotlight-card>
            <span class="flow-badge is-checkup">Medical Checkup · 11 Stages</span>
            <h3>Full 11-Stage Comprehensive Health Checkup</h3>
            <p>Covers Measurement, Vital Signs (Blood Pressure, Temperature, SpO2, Heart Rate, Pulse Rate, Pain Score), Blood Test (FBC, Blood Sugar Profile, Lipid Profile), Urine Test (Kidney Function), and Eye Test &amp; Colour Blindness.</p>
            <div class="compare-meta"><span>Complete Screening</span><a href="{{ $visitUrl }}">Book Medical Checkup &rarr;</a></div>
        </div>
    </div>
</section>

<section class="section-shell section-space" id="journey">
    <div class="section-heading" data-reveal>
        <div>
            <span class="eyebrow">02 / Why Blossom Portal Excels</span>
            <h2>Everything connected.<br><em>Built to wow every visit.</em></h2>
        </div>
        <p>Unlike traditional paper clinics, every role—Patient, Reception Staff, Doctor, and Admin—stays synchronized in real time.</p>
    </div>

    <div class="advantages-grid" data-reveal data-mobile-carousel="advantages">
        <article class="advantage-card" data-spotlight-card>
            <span class="advantage-icon"><i data-lucide="layers" aria-hidden="true"></i></span>
            <h3>Separate Outpatient &amp; Checkup Modes</h3>
            <p>Dedicated patient sidebar pages, live journey trackers, and separated Doctor queue filters even for the same patient.</p>
        </article>
        <article class="advantage-card" data-spotlight-card>
            <span class="advantage-icon"><i data-lucide="timer" aria-hidden="true"></i></span>
            <h3>Slot-Timed QR Countdown</h3>
            <p>Shows exact minutes left to scan at reception and automatically guides patients to rebook if a window expires.</p>
        </article>
        <article class="advantage-card" data-spotlight-card>
            <span class="advantage-icon"><i data-lucide="cpu" aria-hidden="true"></i></span>
            <h3>Hardware IoT + Sequential Staff Entry</h3>
            <p>Receptions capture HC-SR04/HX711 metrics and press Enter/Done on screenings to turn patient timelines green live.</p>
        </article>
        <article class="advantage-card" data-spotlight-card>
            <span class="advantage-icon"><i data-lucide="calendar-heart" aria-hidden="true"></i></span>
            <h3>Optional Follow-Up Calendar Alerts</h3>
            <p>Doctors pick a return date only when needed—triggering an unmissable reminder banner on the patient dashboard.</p>
        </article>
        <article class="advantage-card" data-spotlight-card>
            <span class="advantage-icon"><i data-lucide="shield-alert" aria-hidden="true"></i></span>
            <h3>PDPA Privacy &amp; Admin Safeguards</h3>
            <p>Confidential test metrics stay hidden from patients, while Admins can audit everything without touching Doctor passwords.</p>
        </article>
        <article class="advantage-card" data-spotlight-card>
            <span class="advantage-icon"><i data-lucide="printer" aria-hidden="true"></i></span>
            <h3>1-Page Overall Admin &amp; Invoice Print</h3>
            <p>Generate individual Flower-Seal patient statements or condense clinic-wide Doctor, Staff, and Admin logs onto 1 landscape page.</p>
        </article>
    </div>
    <div class="mobile-carousel-dots" data-carousel-dots="advantages" role="tablist" aria-label="Platform advantages slides">
        @for ($i = 0; $i < 6; $i++)
            <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="Slide {{ $i + 1 }}"></button>
        @endfor
    </div>

    @php
        $outpatientFlow = [
            ['calendar-check', 'Booking', 'Pick an open 2-hour slot (max 10 patients/window) and select Outpatient.'],
            ['qr-code', 'QR Check-In', 'Scan your booking QR strictly within your booked date and 2-hour slot window.'],
            ['ruler', 'Measurement', 'Reception IoT sensors automatically record Height, Weight, and BMI.'],
            ['thermometer', 'Vital Signs', 'Staff record your body temperature before doctor consultation.'],
            ['stethoscope', 'Consultation', 'Doctor reviews symptoms, vital signs, diagnosis & optional follow-up date.'],
            ['pill', 'Medication', 'Doctor prepares prescribed medication & instructions for your recovery.'],
            ['credit-card', 'Payment', 'Settle the doctor-assigned RM fee securely via FPX Online Banking & 6-digit TAC.'],
            ['check-circle-2', 'Complete', 'Visit finished — full report & receipt stay saved in your account.'],
        ];
        $checkupFlow = [
            ['calendar-check', 'Booking', 'Choose Medical Checkup in an open 2-hour window to reserve your B001+ QR pass.'],
            ['qr-code', 'QR Check-In', 'Check in using your QR strictly during your booked date & slot timeframe.'],
            ['ruler', 'Measurement', 'Automated clinic sensors capture Height, Weight, and BMI accurately.'],
            ['heart-pulse', 'Vital Signs', 'Captures Blood Pressure, Temperature, SpO2, Heart Rate, Pulse Rate & Pain Score.'],
            ['droplets', 'Blood Test', 'Lab screening covers Full Blood Counts (FBC), Blood Sugar Profile & Lipid Profile.'],
            ['flask-conical', 'Urine Test', 'Screens kidney function & metabolic markers safely under confidential review.'],
            ['eye', 'Eye Test', 'Checks Left Eye & Right Eye visual acuity alongside Colour Blindness (Ishihara).'],
            ['stethoscope', 'Consultation', 'Doctor reviews all checkup panels and sets consultation fee & follow-up.'],
            ['pill', 'Medication', 'Receive prescribed medication/vitamins & clinical care instructions.'],
            ['credit-card', 'Payment', 'Complete FPX bank verification using username, password, and 6-digit TAC code.'],
            ['check-circle-2', 'Complete', 'Full Medical Checkup completed — Doctor & Admin retain detailed findings.'],
        ];
    @endphp

    <div class="dual-flow-showcase" data-reveal>
        <article class="flow-board flow-board-outpatient" data-flow-track="outpatient">
            <div class="flow-board-head">
                <div>
                    <span class="flow-badge is-outpatient">Outpatient Flow · 8 Steps</span>
                    <h3>Live Outpatient Journey (Red &rarr; Yellow &rarr; Glowing Green)</h3>
                </div>
                <div class="flow-controls">
                    <span class="flow-phase-pill" data-flow-status>Ready · Click a step or watch live</span>
                    <button type="button" class="flow-replay-btn" data-flow-replay><i data-lucide="rotate-ccw" aria-hidden="true"></i> Replay</button>
                </div>
            </div>

            <div class="flow-legend">
                <span><i class="legend-dot is-red"></i> Red: Waiting</span>
                <span><i class="legend-dot is-yellow"></i> Yellow: Scanning / Screening</span>
                <span><i class="legend-dot is-green"></i> Green Glow: Completed</span>
            </div>

            <div class="flow-inline-scroll">
                <div class="flow-inline-track" style="--steps-count: {{ count($outpatientFlow) }}" aria-label="Outpatient 8-step interactive workflow">
                    <div class="flow-inline-rail" aria-hidden="true"><div class="flow-rail-fill"></div></div>
                    @foreach ($outpatientFlow as [$stepIcon, $stepLabel, $stepDesc])
                        <button type="button" class="flow-step-item state-red" data-flow-step="{{ $loop->index }}" data-step-title="{{ $stepLabel }}" data-step-desc="{{ $stepDesc }}">
                            <span class="flow-node-circle"><i data-lucide="{{ $stepIcon }}" aria-hidden="true"></i></span>
                            <strong class="flow-step-title">{{ $stepLabel }}</strong>
                            <span class="flow-node-state">Waiting</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flow-live-caption" data-flow-caption>
                <i data-lucide="sparkles" aria-hidden="true"></i>
                <span>Watch the Outpatient flow illuminate step-by-step from booking to completion, or click any step card.</span>
            </div>
        </article>

        <article class="flow-board flow-board-checkup" data-flow-track="medical_checkup">
            <div class="flow-board-head">
                <div>
                    <span class="flow-badge is-checkup">Medical Checkup Flow · 11 Steps</span>
                    <h3>Live 11-Stage Medical Checkup Journey</h3>
                </div>
                <div class="flow-controls">
                    <span class="flow-phase-pill" data-flow-status>Ready · Click a step or watch live</span>
                    <button type="button" class="flow-replay-btn" data-flow-replay><i data-lucide="rotate-ccw" aria-hidden="true"></i> Replay</button>
                </div>
            </div>

            <div class="flow-legend">
                <span><i class="legend-dot is-red"></i> Red: Pending Stage</span>
                <span><i class="legend-dot is-yellow"></i> Yellow: In Progress</span>
                <span><i class="legend-dot is-green"></i> Green Glow: Verified &amp; Done</span>
            </div>

            <div class="flow-inline-scroll">
                <div class="flow-inline-track" style="--steps-count: {{ count($checkupFlow) }}" aria-label="Medical Checkup 11-step interactive workflow">
                    <div class="flow-inline-rail" aria-hidden="true"><div class="flow-rail-fill"></div></div>
                    @foreach ($checkupFlow as [$stepIcon, $stepLabel, $stepDesc])
                        <button type="button" class="flow-step-item state-red" data-flow-step="{{ $loop->index }}" data-step-title="{{ $stepLabel }}" data-step-desc="{{ $stepDesc }}">
                            <span class="flow-node-circle"><i data-lucide="{{ $stepIcon }}" aria-hidden="true"></i></span>
                            <strong class="flow-step-title">{{ $stepLabel }}</strong>
                            <span class="flow-node-state">Waiting</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flow-live-caption" data-flow-caption>
                <i data-lucide="activity" aria-hidden="true"></i>
                <span>Includes Vital Signs (BP, Temp, SpO2, HR, Pulse, Pain), Blood Test (FBC, Blood Sugar, Lipid Profile), Urine Test (Kidney Function) &amp; Eye Test (Colour Blindness).</span>
            </div>
        </article>
    </div>
</section>
<section class="section-shell section-space" id="team">
    <div class="section-heading" data-reveal><div><span class="eyebrow">03 / The people behind your care</span><h2>A human connection.<br><em>At every step.</em></h2></div><p>Your consultation is assigned through the clinic queue. See your assigned doctor and room in your patient account after you are called.</p></div>
    <div class="team-grid" data-mobile-carousel="doctors">
        @foreach ([
            ['Dr. Ilyana Farah', 'left', 'Preventive Health & Checkups', 'Room 1'],
            ['Dr. Arif Hakim', 'center', 'General Practice & Family Care', 'Room 2'],
            ['Dr. Batrisya Sofea', 'right', 'Outpatient & Follow-Up Care', 'Room 3'],
        ] as [$name, $position, $spec, $room])
        <article class="doctor-card" data-reveal>
            <div class="doctor-photo doctor-photo-{{ $position }}" role="img" aria-label="{{ $name }} portrait styled from the supplied reference photograph"></div>
            <div class="doctor-caption">
                <div>
                    <span>{{ $spec }} · {{ $room }}</span>
                    <h3>{{ $name }}</h3>
                </div>
                <span class="doctor-rating-chip">5.0 ★</span>
            </div>
        </article>
        @endforeach
    </div>
    <div class="mobile-carousel-dots" data-carousel-dots="doctors" role="tablist" aria-label="Doctor cards slides">
        @foreach (['Dr. Ilyana Farah', 'Dr. Arif Hakim', 'Dr. Batrisya Sofea'] as $idx => $docName)
            <button type="button" class="{{ $idx === 0 ? 'is-active' : '' }}" role="tab" aria-selected="{{ $idx === 0 ? 'true' : 'false' }}" aria-label="View {{ $docName }}"></button>
        @endforeach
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
            <strong data-count-target="500000">500,000+</strong>
            <span>Trusted Patients &amp; Portal Users</span>
            <small>Served across outpatient &amp; screening care</small>
        </div>
        <div class="impact-stat">
            <strong>{{ $averageRating ?? '5.0' }} ★</strong>
            <span>Verified Patient Rating</span>
            <small>5.0 ★, 4.5 ★ &amp; 4.0 ★ community reviews</small>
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

    <div class="awards-grid" data-reveal data-mobile-carousel="awards">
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
    <div class="mobile-carousel-dots" data-carousel-dots="awards" role="tablist" aria-label="Clinic awards slides">
        @for ($i = 0; $i < 4; $i++)
            <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="Award slide {{ $i + 1 }}"></button>
        @endfor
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
                <div>
                    <h3>Patient Comments ({{ $feedbacks->count() }})</h3>
                    <span>English &amp; Bahasa Melayu verified patient stories</span>
                </div>
                <div class="review-filter-bar" role="group" aria-label="Filter patient reviews">
                    <button type="button" class="is-active" data-review-filter="all">All ({{ $feedbacks->count() }})</button>
                    <button type="button" data-review-filter="5.0">5.0 ★ ({{ $ratingBreakdown['5.0'] ?? 0 }})</button>
                    <button type="button" data-review-filter="4.5">4.5 ★ ({{ $ratingBreakdown['4.5'] ?? 0 }})</button>
                    <button type="button" data-review-filter="4.0">4.0 ★ ({{ $ratingBreakdown['4.0'] ?? 0 }})</button>
                    <button type="button" data-review-filter="medical_checkup">Checkup</button>
                    <button type="button" data-review-filter="outpatient">Outpatient</button>
                </div>
            </div>
            <div class="reviews-grid">
                @foreach ($feedbacks as $item)
                    @php
                        $reviewInitials = collect(explode(' ', $item->reviewer_name))->filter()->map(fn ($p) => substr($p, 0, 1))->take(2)->implode('');
                        $scoreStr = $item->formattedRating();
                    @endphp
                    <article class="review-card" data-review-rating="{{ $scoreStr }}" data-review-visit="{{ $item->visit_type }}">
                        <div class="review-card-top">
                            <div class="review-author">
                                <span class="review-avatar">{{ $reviewInitials ?: 'BC' }}</span>
                                <div>
                                    <strong>{{ $item->reviewer_name }}</strong>
                                    <small>{{ $item->visitLabel() }}@if($item->created_at) · {{ $item->created_at->format('d M Y') }}@endif</small>
                                </div>
                            </div>
                            <span class="review-rating-pill" aria-label="{{ $scoreStr }} out of 5 stars">
                                <span class="review-stars">{{ $item->starIcons() }}</span>
                                <strong>{{ $scoreStr }}</strong>
                            </span>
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
                            <option value="5.0" @selected((float) old('rating', 5.0) === 5.0)>5.0 ★★★★★ (Excellent)</option>
                            <option value="4.5" @selected((float) old('rating') === 4.5)>4.5 ★★★★⯨ (Great)</option>
                            <option value="4.0" @selected((float) old('rating') === 4.0)>4.0 ★★★★☆ (Very Good)</option>
                            <option value="3.5" @selected((float) old('rating') === 3.5)>3.5 ★★★⯨☆ (Good)</option>
                            <option value="3.0" @selected((float) old('rating') === 3.0)>3.0 ★★★☆☆ (Fair)</option>
                            <option value="2.0" @selected((float) old('rating') === 2.0)>2.0 ★★☆☆☆</option>
                            <option value="1.0" @selected((float) old('rating') === 1.0)>1.0 ★☆☆☆☆</option>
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

<section class="pinned-scroll-section" id="care-horizontal-showcase" data-pinned-horizontal aria-label="Blossom Clinic interactive horizontal scroll journey">
    <div class="pinned-scroll-inner section-shell">
        <div class="pinned-scroll-head">
            <div>
                <span class="eyebrow">Interactive Tour · Scroll Down or Swipe</span>
                <h2>From booking to <em>Flower-Seal report.</em></h2>
            </div>
            <div class="pinned-progress-wrap" aria-hidden="true">
                <span class="pinned-progress-label">Scroll journey</span>
                <div class="pinned-progress-bar"><span data-pinned-progress></span></div>
            </div>
        </div>
        <div class="pinned-track-viewport">
            <div class="pinned-track" data-pinned-track>
                <article class="pinned-card" data-parallax-card>
                    <span class="pinned-step-num">01</span>
                    <span class="pinned-icon"><i data-lucide="calendar-clock" aria-hidden="true"></i></span>
                    <h3>Independent 2-Hour Slots</h3>
                    <p>Seven separate 2-hour booking windows (8 AM – 10 PM). Each window accepts up to 10 patients independently.</p>
                </article>
                <article class="pinned-card" data-parallax-card>
                    <span class="pinned-step-num">02</span>
                    <span class="pinned-icon"><i data-lucide="scan-qr-code" aria-hidden="true"></i></span>
                    <h3>ESP32-CAM Live Check-In</h3>
                    <p>Flash your booking QR within your slot window. Reception camera verifies instantly and issues A001+ or B001+.</p>
                </article>
                <article class="pinned-card" data-parallax-card>
                    <span class="pinned-step-num">03</span>
                    <span class="pinned-icon"><i data-lucide="ruler" aria-hidden="true"></i></span>
                    <h3>Smart IoT Height &amp; Weight</h3>
                    <p>Ultrasonic and load-cell station syncs readings live to Supabase so phone, laptop, and doctor stay in sync.</p>
                </article>
                <article class="pinned-card" data-parallax-card>
                    <span class="pinned-step-num">04</span>
                    <span class="pinned-icon"><i data-lucide="heart-pulse" aria-hidden="true"></i></span>
                    <h3>11-Stage Screening &amp; Care</h3>
                    <p>Vital signs, blood test, urine kidney check, eye test, doctor consultation, and medication tracked cleanly.</p>
                </article>
                <article class="pinned-card" data-parallax-card>
                    <span class="pinned-step-num">05</span>
                    <span class="pinned-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
                    <h3>FPX TAC &amp; Portrait PDF</h3>
                    <p>Complete simulated FPX authorization and view or download crisp 1-page portrait Flower-Seal clinical reports.</p>
                </article>
            </div>
        </div>
    </div>
</section>

<section class="section-shell section-space clinic-gallery-section" id="clinic-gallery" data-reveal>
    <div class="section-heading" data-reveal>
        <div>
            <span class="eyebrow">06 / Inside Blossom Clinic</span>
            <h2>Explore our sanctuary.<br><em>Luxury care, every step.</em></h2>
        </div>
        <p>Swipe or drag left and right through our boutique building, QR reception, IoT sensor station, private screening suites, doctor consultations, and FPX lounge.</p>
    </div>

    @php
        $galleryCards = [
            [
                'badge' => '01 · Clinic Building',
                'title' => 'Blossom Clinic Sanctuary',
                'desc' => 'Modern soft-pink medical architecture surrounded by blooming cherry blossoms.',
                'image' => 'images/homepage/gallery-building.jpg',
                'alt' => 'Blossom Clinic luxury soft-pink exterior building framed by cherry blossoms',
                'tags' => ['Mon–Sat · 8 AM–10 PM', '7 Slots × 10 Patients'],
            ],
            [
                'badge' => '02 · QR Code Scan',
                'title' => 'Instant QR Check-In',
                'desc' => 'Flash your slot-timed booking QR at reception for fast one-time FCFS queue assignment.',
                'image' => 'images/homepage/gallery-qr-checkin.jpg',
                'alt' => 'Blossom Clinic marble reception lobby with instant QR code scan kiosk',
                'tags' => ['ESP32-CAM Scanner', 'One-Time Pass'],
            ],
            [
                'badge' => '03 · IoT Sensor Scan',
                'title' => 'Smart Height & Weight',
                'desc' => 'Calibrated reception sensors sync height, weight, and BMI live to your clinic profile.',
                'image' => 'images/homepage/gallery-iot-sensor.jpg',
                'alt' => 'Blossom Clinic smart IoT height, weight, and BMI sensor kiosk station',
                'tags' => ['HC-SR04 & Load Cell', 'Live Cloud Sync'],
            ],
            [
                'badge' => '04 · Vital Signs',
                'title' => 'Vital Signs Station',
                'desc' => 'Records temperature, blood pressure, SpO2, heart rate, pulse rate, and pain score.',
                'image' => 'images/homepage/gallery-vital-signs.jpg',
                'alt' => 'Blossom Clinic blush-pink vital signs screening suite with ECG wall monitor',
                'tags' => ['BP · Temp · SpO2', 'HR · Pulse · Pain'],
            ],
            [
                'badge' => '05 · Blood Test',
                'title' => 'Blood Test Screening',
                'desc' => 'Full Blood Count (FBC), Blood Sugar Profile, and Lipid Profile reviewed confidentially.',
                'image' => 'images/homepage/gallery-blood-test.jpg',
                'alt' => 'Blossom Clinic luxury blood test laboratory panel featuring FBC, Blood Sugar and Lipid Profile',
                'tags' => ['FBC · Sugar · Lipid', 'PDPA Private'],
            ],
            [
                'badge' => '06 · Urine Test',
                'title' => 'Urine Test Analysis',
                'desc' => 'Rapid urinalysis screening kidney function and metabolic markers under private review.',
                'image' => 'images/homepage/gallery-urine-test.jpg',
                'alt' => 'Blossom Clinic luxury urine test analysis showcase for kidney function and metabolic markers',
                'tags' => ['Kidney Function', 'Metabolic Markers'],
            ],
            [
                'badge' => '07 · Eye Test',
                'title' => 'Eye Test & Colour Vision',
                'desc' => 'Left & Right Snellen 6/6 visual acuity check paired with Ishihara colour-blindness plate.',
                'image' => 'images/homepage/gallery-eye-test.jpg',
                'alt' => 'Blossom Clinic luxury eye test showcase with Snellen 6/6 chart and Ishihara colour plate',
                'tags' => ['Snellen 6/6', 'Ishihara Plate'],
            ],
            [
                'badge' => '08 · Private Rooms',
                'title' => 'Screening & Treatment Suites',
                'desc' => 'Calm private suites designed for comfortable outpatient care and 11-stage checkups.',
                'image' => 'images/homepage/gallery-treatment-room.jpg',
                'alt' => 'Blossom Clinic private soft-pink screening and outpatient treatment room',
                'tags' => ['11-Stage Checkup', 'Quiet Sanctuary'],
            ],
            [
                'badge' => '09 · Consultation',
                'title' => 'Personal Doctor Consultation',
                'desc' => 'One-on-one care with Dr. Ilyana, Dr. Arif & Dr. Batrisya backed by live vitals.',
                'image' => 'images/homepage/gallery-consultation.jpg',
                'alt' => 'Blossom Clinic smart consultation suite with doctor speaking to patient',
                'tags' => ['3 Dedicated Rooms', 'Digital Prescription'],
            ],
            [
                'badge' => '10 · FPX Payment',
                'title' => 'FPX & Flower-Seal Receipt',
                'desc' => 'Verified 2-step FPX banking checkout with crisp 1-page printable clinical reports.',
                'image' => 'images/homepage/gallery-payment.jpg',
                'alt' => 'Blossom Clinic concierge payment desk with verified FPX checkout and receipt folder',
                'tags' => ['6-Digit Gmail TAC', 'Official Seal PDF'],
            ],
        ];
    @endphp

    <div class="clinic-gallery-shell" data-clinic-gallery>
        <div class="clinic-gallery-aura" aria-hidden="true"></div>

        <button type="button" class="clinic-gallery-arrow is-prev" data-gallery-prev aria-label="Previous clinic photo">
            <i data-lucide="chevron-left" aria-hidden="true"></i>
        </button>

        <div class="clinic-gallery-viewport" data-gallery-viewport>
            <div class="clinic-gallery-track" data-gallery-track>
                @foreach ($galleryCards as $card)
                    <article class="clinic-gallery-card" data-gallery-card data-gallery-index="{{ $loop->index }}">
                        <div class="clinic-gallery-frame">
                            <div class="clinic-gallery-media">
                                <img src="{{ asset($card['image']) }}?v={{ file_exists(public_path($card['image'])) ? filemtime(public_path($card['image'])) : '1' }}" alt="{{ $card['alt'] }}" loading="lazy" draggable="false">
                                <span class="clinic-gallery-badge">{{ $card['badge'] }}</span>
                            </div>
                            <div class="clinic-gallery-body">
                                <h3>{{ $card['title'] }}</h3>
                                <p>{{ $card['desc'] }}</p>
                                <div class="clinic-gallery-tags">
                                    @foreach ($card['tags'] as $tag)
                                        <span>{{ $tag }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        <button type="button" class="clinic-gallery-arrow is-next" data-gallery-next aria-label="Next clinic photo">
            <i data-lucide="chevron-right" aria-hidden="true"></i>
        </button>

        <div class="clinic-gallery-nav">
            <div class="clinic-gallery-dots" role="tablist" aria-label="Clinic gallery slides">
                @foreach ($galleryCards as $card)
                    <button type="button" class="clinic-gallery-dot {{ $loop->first ? 'is-active' : '' }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-gallery-dot="{{ $loop->index }}" aria-label="View {{ $card['title'] }}"></button>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="section-shell section-space" id="visit">
    <div class="section-heading" data-reveal><div><span class="eyebrow">07 / Find us</span><h2>Your next visit<br><em>starts here.</em></h2></div><p>Clinic contact details and live Google Maps integrated seamlessly inside one card so you can navigate straight to reception.</p></div>

    <div class="unified-location-card" data-reveal>
        <div class="unified-location-info">
            <span class="eyebrow">Visit &amp; Contact</span>
            <h3>{{ $clinicInfo['name'] }}</h3>
            <address>{{ $clinicInfo['address'] }}</address>
            <div class="location-meta-list">
                <div class="contact-row"><i data-lucide="clock-3"></i><span><strong>Opening Hours</strong><small>{{ config('clinic.hours') }} · Max 10 patients per 2-hour slot window. Closed Sunday.</small></span></div>
                <div class="contact-row"><i data-lucide="phone"></i><span><strong>Reception Hotline</strong><a href="tel:{{ preg_replace('/[^+0-9]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></span></div>
                <div class="contact-row"><i data-lucide="mail"></i><span><strong>Clinic Support</strong><small>{{ $clinicInfo['email'] }}</small></span></div>
            </div>
            <div class="button-row">
                <a class="button" href="{{ $visitUrl }}">Book a visit<i data-lucide="arrow-up-right"></i></a>
                <a class="text-link" href="{{ $directionsUrl }}" target="_blank" rel="noopener">Open in Google Maps<i data-lucide="navigation"></i></a>
            </div>
        </div>

        <div class="unified-location-map">
            <span class="map-floating-badge"><span class="live-pulse-dot"></span> Live Google Maps · {{ $clinicInfo['locality'] ?? 'Seksyen 7, Shah Alam' }}</span>
            <iframe
                src="{{ $mapEmbedUrl }}"
                title="Blossom Clinic Live Google Maps Location"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen></iframe>
        </div>
    </div>

    <div class="faq-card faq-wide-card" data-reveal>
        <div class="faq-wide-head">
            <div><span class="eyebrow">Before you arrive</span><h3>A few helpful answers.</h3></div>
            <p class="muted">Everything you need to know about 2-hour slot windows, QR deadlines, screenings &amp; FPX receipts.</p>
        </div>
        <div class="faq-columns">
            <details><summary>When can I book?<i data-lucide="plus"></i></summary><p>Book a same-day 2-hour slot during opening hours, Monday to Saturday, 8 AM–10 PM (max 10 patients per slot window).</p></details>
            <details><summary>What happens if I miss my QR check-in window?<i data-lucide="plus"></i></summary><p>Your QR code is valid strictly during your booked 2-hour slot. If missed, it expires automatically and your dashboard alerts you to pick a fresh slot.</p></details>
            <details><summary>Can I choose Outpatient vs Medical Checkup?<i data-lucide="plus"></i></summary><p>Yes! Select Outpatient (8 steps) or Medical Checkup (12 steps with BP, Urine, Eyes &amp; Colour Blindness) right in the booking dropdown.</p></details>
            <details><summary>Where can I find my invoice &amp; report?<i data-lucide="plus"></i></summary><p>After the doctor sets your consultation fee, complete FPX login + 6-digit TAC verification to download your official Blossom Clinic report.</p></details>
        </div>
    </div>
</section>
<section class="section-shell scroll-motion-stage finale-orbit-stage" id="motion-finale" data-reveal>
    <div class="finale-ambient-layer" aria-hidden="true">
        <span class="finale-aura-orb is-1"></span>
        <span class="finale-aura-orb is-2"></span>
        <svg class="orbit-petal is-op1" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(244,114,182,0.48)"/></svg>
        <svg class="orbit-petal is-op2" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(251,182,206,0.65)"/></svg>
        <svg class="orbit-petal is-op3" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(225,29,116,0.28)"/></svg>
        <svg class="orbit-petal is-op4" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(249,168,212,0.58)"/></svg>
        <svg class="orbit-petal is-op5" viewBox="0 0 28 28" fill="none"><path d="M14 2C19 5 23 11 19 20C16 24 12 24 9 20C5 11 9 5 14 2Z" fill="rgba(253,186,116,0.38)"/></svg>
    </div>

    <div class="scroll-motion-copy">
        <span class="eyebrow">Bloom With Love · Heal With Heart</span>
        <h2>Healthcare built to move<br><em>smoothly with you.</em></h2>
        <p>From your first 2-hour booking window to reception sensors, glowing checkup milestones, and Flower-Seal reports—experience clinic care reimagined.</p>

        <div class="finale-ecg-ribbon" aria-hidden="true">
            <svg class="ecg-wave-svg" viewBox="0 0 600 72" fill="none">
                <path data-ecg-path d="M0 38 H115 L134 38 L148 16 L165 60 L182 8 L200 54 L214 38 H335 L354 38 L368 18 L385 56 L402 10 L418 52 L432 38 H600" stroke="#d41c6b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <div class="motion-readiness-pills">
            <span><i data-lucide="calendar-check" aria-hidden="true"></i> Mon – Sat · 8 AM – 10 PM</span>
            <span><i data-lucide="sparkles" aria-hidden="true"></i> Google &amp; Gmail Ready</span>
            <span><i data-lucide="shield-check" aria-hidden="true"></i> 500,000+ Trusted Visits</span>
        </div>

        <div class="button-row" style="margin-top:24px;">
            <a class="button" href="{{ $visitUrl }}">Book Your Slot Now <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
            <a class="finale-outline-btn" href="{{ auth()->check() ? route($dashboardRoute) : route('login') }}">{{ auth()->check() ? 'Open My Portal' : 'Sign In to Portal' }}</a>
        </div>
    </div>

    <div class="scroll-motion-visual finale-orbit-visual" data-orbit-stage aria-hidden="true">
        <div class="orbit-hub">
            <span class="orbit-pulse-ring is-r1"></span>
            <span class="orbit-pulse-ring is-r2"></span>
            <div class="orbit-ring is-outer">
                <span class="orbit-dot is-d1"></span>
                <span class="orbit-dot is-d2"></span>
            </div>
            <div class="orbit-ring is-inner">
                <span class="orbit-dot is-d3"></span>
            </div>
            <div class="orbit-core">
                <img class="blossom-emblem" src="{{ asset('images/blossom-logo-mark.png') }}" alt="" width="52" height="52">
                <strong>Blossom Smart</strong>
                <span class="orbit-live-tag"><span class="live-pulse-dot"></span> LIVE SYNC</span>
            </div>
        </div>

        <div class="finale-orbit-cards">
            <div class="motion-floating-card is-orbit-1" data-float-item data-parallax-layer="-0.2">
                <span class="motion-chip-dot is-green"></span>
                <div><strong>QR Queue Verified ✓</strong><small>A001 · Instant FCFS</small></div>
            </div>
            <div class="motion-floating-card is-orbit-2" data-float-item data-parallax-layer="0.22">
                <span class="motion-chip-dot is-yellow"></span>
                <div>
                    <strong>ESP32 IoT Vitals</strong>
                    <small>168.4 cm · 36.6 °C</small>
                </div>
                <span class="mini-signal-bars"><span></span><span></span><span></span><span></span></span>
            </div>
            <div class="motion-floating-card is-orbit-3" data-float-item data-parallax-layer="-0.16">
                <span class="motion-chip-dot is-pink"></span>
                <div class="orbit-card-grow">
                    <strong>11-Stage Checkup</strong>
                    <small>BP · Blood · Urine · Eyes</small>
                    <span class="mini-progress-bar"><span></span></span>
                </div>
            </div>
            <div class="motion-floating-card is-orbit-4" data-float-item data-parallax-layer="0.18">
                <span class="motion-chip-dot is-emerald"></span>
                <div><strong>Flower-Seal Report</strong><small>FPX TAC · PDPA Safe</small></div>
            </div>
        </div>
    </div>
</section>
</main>
<footer class="site-footer"><div class="footer-top"><a class="brand" href="{{ route('home') }}"><img class="blossom-emblem is-on-dark" src="{{ asset('images/blossom-logo-mark.png') }}" alt="" width="44" height="44"><span>BlossomClinic<small>Bloom with love. Heal with heart.</small></span></a><div><h3>Explore</h3><a href="#care">Our care</a><a href="#team">Our team</a><a href="#journey">Your visit</a></div><div><h3>Your account</h3><a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Create account</a><a href="{{ $visitUrl }}">Book an appointment</a></div><div><h3>Visit Blossom</h3><p>{{ $clinicInfo['address'] }}</p><a href="tel:{{ preg_replace('/[^+0-9]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></div></div><div class="footer-bottom"><span>© {{ date('Y') }} {{ $clinicInfo['name'] }}</span><span>For urgent medical concerns, seek urgent medical care.</span><a href="#main">Back to top ↑</a></div></footer>
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-mobile-carousel]').forEach((track) => {
        const key = track.getAttribute('data-mobile-carousel');
        const dotsWrap = document.querySelector(`[data-carousel-dots="${key}"]`);
        if (!dotsWrap) return;
        const dots = [...dotsWrap.querySelectorAll('button')];
        const slides = [...track.children].filter((el) => el.nodeType === 1);
        const setActive = (index) => {
            dots.forEach((dot, i) => {
                const active = i === index;
                dot.classList.toggle('is-active', active);
                dot.setAttribute('aria-selected', String(active));
            });
        };
        dots.forEach((dot, idx) => {
            dot.addEventListener('click', () => {
                const target = slides[idx];
                if (!target) return;
                const left = Math.max(0, target.offsetLeft - track.offsetLeft - (track.clientWidth - target.clientWidth) / 2);
                track.scrollTo({ left, behavior: 'smooth' });
                setActive(idx);
            });
        });
        let ticking = false;
        track.addEventListener('scroll', () => {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(() => {
                const center = track.scrollLeft + track.clientWidth / 2;
                let closest = 0;
                let bestDist = Infinity;
                slides.forEach((slide, idx) => {
                    const slideCenter = (slide.offsetLeft - track.offsetLeft) + slide.clientWidth / 2;
                    const dist = Math.abs(slideCenter - center);
                    if (dist < bestDist) {
                        bestDist = dist;
                        closest = idx;
                    }
                });
                setActive(closest);
                ticking = false;
            });
        }, { passive: true });
    });
});
</script>
</body>
</html>
