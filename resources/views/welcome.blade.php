<!doctype html>
@php($clinicFilmAvailable = is_file(public_path('videos/blossom-clinic-cinematic.mp4')))
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f8f5">
    <meta name="description" content="Thoughtful, connected care at Blossom Clinic. Book a visit, follow your queue, and stay close to your care team.">
    <title>{{ $clinicInfo['name'] }} · Bloom with love, Heal with heart</title>
    <script>try { if (localStorage.getItem('blossom-theme') === 'dark') document.documentElement.dataset.theme = 'dark'; } catch (_) {}</script>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <link rel="stylesheet" href="{{ asset('css/blossom-experience.css') }}">
    @vite('resources/js/blossom-experience.js')
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js" defer></script>
    <script src="{{ asset('js/blossom-ui.js') }}" defer></script>
</head>
<body class="marketing-page">
    <a class="skip-to-content" href="#main-content">Skip to content</a>

    <header class="public-header" data-public-header>
        <div class="public-nav-wrap">
            <a class="public-brand" href="{{ route('home') }}" aria-label="{{ $clinicInfo['name'] }} home">
                <img src="{{ asset('images/blossom-logo.svg') }}" alt="">
                <span><strong>{{ $clinicInfo['name'] }}</strong><small>Bloom with love, Heal with heart</small></span>
            </a>

            @auth
                @php($dashboardRoute = match (auth()->user()->role) { 'admin' => 'admin.dashboard', 'doctor' => 'doctor.dashboard', default => 'patient.dashboard' })
                <div class="public-auth-actions">
                    <a class="public-signup" href="{{ route($dashboardRoute) }}">My dashboard <i data-lucide="arrow-up-right"></i></a>
                    <button class="utility-button theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch theme"><i data-lucide="moon"></i><span>Dark mode</span></button>
                </div>
            @else
                <button class="public-menu-toggle" type="button" aria-expanded="false" aria-controls="public-navigation" aria-label="Open navigation" data-menu-toggle>
                    <i data-lucide="menu"></i>
                </button>

                <nav class="public-navigation" id="public-navigation" aria-label="Main navigation" data-menu>
                    <a href="#care">Our care</a>
                    <a href="#journey">Your visit</a>
                    <a href="#about">About us</a>
                    <a href="#visit">Find us</a>
                    <div class="public-nav-actions">
                        <a class="public-login" href="{{ route('login') }}">Sign in</a>
                        <a class="public-signup" href="{{ route('register') }}">Create account <i data-lucide="arrow-up-right"></i></a>
                        <button class="utility-button theme-toggle" type="button" data-theme-toggle aria-pressed="false" aria-label="Switch to dark mode" title="Switch theme"><i data-lucide="moon"></i><span>Dark mode</span></button>
                    </div>
                </nav>
            @endauth
        </div>
    </header>

    <main id="main-content">
        <section class="public-hero" id="about">
            <div class="public-hero-glow" aria-hidden="true"></div>
            <div class="public-hero-content">
                <div class="public-hero-copy" data-hero-copy>
                    <span class="public-kicker"><span></span> Thoughtful care, beautifully connected</span>
                    <h1>Care that feels<br><em>in full bloom.</em></h1>
                    <p>From your first booking to your final follow-up, feel seen, informed, and cared for at Blossom Clinic.</p>
                    <div class="public-hero-actions">
                        <a class="public-button light" href="{{ route('register') }}" data-magnetic>Plan your visit <i data-lucide="arrow-up-right"></i></a>
                        <a class="public-text-link" href="#care">Explore our care <i data-lucide="arrow-down"></i></a>
                    </div>
                    <div class="public-hero-note"><i data-lucide="heart-handshake"></i><span>Bloom with love, heal with heart</span></div>
                </div>
                <div class="public-hero-art" data-blossom-scene role="img" aria-label="A gently opening three-dimensional pink blossom, created for Blossom Clinic">
                    <div class="hero-art-halo" aria-hidden="true"></div>
                    <canvas class="blossom-3d-canvas" data-blossom-canvas aria-hidden="true"></canvas>
                    <svg class="blossom-3d-fallback" viewBox="0 0 500 500" aria-hidden="true">
                        <defs>
                            <radialGradient id="petal-shade"><stop stop-color="#fff5f8"/><stop offset=".58" stop-color="#edabc2"/><stop offset="1" stop-color="#c86b91"/></radialGradient>
                            <radialGradient id="flower-center"><stop stop-color="#fff1cb"/><stop offset="1" stop-color="#bd8950"/></radialGradient>
                        </defs>
                        <g transform="translate(250 250)" fill="url(#petal-shade)" stroke="#d987a5" stroke-opacity=".48" stroke-width="1.5">
                            <path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(0)"/><path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(36)"/>
                            <path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(72)"/><path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(108)"/>
                            <path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(144)"/><path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(180)"/>
                            <path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(216)"/><path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(252)"/>
                            <path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(288)"/><path d="M0 4 C-43 -24 -59 -91 0 -158 C59 -91 43 -24 0 4" transform="rotate(324)"/>
                        </g>
                        <circle cx="250" cy="250" r="34" fill="url(#flower-center)"/>
                        <circle cx="250" cy="250" r="8" fill="#fff8e6"/>
                        <path d="M250 296 C228 275 190 250 190 220 C190 190 223 181 250 208 C277 181 310 190 310 220 C310 250 272 275 250 296Z" fill="#c95f88" stroke="#fff1f6" stroke-width="4"/>
                        <path d="M233 211 C238 203 246 200 254 202" fill="none" stroke="#ffe7f0" stroke-linecap="round" stroke-width="5" opacity=".8"/>
                    </svg>
                    <div class="hero-art-orbit hero-art-orbit-one" aria-hidden="true"></div>
                    <div class="hero-art-orbit hero-art-orbit-two" aria-hidden="true"></div>
                    <div class="hero-art-card hero-art-card-care"><span class="hero-art-card-icon"><i data-lucide="heart-pulse"></i></span><span><small>Care, connected</small><strong>Every step with you</strong></span></div>
                    <div class="hero-art-card hero-art-card-time"><i data-lucide="clock-3"></i><span>More clarity<br><strong>less waiting</strong></span></div>
                    <span class="hero-art-stamp" aria-hidden="true">BLOOM<br><i>WITH LOVE</i></span>
                </div>
            </div>
            <div class="public-hero-side-note"><span>01</span><span></span><small>Wellness, with warmth</small></div>
            <a class="public-scroll-cue" href="#welcome" aria-label="Scroll to discover"><span></span> Discover Blossom</a>
        </section>

        <section class="welcome-intro public-section" id="welcome">
            <div class="public-section-index" data-reveal><span>01 / OUR PROMISE</span><i data-lucide="flower-2"></i></div>
            <div class="welcome-intro-copy" data-reveal>
                <p class="public-eyebrow">Care that makes room for you</p>
                <h2>A little more considered.<br><em>A lot more connected.</em></h2>
                <p>Good care starts with listening. Our team brings together thoughtful consultations, clear next steps, and simple digital tools that help your visit feel easier from beginning to end.</p>
                <a class="public-inline-link" href="#journey">See how your visit flows <i data-lucide="arrow-right"></i></a>
            </div>
            <div class="welcome-intro-aside" data-reveal>
                <div class="intro-mark"><i data-lucide="sparkles"></i></div>
                <p>Time for the conversation.<br><strong>Clarity for the next step.</strong></p>
                <span>{{ $clinicInfo['hours'] }}</span>
            </div>
        </section>

        <section class="public-care-section public-section" id="care">
            <div class="public-section-heading" data-reveal>
                <div><p class="public-eyebrow">Care, close to home</p><h2>Support for the<br><em>moments that matter.</em></h2></div>
                <p>Practical, personal care with clear information at every stage of your visit.</p>
            </div>
            <div class="public-care-grid">
                @foreach ($services as $index => $service)
                    <article class="public-care-card" data-reveal style="--card-delay: {{ $index * 90 }}ms">
                        <div class="public-care-card-top"><span>0{{ $index + 1 }}</span><i data-lucide="{{ $service['icon'] }}"></i></div>
                        <h3>{{ $service['name'] }}</h3>
                        <p>{{ $service['description'] }}</p>
                        <span class="public-care-duration"><i data-lucide="clock-3"></i> {{ $service['duration'] }}</span>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="public-journey-section" id="journey">
            <div class="public-journey-inner public-section">
                <div class="public-section-heading journey-heading" data-reveal>
                    <div><p class="public-eyebrow">A visit with a clear rhythm</p><h2>Know where you are.<br><em>Feel good about what's next.</em></h2></div>
                    <p>Your patient dashboard keeps your booking pass, queue position, and visit checkpoints together in one place.</p>
                </div>
                <div class="public-journey-rail" data-reveal>
                    <div class="public-journey-line"><span data-journey-progress></span></div>
                    <article><span class="public-journey-icon"><i data-lucide="calendar-check-2"></i></span><small>01</small><h3>Book with ease</h3><p>Choose your visit and share a short symptom pre-check.</p></article>
                    <article><span class="public-journey-icon"><i data-lucide="scan-line"></i></span><small>02</small><h3>Arrive with confidence</h3><p>Show your saved booking QR at the clinic for check-in.</p></article>
                    <article><span class="public-journey-icon"><i data-lucide="stethoscope"></i></span><small>03</small><h3>Follow your queue</h3><p>See your current stage and an estimate that follows the clinic queue.</p></article>
                    <article><span class="public-journey-icon"><i data-lucide="pill"></i></span><small>04</small><h3>Leave with a plan</h3><p>Review your consultation notes and medicine details in your account.</p></article>
                </div>
                <div class="public-journey-cta" data-reveal><span><i data-lucide="shield-check"></i> Your bookings stay in your patient account.</span><a href="{{ route('login') }}">View patient sign-in <i data-lucide="arrow-up-right"></i></a></div>
            </div>
        </section>

        <section class="public-film-section public-section" id="film">
            <div class="public-film-copy" data-reveal>
                <p class="public-eyebrow">A glimpse of a gentler visit</p>
                <h2>Spaces that help<br><em>you feel at ease.</em></h2>
                <p>Take a moment to explore Blossom Clinic's welcoming spaces. Clinic services, location, and visiting details are shown below.</p>
                @if ($clinicFilmAvailable)
                    <button class="public-button dark" type="button" data-video-open><i data-lucide="play"></i> Play clinic film</button>
                    <small class="public-media-credit">A Blossom Clinic film.</small>
                @else
                    <p class="clinic-film-status"><i data-lucide="film"></i> Our cinematic clinic film is being prepared.</p>
                @endif
            </div>
            <div class="public-film-frame" data-reveal>
                <img src="{{ asset('images/clinic-reception-bg.png') }}" alt="Bright modern clinic reception with waiting chairs and plants" loading="lazy">
                <div class="clinic-entrance-doors" data-clinic-entrance aria-hidden="true">
                    <span class="entrance-door entrance-door-left"><i></i><b></b></span>
                    <span class="entrance-door entrance-door-right"><i></i><b></b></span>
                    <span class="entrance-door-frame"></span>
                    <span class="entrance-door-welcome"><i data-lucide="flower-2"></i><b>WELCOME</b><small>Blossom Clinic</small></span>
                    <span class="entrance-door-threshold"></span>
                </div>
                @if ($clinicFilmAvailable)
                    <button class="public-film-play" type="button" data-video-open aria-label="Play Blossom Clinic film"><i data-lucide="play"></i></button>
                @endif
                <span class="film-frame-caption"><i data-lucide="video"></i> Blossom Clinic · A welcoming place to begin</span>
            </div>
        </section>

        <section class="public-visit-section" id="visit">
            <div class="public-section visit-inner">
                <div class="visit-copy" data-reveal>
                    <p class="public-eyebrow">Your neighbourhood clinic</p>
                    <h2>We look forward<br><em>to welcoming you.</em></h2>
                    <p>Find us in {{ $clinicInfo['locality'] }}. Call ahead if you need help planning your visit.</p>
                    <div class="visit-detail-list">
                        <div><span class="visit-detail-icon"><i data-lucide="map-pin"></i></span><span><small>Visit us</small><strong>{{ $clinicInfo['address'] }}</strong></span></div>
                        <div><span class="visit-detail-icon"><i data-lucide="phone"></i></span><span><small>Call the clinic</small><a href="tel:{{ preg_replace('/[^0-9+]/', '', $clinicInfo['phone']) }}">{{ $clinicInfo['phone'] }}</a></span></div>
                        <div><span class="visit-detail-icon"><i data-lucide="clock-3"></i></span><span><small>Opening hours</small><strong>{{ $clinicInfo['hours'] }}</strong></span></div>
                        @if(!str_ends_with($clinicInfo['email'], '.test'))
                            <div><span class="visit-detail-icon"><i data-lucide="mail"></i></span><span><small>Email</small><a href="mailto:{{ $clinicInfo['email'] }}">{{ $clinicInfo['email'] }}</a></span></div>
                        @endif
                    </div>
                    <a class="public-button light visit-directions" href="{{ $directionsUrl }}" target="_blank" rel="noopener"><i data-lucide="navigation"></i> Get directions</a>
                </div>
                <div class="visit-map-wrap" data-reveal>
                    <iframe src="{{ $mapEmbedUrl }}" title="Map showing {{ $clinicInfo['name'] }} at {{ $clinicInfo['locality'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <div class="visit-map-label"><span class="map-pulse"><i data-lucide="map-pin"></i></span><span><strong>{{ $clinicInfo['name'] }}</strong><small>{{ $clinicInfo['locality'] }}</small></span></div>
                </div>
            </div>
        </section>
    <section class="public-finale-section" data-finale>
        <div class="finale-flower" aria-hidden="true"><i data-lucide="flower-2"></i></div>
        <div class="finale-petal finale-petal-one" aria-hidden="true"></div>
        <div class="finale-petal finale-petal-two" aria-hidden="true"></div>
        <div class="finale-petal finale-petal-three" aria-hidden="true"></div>
        <div class="finale-copy" data-reveal>
            <p class="public-eyebrow">A kinder next step starts here</p>
            <h2>Let your care<br><em>begin in bloom.</em></h2>
            <p>Whenever you are ready, our team is here to help you plan your visit with clarity and care.</p>
            <a class="public-button light" href="{{ route('register') }}" data-magnetic>Plan your visit <i data-lucide="arrow-up-right"></i></a>
        </div>
    </section>
    </main>

    <div class="story-scene-stage" data-scene-stage aria-hidden="true"></div>

    <footer class="public-footer">
        <a class="public-brand" href="{{ route('home') }}"><img src="{{ asset('images/blossom-logo.svg') }}" alt=""><span><strong>{{ $clinicInfo['name'] }}</strong><small>Bloom with love, Heal with heart</small></span></a>
        <p>Thoughtful care, connected around you.</p>
        <div>
            <a href="#care">Our care</a><a href="#journey">Your visit</a>
            @auth
                @php($footerDashboardRoute = match (auth()->user()->role) { 'admin' => 'admin.dashboard', 'doctor' => 'doctor.dashboard', default => 'patient.dashboard' })
                <a href="{{ route($footerDashboardRoute) }}">My dashboard</a>
            @else
                <a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Create account</a>
            @endauth
            <a href="#visit">Find us</a>
        </div>
        <small>© {{ now()->year }} {{ $clinicInfo['name'] }}. Please contact the clinic for urgent medical concerns.</small>
    </footer>

    @if ($clinicFilmAvailable)
        <dialog class="clinic-video-dialog" data-video-dialog aria-label="Blossom Clinic film">
            <button class="clinic-video-close" type="button" aria-label="Close video" data-video-close><i data-lucide="x"></i></button>
            <video controls playsinline preload="none" poster="{{ asset('images/clinic-reception-bg.png') }}" data-clinic-video aria-label="Blossom Clinic cinematic film"></video>
            <p>A Blossom Clinic film.</p>
        </dialog>
    @endif

    <script>
        (() => {
            const header = document.querySelector('[data-public-header]');
            const menuButton = document.querySelector('[data-menu-toggle]');
            const menu = document.querySelector('[data-menu]');
            const dialog = document.querySelector('[data-video-dialog]');
            const video = document.querySelector('[data-clinic-video]');
            const videoUrl = @json(asset('videos/blossom-clinic-cinematic.mp4'));

            const refreshIcons = () => window.lucide?.createIcons();
            window.addEventListener('scroll', () => header?.classList.toggle('is-scrolled', window.scrollY > 20), { passive: true });

            menuButton?.addEventListener('click', () => {
                const isOpen = menuButton.getAttribute('aria-expanded') === 'true';
                menuButton.setAttribute('aria-expanded', String(!isOpen));
                menu?.classList.toggle('is-open', !isOpen);
                menuButton.setAttribute('aria-label', isOpen ? 'Open navigation' : 'Close navigation');
                refreshIcons();
            });

            menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
                menu.classList.remove('is-open');
                menuButton?.setAttribute('aria-expanded', 'false');
                menuButton?.setAttribute('aria-label', 'Open navigation');
            }));

            document.querySelectorAll('[data-video-open]').forEach((button) => button.addEventListener('click', async () => {
                if (!dialog?.showModal || !video) return;
                if (!video.src) video.src = videoUrl;
                dialog.showModal();
                try { await video.play(); } catch (_) { /* The user can press play if the browser blocks playback. */ }
            }));

            const closeVideo = () => {
                video?.pause();
                if (video) video.currentTime = 0;
                dialog?.close();
            };
            document.querySelector('[data-video-close]')?.addEventListener('click', closeVideo);
            dialog?.addEventListener('click', (event) => { if (event.target === dialog) closeVideo(); });
            dialog?.addEventListener('close', () => video?.pause());

            window.addEventListener('DOMContentLoaded', refreshIcons, { once: true });
        })();
    </script>
</body>
</html>
