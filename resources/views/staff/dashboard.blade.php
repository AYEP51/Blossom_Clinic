<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clinic Pre-Check Symptom · Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/staff-station.css') }}?v={{ filemtime(public_path('css/staff-station.css')) }}">
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script src="{{ asset('js/staff-station.js') }}?v={{ filemtime(public_path('js/staff-station.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}"><link rel="stylesheet" href="{{ asset('css/blossom-loading.css') }}"><script src="{{ asset('js/blossom-ui.js') }}" defer></script>
</head>
<body class="clinic-station" data-status-url="{{ route('staff.station.status') }}" data-activate-url="{{ route('staff.station.activate') }}" data-resume-url="{{ route('staff.station.resume') }}" data-reset-url="{{ route('staff.station.reset') }}" data-camera-start-url="{{ route('staff.station.camera.start') }}" data-camera-stop-url="{{ route('staff.station.camera.stop') }}">
    <header class="station-header">
        <div class="brand"><span class="flower">✿</span><div><strong>Blossom Clinic</strong><small>Staff · IoT station</small></div></div>
        <div class="header-actions"><span class="live-dot">Live station</span><a href="{{ route('staff.profile') }}" class="staff-profile-link">@if(auth()->user()->avatar)<img src="{{ asset(auth()->user()->avatar) }}" alt="">@endif {{ auth()->user()->name }}</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><i data-lucide="log-out"></i> Log out</button></form></div>
    </header>
    <main>
        <section class="intro"><span class="eyebrow">RECEPTION WORKSPACE</span><h1>Scan. Measure. Care.</h1><p>Show the patient’s booking QR to the ESP32-CAM. After check-in, clear the measuring surface briefly, then position the patient or test object under the sensor.</p></section>
        <section class="station-grid">
            <article class="card camera-card">
                <div class="card-heading"><div><span class="eyebrow">01 · CAMERA</span><h2>Live QR scanner</h2></div><span class="badge" id="camera-status">Connecting…</span></div>
                <div class="camera-actions"><button id="camera-toggle" type="button" data-preview-url="{{ $cameraUrl }}" @disabled(! $cameraUrl)><i data-lucide="video"></i> <span id="camera-label">Show live camera</span></button><span id="scan-status">Connecting to camera…</span></div>
                <div class="camera-frame" id="camera-frame">
                    <img id="camera-stream" alt="Live ESP32-CAM clinic view" hidden>
                    <div id="camera-idle" class="camera-idle" hidden><i aria-hidden="true">✿</i><strong>Waiting for a Blossom Clinic QR</strong><small>The camera scans locally while this preview rests.</small></div>
                    <div id="camera-placeholder" class="camera-placeholder"><span>⌁</span><strong>Camera preview</strong><small>{{ $cameraUrl ? 'Press Start camera to open the live view and scan a booking QR.' : 'Set IOT_CAMERA_PREVIEW_URL in the clinic .env file.' }}</small></div>
                    <div id="scan-corners" class="scan-corners" aria-hidden="true" hidden></div>
                </div>
                <p class="hint" id="sync-status" role="status">The queue number appears when check-in is saved.</p>
                <p class="hint">Keep the entire QR visible in the video. If it fills the view, move the phone farther from the camera lens.</p>
            </article>
            <div class="station-side">
                <article class="card patient-card"><div class="card-heading"><div><span class="eyebrow">02 · CHECK-IN</span><h2>Current patient</h2></div><span class="badge" id="station-status">Ready</span></div>
                    <div class="queue-overview"><div><small>NOW SERVING</small><strong id="now-serving">—</strong></div><div><small>LATEST ISSUED</small><strong id="latest-queue">—</strong></div></div>
                    <div id="patient-details" hidden><strong id="patient-name" class="patient-name"></strong><div class="detail-row"><span>Patient queue number</span><b id="queue-number"></b></div><div class="detail-row"><span>Visit ID</span><b id="appointment-id"></b></div></div>
                    <div id="patient-empty" class="empty">Waiting for a booking QR scan.</div>
                </article>
                <article class="card sensor-card"><div class="card-heading"><div><span class="eyebrow">03 · MEASUREMENTS</span><h2>Height, weight & BMI</h2></div><span class="badge" id="sensor-status">Connecting…</span></div>
                    <div class="measure-grid"><div><small id="height-label">HEIGHT</small><strong id="height">—</strong><span>cm</span></div><div><small>WEIGHT</small><strong id="weight">—</strong><span>kg</span></div><div><small>BMI</small><strong id="bmi">—</strong><span>kg/m²</span></div></div>
                    <div class="sensor-readiness"><span id="height-ready">HC-SR04: checking…</span><span id="weight-ready">HX711: checking…</span></div>
                    <p class="measurement-stage" id="measurement-stage" role="status">Scan a booking QR to begin.</p>
                    <p class="hint"><span id="live-height-label">Live height</span>: <strong id="live-height">—</strong> cm · Weight: <strong id="live-weight">—</strong> kg</p>
                    <p class="hint" id="measurement-help">After a QR scan, press Activate sensors.</p>
                    <div class="actions"><button id="activate-sensors" type="button" disabled><i data-lucide="ruler"></i> <span id="activate-label">Activate sensors</span></button><button id="reset-station" class="secondary" type="button"><i data-lucide="rotate-ccw"></i> Next patient / reset</button></div>
                </article>
            </div>
        </section>
        <section class="card arrivals-card"><div class="card-heading"><div><span class="eyebrow">TODAY · ALL BOOKINGS</span><h2>QR & sensor progress</h2></div><span class="badge" id="arrival-count">0 visits</span></div>
            <div class="arrivals-table-wrap"><table class="arrivals-table"><thead><tr><th>Slot</th><th>Patient</th><th>Queue</th><th>Scanned</th><th>QR</th><th>Sensor</th><th>Height</th><th>Weight</th><th>BMI</th><th>Action</th></tr></thead><tbody id="today-arrivals"><tr><td colspan="10">No bookings today.</td></tr></tbody></table></div>
        </section>
        <div id="station-message" class="message" role="status" aria-live="polite">Connecting to the clinic station…</div>
    </main>
</body>
</html>
