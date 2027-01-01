<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clinic Pre-Check Symptom · Blossom Clinic</title>
    <link rel="stylesheet" href="{{ asset('css/staff-station.css') }}?v={{ filemtime(public_path('css/staff-station.css')) }}">
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script src="{{ asset('js/live-search.js') }}?v={{ filemtime(public_path('js/live-search.js')) }}" defer></script>
    <script src="{{ asset('js/staff-station.js') }}?v={{ filemtime(public_path('js/staff-station.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/blossom-portal.css') }}?v={{ filemtime(public_path('css/blossom-portal.css')) }}"><link rel="stylesheet" href="{{ asset('css/blossom-loading.css') }}"><script src="{{ asset('js/blossom-ui.js') }}?v={{ filemtime(public_path('js/blossom-ui.js')) }}" defer></script>
</head>
<body class="clinic-station" data-status-url="{{ route('staff.station.status') }}" data-camera-frame-url="{{ route('staff.station.camera.frame') }}" data-activate-url="{{ route('staff.station.activate') }}" data-resume-url="{{ route('staff.station.resume') }}" data-select-url="{{ route('staff.station.select') }}" data-screening-base-url="{{ url('/staff/appointments') }}" data-reset-url="{{ route('staff.station.reset') }}" data-camera-start-url="{{ route('staff.station.camera.start') }}" data-camera-stop-url="{{ route('staff.station.camera.stop') }}">
    <header class="station-header">
        <div class="brand"><span class="flower">✿</span><div><strong>Blossom Clinic</strong><small>Staff · IoT station</small></div></div>
        <div class="header-actions"><span class="sync-pill" id="sync-queue-badge" role="status">Supabase Synced</span><button type="button" class="sync-now-btn" id="sync-now-btn" hidden>Sync Now</button><span class="live-dot">Live station</span><details class="profile-menu"><summary class="staff-profile-link" style="cursor:pointer;list-style:none;">@if(auth()->user()->avatar)<img src="{{ asset(auth()->user()->avatar) }}" alt="">@endif {{ auth()->user()->preferredDisplayName() }}</summary><div class="dropdown-panel"><a class="dropdown-link" href="{{ route('staff.profile', ['section' => 'profile']) }}"><i data-lucide="user-round"></i> My Profile</a><a class="dropdown-link" href="{{ route('staff.profile', ['section' => 'security']) }}"><i data-lucide="shield-check"></i> Security</a><a class="dropdown-link" href="{{ route('staff.profile', ['section' => 'privacy']) }}"><i data-lucide="file-lock-2"></i> Privacy &amp; Policy</a><a class="dropdown-link" href="{{ route('staff.profile', ['section' => 'help']) }}"><i data-lucide="life-buoy"></i> Help &amp; Support</a></div></details><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><i data-lucide="log-out"></i> Log out</button></form></div>
    </header>
    <main>
        <section class="intro"><span class="eyebrow">RECEPTION &amp; SCREENING WORKSPACE</span><h1>Scan. Screen. Hand Off.</h1><p>Scan booking QR (<strong>A001+</strong> Outpatient · <strong>B001+</strong> Medical Checkup), capture IoT height &amp; weight, and complete each clinical screening session.</p></section>
        <section class="staff-kpi-strip" aria-label="Live clinic station metrics">
            <article class="staff-kpi-card kpi-glow-violet">
                <span class="staff-kpi-icon"><i data-lucide="megaphone"></i></span>
                <div class="staff-kpi-body">
                    <strong class="staff-kpi-value" id="kpi-now-serving">—</strong>
                    <span class="staff-kpi-label">Now Serving</span>
                    <small>Active doctor room</small>
                </div>
            </article>
            <article class="staff-kpi-card is-paid-glow">
                <span class="staff-kpi-icon"><i data-lucide="ticket-check"></i></span>
                <div class="staff-kpi-body">
                    <strong class="staff-kpi-value" id="kpi-latest-queue">—</strong>
                    <span class="staff-kpi-label">Latest Queue Issued</span>
                    <small>Instant QR check-in</small>
                </div>
            </article>
            <article class="staff-kpi-card kpi-glow-teal">
                <span class="staff-kpi-icon"><i data-lucide="stethoscope"></i></span>
                <div class="staff-kpi-body">
                    <strong class="staff-kpi-value" id="kpi-outpatient-count">0</strong>
                    <span class="staff-kpi-label">Outpatient (A001+)</span>
                    <small>Today's visits</small>
                </div>
            </article>
            <article class="staff-kpi-card is-pending-glow">
                <span class="staff-kpi-icon"><i data-lucide="heart-pulse"></i></span>
                <div class="staff-kpi-body">
                    <strong class="staff-kpi-value" id="kpi-checkup-count">0</strong>
                    <span class="staff-kpi-label">Medical Checkup (B001+)</span>
                    <small>Today's screenings</small>
                </div>
            </article>
        </section>
        <section class="station-grid">
            <article class="card camera-card">
                <div class="card-heading"><div><span class="eyebrow">01 · CAMERA</span><h2>Live QR scanner</h2></div><span class="badge" id="camera-status">Connecting…</span></div>
                <div class="camera-actions"><button id="camera-toggle" type="button" data-preview-url="{{ $cameraUrl }}" @disabled(! $cameraUrl && ! route('staff.station.camera.frame'))><i data-lucide="video"></i> <span id="camera-label">Show live camera</span></button><button id="sound-toggle" class="sound-toggle-btn" type="button" aria-pressed="true"><i data-lucide="volume-2"></i> <span id="sound-label">Beep On</span></button><span id="scan-status">Connecting to camera…</span></div>
                <div class="camera-frame" id="camera-frame">
                    <img id="camera-stream" alt="Live ESP32-CAM clinic view" decoding="async" hidden>
                    <canvas id="camera-canvas" class="camera-canvas" aria-label="Live ESP32-CAM video stream" hidden></canvas>
                    <div id="camera-fps-pill" class="camera-fps-pill" hidden>LIVE</div>
                    <div id="camera-reconnect-pill" class="camera-reconnect-pill" hidden>Reconnecting camera…</div>
                    <div id="camera-idle" class="camera-idle" hidden><i aria-hidden="true">✿</i><strong>Waiting for a Blossom Clinic QR</strong><small>The camera scans locally while this preview rests.</small></div>
                    <div id="camera-placeholder" class="camera-placeholder"><span>⌁</span><strong>Camera preview</strong><small>{{ $cameraUrl ? 'Press Start camera to open the live view and scan a booking QR.' : 'Set IOT_CAMERA_PREVIEW_URL in the clinic .env file.' }}</small></div>
                    <div id="scan-corners" class="scan-reticle" aria-hidden="true" hidden><span class="reticle-tl"></span><span class="reticle-tr"></span><span class="reticle-bl"></span><span class="reticle-br"></span><span class="reticle-laser"></span></div>
                </div>
                <div id="scan-toast" class="scan-toast" role="alert" aria-live="assertive" hidden></div>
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
                    <div class="measure-grid"><div><small id="height-label">HEIGHT</small><strong id="height">—</strong><span>cm</span></div><div><small>WEIGHT</small><strong id="weight">—</strong><span>kg</span></div><div id="bmi-tile"><small>BMI</small><strong id="bmi">—</strong><span>kg/m²</span><em id="bmi-category" class="bmi-pill" hidden></em></div></div>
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
                <div><span class="eyebrow">04 · VITAL SIGNS STATION</span><h2>Unified Vital Signs &amp; Screening Form</h2></div>
                <span class="badge" id="screening-progress-badge">Select or scan a patient</span>
            </div>
            <div class="screening-stepper" id="screening-stepper"></div>
            <p class="hint" id="screening-guidance">Scan a booking QR or click <strong>Screen</strong> below. Vital Signs (BP, Temp, SpO2, HR, Pulse, Pain Score) plus Blood Test, Urine Test (Kidney Function) &amp; Eye Test submit cleanly in one form.</p>

            <div id="screening-sensor-gate" class="screening-sensor-gate" hidden>
                <div class="screening-gate-copy">
                    <span class="staff-status-pill is-progress"><i data-lucide="ruler" aria-hidden="true"></i> Step 2 · Sensor Required</span>
                    <strong id="screening-gate-title">Complete Height &amp; Weight Sensor Measurement First</strong>
                    <p class="hint" id="screening-gate-desc" style="margin:2px 0 0;">Activate and complete the height &amp; weight sensor above before entering screening data.</p>
                </div>
            </div>

            <div id="screening-forms-wrap" hidden>
                <form class="screening-step-box" id="form-vital-signs" style="display:grid;gap:.65rem;">
                    <div class="screening-section-card" id="section-vital-signs" data-section-step="vital_signs">
                        <div class="screening-section-head">
                            <div class="screening-section-title">
                                <span class="screening-step-num">1</span>
                                <strong id="vital-signs-form-title">Vital Signs · Temp, BP, SpO2, HR, Pulse &amp; Pain Score</strong>
                            </div>
                            <div class="screening-section-actions">
                                <span class="badge" id="badge-vital-signs">Pending</span>
                                <button type="button" class="section-done-btn" data-step-save="vital_signs"><i data-lucide="check" aria-hidden="true"></i> <span>Done</span></button>
                            </div>
                        </div>

                        <div class="kv-table-wrap">
                            <div id="temp-primary-row">
                                <table class="kv-table">
                                    <tbody>
                                        <tr>
                                            <th><label for="input-temperature-c">Temperature (°C)</label></th>
                                            <td><input id="input-temperature-c" name="temperature_c" type="number" step="0.1" min="30" max="45" placeholder="e.g. 36.8" required></td>
                                            <th><label for="input-temperature-status">Temp Status</label></th>
                                            <td>
                                                <select id="input-temperature-status" name="temperature_status">
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                </select>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="checkup-extra-vitals" style="display:grid;gap:0;">
                                <table class="kv-table">
                                    <tbody>
                                        <tr style="border-top:1px solid #f0dae5;">
                                            <th><label for="input-spo2">SpO2 (%)</label></th>
                                            <td><input id="input-spo2" name="spo2_percent" type="number" min="50" max="100" placeholder="98"></td>
                                            <th><label for="input-pain-score">Pain Score (0–10)</label></th>
                                            <td><input id="input-pain-score" name="pain_score" type="number" min="0" max="10" placeholder="0"></td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-bp-sys">BP Systolic</label></th>
                                            <td><input id="input-bp-sys" name="blood_pressure_systolic" type="number" min="50" max="260" placeholder="120"></td>
                                            <th><label for="input-bp-dia">BP Diastolic</label></th>
                                            <td><input id="input-bp-dia" name="blood_pressure_diastolic" type="number" min="30" max="180" placeholder="80"></td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-heart-rate">Heart Rate (bpm)</label></th>
                                            <td><input id="input-heart-rate" name="heart_rate_bpm" type="number" min="30" max="220" placeholder="76"></td>
                                            <th><label for="input-pulse-bpm">Pulse Rate (bpm)</label></th>
                                            <td><input id="input-pulse-bpm" name="pulse_bpm" type="number" min="30" max="220" placeholder="74"></td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-bp-notes">Vital Signs Notes</label></th>
                                            <td><input id="input-bp-notes" name="bp_notes" type="text" placeholder="Clinical observation"></td>
                                            <th><label for="input-vital-signs-status">Vital Signs Status</label></th>
                                            <td>
                                                <select id="input-vital-signs-status" name="vital_signs_status">
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                </select>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div id="outpatient-handoff-box" hidden></div>
                        </div>
                    </div>

                    <div id="checkup-vital-signs-fields" hidden style="display:grid;gap:.65rem;">
                        <div class="screening-section-card" id="section-blood-test" data-section-step="blood_test">
                            <div class="screening-section-head">
                                <div class="screening-section-title">
                                    <span class="screening-step-num">2</span>
                                    <strong>Blood Test · FBC, Blood Sugar &amp; Lipid Profile</strong>
                                </div>
                                <div class="screening-section-actions">
                                    <span class="badge" id="badge-blood-test">Pending</span>
                                    <button type="button" class="section-done-btn" data-step-save="blood_test"><i data-lucide="check" aria-hidden="true"></i> <span>Done</span></button>
                                </div>
                            </div>
                            <div class="kv-table-wrap">
                                <table class="kv-table">
                                    <tbody>
                                        <tr>
                                            <th><label for="input-blood-fbc">FBC</label></th>
                                            <td><input id="input-blood-fbc" name="blood_fbc_result" type="text" placeholder="e.g. Normal · Hb 13.8 g/dL" required></td>
                                            <th><label for="input-blood-sugar">Sugar Profile</label></th>
                                            <td><input id="input-blood-sugar" name="blood_sugar_result" type="text" placeholder="e.g. Fasting 4.9 mmol/L" required></td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-blood-lipid">Lipid Profile</label></th>
                                            <td><input id="input-blood-lipid" name="blood_lipid_result" type="text" placeholder="e.g. Optimal · LDL 2.3" required></td>
                                            <th><label for="input-blood-test-status">Blood Status</label></th>
                                            <td>
                                                <select id="input-blood-test-status" name="blood_test_status">
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-blood-notes">Lab Remarks</label></th>
                                            <td colspan="3"><input id="input-blood-notes" name="blood_test_notes" type="text" placeholder="Fasting / lab comment"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="screening-section-card" id="section-urine-test" data-section-step="urine_test">
                            <div class="screening-section-head">
                                <div class="screening-section-title">
                                    <span class="screening-step-num">3</span>
                                    <strong>Urine Test · Kidney Function</strong>
                                </div>
                                <div class="screening-section-actions">
                                    <span class="badge" id="badge-urine-test">Pending</span>
                                    <button type="button" class="section-done-btn" data-step-save="urine_test"><i data-lucide="check" aria-hidden="true"></i> <span>Done</span></button>
                                </div>
                            </div>
                            <div class="kv-table-wrap">
                                <table class="kv-table">
                                    <tbody>
                                        <tr>
                                            <th><label for="input-urine-result">Kidney Result</label></th>
                                            <td>
                                                <select id="input-urine-result" name="urine_test_result" required>
                                                    <option value="">Select result…</option>
                                                    <option value="Normal · Kidney Function Clear">Normal · Kidney Function Clear</option>
                                                    <option value="Normal">Normal</option>
                                                    <option value="Trace Protein · Kidney Review">Trace Protein · Kidney Review</option>
                                                    <option value="Microalbumin Detected">Microalbumin Detected</option>
                                                    <option value="Glucose Detected">Glucose Detected</option>
                                                    <option value="Abnormal · Doctor Review">Abnormal · Doctor Review</option>
                                                </select>
                                            </td>
                                            <th><label for="input-urine-test-status">Urine Status</label></th>
                                            <td>
                                                <select id="input-urine-test-status" name="urine_test_status">
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-urine-notes">Kidney Notes</label></th>
                                            <td colspan="3"><input id="input-urine-notes" name="urine_test_notes" type="text" placeholder="eGFR / Dipstick remarks"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="screening-section-card" id="section-eye-test" data-section-step="eye_test">
                            <div class="screening-section-head">
                                <div class="screening-section-title">
                                    <span class="screening-step-num">4</span>
                                    <strong>Eye Test · Visual Acuity &amp; Colour Vision</strong>
                                </div>
                                <div class="screening-section-actions">
                                    <span class="badge" id="badge-eyes-test">Pending</span>
                                    <button type="button" class="section-done-btn" data-step-save="eye_test"><i data-lucide="check" aria-hidden="true"></i> <span>Done</span></button>
                                </div>
                            </div>
                            <div class="kv-table-wrap">
                                <table class="kv-table">
                                    <tbody>
                                        <tr>
                                            <th><label for="input-eyes-left">Left Eye</label></th>
                                            <td><input id="input-eyes-left" name="eyes_test_left" type="text" placeholder="6/6" required></td>
                                            <th><label for="input-eyes-right">Right Eye</label></th>
                                            <td><input id="input-eyes-right" name="eyes_test_right" type="text" placeholder="6/6" required></td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-eyes-notes">Eye Notes</label></th>
                                            <td><input id="input-eyes-notes" name="eyes_test_notes" type="text" placeholder="Visual acuity remarks"></td>
                                            <th><label for="input-eyes-test-status">Eye Status</label></th>
                                            <td>
                                                <select id="input-eyes-test-status" name="eyes_test_status">
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-colour-result">Colour Vision</label></th>
                                            <td>
                                                <select id="input-colour-result" name="colour_blindness_result" required>
                                                    <option value="">Select result…</option>
                                                    <option value="Normal Trichromatic">Normal Trichromatic</option>
                                                    <option value="Red-Green Deficiency">Red-Green Deficiency</option>
                                                    <option value="Total Colour Deficiency">Total Colour Deficiency</option>
                                                    <option value="Needs Specialist Review">Needs Specialist Review</option>
                                                </select>
                                            </td>
                                            <th><label for="input-colour-blindness-status">Colour Status</label></th>
                                            <td>
                                                <select id="input-colour-blindness-status" name="colour_blindness_status">
                                                    <option value="normal">Normal</option>
                                                    <option value="abnormal">Abnormal</option>
                                                </select>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th><label for="input-colour-notes">Colour Notes</label></th>
                                            <td colspan="3"><input id="input-colour-notes" name="colour_blindness_notes" type="text" placeholder="Optional notes"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;align-items:center;gap:.55rem;flex-wrap:wrap;">
                        <button class="btn btn-secondary screening-cancel-btn" type="button" id="cancel-vital-signs-btn"><i data-lucide="x" aria-hidden="true"></i> Cancel</button>
                        <button class="screening-done-btn" type="submit" id="save-vital-signs-btn">Save All &amp; Close</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card arrivals-card">
            <div class="card-heading">
                <div>
                    <span class="eyebrow">TODAY · SEPARATED QUEUES &amp; SESSIONS</span>
                    <h2>Outpatient (A001+) &amp; Medical Checkup (B001+)</h2>
                </div>
                <span class="badge" id="arrival-count">0 visits</span>
            </div>
            <div class="staff-slot-strip" id="staff-slot-strip" aria-label="Today's independent 2-hour slot capacities"></div>
            <div class="staff-session-strip" id="staff-session-strip" aria-label="Filter by screening session"></div>
            <div class="search-form search-bar-wide" style="margin:.45rem 0 .7rem;">
                <div class="search-input-wrap" style="flex:1;">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input type="search" data-instant-search data-search-target="#outpatient-arrivals, #checkup-arrivals" data-count-target="staff-filter-count" placeholder="Type to filter instantly (e.g. y, A001, B001, patient name, slot, status)...">
                </div>
                <span class="badge" id="staff-filter-count">All shown</span>
            </div>

            <div class="staff-split-queues">
                <div class="staff-queue-section">
                    <div class="staff-queue-head">
                        <h3>Outpatient Queue <span class="visit-type-pill is-outpatient">A001+</span></h3>
                        <span class="badge" id="outpatient-count">0 visits</span>
                    </div>
                    <div class="arrivals-table-wrap">
                        <table class="arrivals-table">
                            <thead><tr><th>Date &amp; Time</th><th>Queue</th><th>Patient</th><th>QR</th><th>Sensor</th><th>Height / Weight / BMI</th><th>Temperature</th><th>Care / Doctor</th><th>Action</th></tr></thead>
                            <tbody id="outpatient-arrivals"><tr><td colspan="9">No outpatient bookings today.</td></tr></tbody>
                        </table>
                    </div>
                </div>

                <div class="staff-queue-section">
                    <div class="staff-queue-head">
                        <h3>Medical Checkup Queue <span class="visit-type-pill is-checkup">B001+</span></h3>
                        <span class="badge" id="checkup-count">0 visits</span>
                    </div>
                    <div class="arrivals-table-wrap">
                        <table class="arrivals-table">
                            <thead><tr><th>Date &amp; Time</th><th>Queue</th><th>Patient</th><th>QR</th><th>Sensor</th><th>Height / Weight / BMI</th><th>Temperature</th><th>Screening</th><th>Care / Doctor</th><th>Action</th></tr></thead>
                            <tbody id="checkup-arrivals"><tr><td colspan="10">No medical checkup bookings today.</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
        <div id="station-message" class="message" role="status" aria-live="polite">Connecting to the clinic station…</div>
    </main>
</body>
</html>
