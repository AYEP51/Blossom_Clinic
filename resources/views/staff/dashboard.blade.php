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
<body class="clinic-station" data-status-url="{{ route('staff.station.status') }}" data-activate-url="{{ route('staff.station.activate') }}" data-resume-url="{{ route('staff.station.resume') }}" data-select-url="{{ route('staff.station.select') }}" data-screening-base-url="{{ url('/staff/appointments') }}" data-reset-url="{{ route('staff.station.reset') }}" data-camera-start-url="{{ route('staff.station.camera.start') }}" data-camera-stop-url="{{ route('staff.station.camera.stop') }}">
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
                    <div id="patient-details" hidden><strong id="patient-name" class="patient-name"></strong><div class="detail-row"><span>Visit type</span><span id="patient-service-type" class="visit-type-pill">Outpatient</span></div><div class="detail-row"><span>Slot window</span><b id="patient-slot">—</b></div><div class="detail-row"><span>Patient queue number</span><b id="queue-number"></b></div><div class="detail-row"><span>Visit ID</span><b id="appointment-id"></b></div></div>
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
        <section class="card screening-card" id="screening-card">
            <div class="card-heading">
                <div><span class="eyebrow">04 · ORDERED CLINICAL SCREENING</span><h2>Temperature &amp; Checkup Station</h2></div>
                <span class="badge" id="screening-progress-badge">Select or scan a patient</span>
            </div>
            <div class="screening-stepper" id="screening-stepper"></div>
            <p class="hint" id="screening-guidance">Scan a patient QR or click <strong>Screen</strong> in Today's bookings below to record temperature (and full medical checkup steps when applicable).</p>

            <div id="screening-forms-wrap" hidden>
                <div class="screening-grid">
                    <form class="screening-step-box" id="form-temperature" data-step="temperature">
                        <div class="screening-step-head">
                            <strong>Step 3 · Temperature (°C)</strong>
                            <span class="badge" id="badge-temperature">Pending</span>
                        </div>
                        <div class="screening-fields">
                            <div>
                                <label for="input-temperature-c">Body Temperature (°C)</label>
                                <input id="input-temperature-c" name="temperature_c" type="number" step="0.1" min="30" max="45" placeholder="e.g. 36.8" required>
                            </div>
                            <button class="screening-done-btn" type="submit">Done · Save Temperature</button>
                        </div>
                    </form>

                    <div id="outpatient-handoff-box" class="screening-step-box" hidden>
                        <div class="screening-step-head">
                            <strong>Outpatient Reception Complete</strong>
                            <span class="badge">Doctor Next</span>
                        </div>
                        <p class="hint">Outpatient visits finish at QR Check-In, Height &amp; Weight, and Temperature. After saving Temperature, the doctor handles Consultation, Payment, and Medicine.</p>
                    </div>
                </div>

                <div id="checkup-screening-panel" hidden style="margin-top:1rem;">
                    <div class="screening-grid">
                        <form class="screening-step-box" id="form-blood-pressure" data-step="blood_pressure">
                            <div class="screening-step-head">
                                <strong>Step 4 · Blood Pressure</strong>
                                <span class="badge" id="badge-blood-pressure">Pending</span>
                            </div>
                            <div class="screening-fields">
                                <div class="screening-row-2">
                                    <div>
                                        <label for="input-bp-sys">Systolic (mmHg)</label>
                                        <input id="input-bp-sys" name="blood_pressure_systolic" type="number" min="50" max="260" placeholder="120" required>
                                    </div>
                                    <div>
                                        <label for="input-bp-dia">Diastolic (mmHg)</label>
                                        <input id="input-bp-dia" name="blood_pressure_diastolic" type="number" min="30" max="180" placeholder="80" required>
                                    </div>
                                </div>
                                <div>
                                    <label for="input-pulse-bpm">Pulse (bpm, optional)</label>
                                    <input id="input-pulse-bpm" name="pulse_bpm" type="number" min="30" max="220" placeholder="74">
                                </div>
                                <button class="screening-done-btn" type="submit">Done · Save Blood Pressure</button>
                            </div>
                        </form>

                        <form class="screening-step-box" id="form-urine-test" data-step="urine_test">
                            <div class="screening-step-head">
                                <strong>Step 5 · Urine Test</strong>
                                <span class="badge" id="badge-urine-test">Pending</span>
                            </div>
                            <div class="screening-fields">
                                <div>
                                    <label for="input-urine-result">Urine Test Result</label>
                                    <select id="input-urine-result" name="urine_test_result" required>
                                        <option value="">Select result…</option>
                                        <option value="Normal">Normal</option>
                                        <option value="Trace Protein">Trace Protein</option>
                                        <option value="Glucose Detected">Glucose Detected</option>
                                        <option value="Abnormal · Doctor Review">Abnormal · Doctor Review</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="input-urine-notes">Clinical Notes (optional)</label>
                                    <input id="input-urine-notes" name="urine_test_notes" type="text" placeholder="Press Enter or Done to save">
                                </div>
                                <button class="screening-done-btn" type="submit">Done · Save Urine Test</button>
                            </div>
                        </form>

                        <form class="screening-step-box" id="form-eyes-test" data-step="eyes_test">
                            <div class="screening-step-head">
                                <strong>Step 6 · Eyes Test</strong>
                                <span class="badge" id="badge-eyes-test">Pending</span>
                            </div>
                            <div class="screening-fields">
                                <div class="screening-row-2">
                                    <div>
                                        <label for="input-eyes-left">Left Eye</label>
                                        <input id="input-eyes-left" name="eyes_test_left" type="text" placeholder="6/6" required>
                                    </div>
                                    <div>
                                        <label for="input-eyes-right">Right Eye</label>
                                        <input id="input-eyes-right" name="eyes_test_right" type="text" placeholder="6/6" required>
                                    </div>
                                </div>
                                <div>
                                    <label for="input-eyes-notes">Notes (optional)</label>
                                    <input id="input-eyes-notes" name="eyes_test_notes" type="text" placeholder="Visual acuity remarks">
                                </div>
                                <button class="screening-done-btn" type="submit">Done · Save Eyes Test</button>
                            </div>
                        </form>

                        <form class="screening-step-box" id="form-colour-blindness" data-step="colour_blindness">
                            <div class="screening-step-head">
                                <strong>Step 7 · Colour Blindness</strong>
                                <span class="badge" id="badge-colour-blindness">Pending</span>
                            </div>
                            <div class="screening-fields">
                                <div>
                                    <label for="input-colour-result">Ishihara / Colour Vision Result</label>
                                    <select id="input-colour-result" name="colour_blindness_result" required>
                                        <option value="">Select result…</option>
                                        <option value="Normal Trichromatic">Normal Trichromatic</option>
                                        <option value="Red-Green Deficiency">Red-Green Deficiency</option>
                                        <option value="Total Colour Deficiency">Total Colour Deficiency</option>
                                        <option value="Needs Specialist Review">Needs Specialist Review</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="input-colour-notes">Notes (optional)</label>
                                    <input id="input-colour-notes" name="colour_blindness_notes" type="text" placeholder="Press Enter or Done to save">
                                </div>
                                <button class="screening-done-btn" type="submit">Done · Save Colour Blindness</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="card arrivals-card"><div class="card-heading"><div><span class="eyebrow">TODAY · ALL BOOKINGS</span><h2>Ordered queue, QR, sensor &amp; screening progress</h2></div><span class="badge" id="arrival-count">0 visits</span></div>
            <div class="arrivals-table-wrap"><table class="arrivals-table"><thead><tr><th>Slot</th><th>Visit Type</th><th>Patient</th><th>Queue</th><th>Scanned</th><th>QR</th><th>Sensor</th><th>Height</th><th>Weight</th><th>BMI</th><th>Screening</th><th>Action</th></tr></thead><tbody id="today-arrivals"><tr><td colspan="12">No bookings today.</td></tr></tbody></table></div>
        </section>
        <div id="station-message" class="message" role="status" aria-live="polite">Connecting to the clinic station…</div>
    </main>
</body>
</html>
