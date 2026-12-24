document.addEventListener('DOMContentLoaded', () => {
  const root = document.body, token = document.querySelector('meta[name="csrf-token"]').content;
  const localWebsite = ['127.0.0.1', 'localhost', '::1'].includes(window.location.hostname);
  const el = id => document.getElementById(id);
  const message = text => { el('station-message').textContent = text; };
  const value = (id, data) => { el(id).textContent = data ?? '—'; };
  let previewVisible = false, previewFailed = false, previewReady = false, previewHiddenByStaff = false, retryTimer = null;
  let currentStatus = 'ready', scanActive = false, selectedSlotFilter = '', selectedSessionFilter = 'all', lastSlotWindows = [], lastAllBookings = [];
  let sensorRequestPending = false, localMeasurementStep = null, localStepAt = 0, currentAppointment = null, loadedFormAppointment = null;
  let audioCtx = null, soundEnabled = true, lastHandledScanEventId = null, previewAlive = null, toastTimer = null;
  let bridgePendingCount = 0, isFlushingOffline = false;
  const OFFLINE_QUEUE_KEY = 'blossom_staff_offline_queue_v1';
  function readOfflineQueue() {
    try {
      const parsed = JSON.parse(localStorage.getItem(OFFLINE_QUEUE_KEY) || '[]');
      return Array.isArray(parsed) ? parsed : [];
    } catch (_) { return []; }
  }
  function writeOfflineQueue(items) {
    try { localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(items)); } catch (_) {}
    renderSyncBadge();
  }
  function enqueueOffline(url, body, label) {
    const items = readOfflineQueue();
    items.push({ id: `${Date.now()}-${Math.random().toString(16).slice(2, 8)}`, url, body, label: label || 'Record', queued_at: new Date().toISOString() });
    writeOfflineQueue(items);
  }
  function renderSyncBadge() {
    const badge = el('sync-queue-badge');
    const syncBtn = el('sync-now-btn');
    if (!badge) return;
    const browserPending = readOfflineQueue().length;
    const totalPending = browserPending + bridgePendingCount;
    if (totalPending > 0) {
      badge.className = 'sync-pill is-pending';
      badge.textContent = `Local Queue: ${totalPending} pending · Auto-syncing`;
      if (syncBtn) syncBtn.hidden = false;
    } else if (!navigator.onLine) {
      badge.className = 'sync-pill is-offline';
      badge.textContent = 'Offline · Saving locally';
      if (syncBtn) syncBtn.hidden = true;
    } else {
      badge.className = 'sync-pill';
      badge.textContent = 'Supabase Synced';
      if (syncBtn) syncBtn.hidden = true;
    }
  }
  async function flushOfflineQueue() {
    if (isFlushingOffline || !navigator.onLine) return;
    const items = readOfflineQueue();
    if (!items.length) return;
    isFlushingOffline = true;
    const remaining = [];
    let syncedCount = 0;
    for (const item of items) {
      try {
        const response = await fetch(item.url, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' },
          body: JSON.stringify(item.body),
        });
        if (response.ok) {
          syncedCount += 1;
        } else if ([502, 503, 504].includes(response.status)) {
          remaining.push(item);
        } else {
          // Drop permanent 4xx validation/conflict errors so they do not block later records.
          syncedCount += 0;
        }
      } catch (_) {
        remaining.push(item);
      }
    }
    writeOfflineQueue(remaining);
    isFlushingOffline = false;
    if (syncedCount > 0) {
      message(`Synced ${syncedCount} offline record${syncedCount === 1 ? '' : 's'} to Supabase.`);
      await refresh();
    }
  }
  window.addEventListener('online', () => { renderSyncBadge(); flushOfflineQueue(); });
  window.addEventListener('offline', () => { renderSyncBadge(); });
  el('sync-now-btn')?.addEventListener('click', () => flushOfflineQueue());
  function unlockAudio() {
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return null;
      if (!audioCtx) audioCtx = new Ctx();
      if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});
      return audioCtx;
    } catch (_) { return null; }
  }
  function playScanSound(kind = 'accepted') {
    if (!soundEnabled) return;
    const ctx = unlockAudio();
    if (!ctx) return;
    const beep = (freq, start, duration, gainLevel = 0.16, type = 'sine') => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = type;
      osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
      gain.gain.setValueAtTime(0.001, ctx.currentTime + start);
      gain.gain.exponentialRampToValueAtTime(gainLevel, ctx.currentTime + start + 0.012);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + duration);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(ctx.currentTime + start);
      osc.stop(ctx.currentTime + start + duration + 0.02);
    };
    if (kind === 'scanning') {
      beep(880, 0, 0.06, 0.10, 'triangle');
    } else if (kind === 'rejected') {
      beep(320, 0, 0.12, 0.18, 'sawtooth');
      beep(220, 0.14, 0.18, 0.18, 'sawtooth');
    } else {
      beep(1046, 0, 0.09, 0.18, 'sine');
      beep(1568, 0.10, 0.16, 0.20, 'sine');
    }
  }
  function showScanToast(ev) {
    const toast = el('scan-toast');
    if (!toast || !ev) return;
    toast.hidden = false;
    toast.className = 'scan-toast is-' + (ev.status || 'scanning');
    toast.replaceChildren();
    if (ev.status === 'accepted' && ev.queue_number) {
      const badge = document.createElement('strong');
      badge.className = 'scan-toast-queue';
      badge.textContent = ev.queue_number;
      const copy = document.createElement('span');
      const details = [ev.patient_name, ev.service_type_label, ev.slot_label].filter(Boolean).join(' · ');
      copy.textContent = details ? `Check-in confirmed — ${details}` : (ev.message || 'Check-in confirmed.');
      toast.append(badge, copy);
    } else {
      const copy = document.createElement('span');
      copy.textContent = ev.message || 'Processing QR scan…';
      toast.append(copy);
    }
    clearTimeout(toastTimer);
    if (ev.status === 'accepted' || ev.status === 'rejected') {
      toastTimer = setTimeout(() => { toast.hidden = true; }, ev.status === 'rejected' ? 12000 : 8000);
    }
  }
  ['pointerdown', 'keydown'].forEach(evt => document.addEventListener(evt, unlockAudio, { once: true, passive: true }));
  el('sound-toggle')?.addEventListener('click', () => {
    soundEnabled = !soundEnabled;
    unlockAudio();
    const btn = el('sound-toggle');
    btn.classList.toggle('is-muted', !soundEnabled);
    btn.setAttribute('aria-pressed', String(soundEnabled));
    if (el('sound-label')) el('sound-label').textContent = soundEnabled ? 'Beep On' : 'Beep Off';
    if (soundEnabled) playScanSound('scanning');
  });
  const measurementSteps = {
    waiting_sensor: ['Sensor active · waiting for USB sensor', 'Connect the height sensor USB. The reading will continue automatically.'],
    clear_surface: ['Sensor active · clear the surface', 'Remove the object beneath the sensor for a few seconds.'],
    place_object: ['Ready · place the object now', 'The empty surface is recorded. Place the object beneath the sensor without moving the sensor.'],
    hold_object: ['Object detected · hold it steady', 'Keep the object still until the height is saved.'],
    measure_height: ['Sensor active · measuring height', 'Keep the patient still under the calibrated sensor.'],
    saved: ['Measurement saved', 'Height has been saved for this visit.'],
  };
  function showMeasurementStep() {
    if (currentStatus !== 'measuring' || Date.now() - localStepAt > 10000) return;
    const step = measurementSteps[localMeasurementStep];
    if (!step) return;
    el('measurement-stage').textContent = step[0];
    el('measurement-help').textContent = step[1];
  }
  let lastPreviewSignature = null, lastPreviewChange = Date.now(), lastPreviewRestart = 0;
  function previewUrl() {
    const url = new URL(el('camera-toggle').dataset.previewUrl);
    url.searchParams.set('retry', String(Date.now()));
    return url.href;
  }
  function openPreview() {
    if (!el('camera-toggle').dataset.previewUrl) return;
    if (previewVisible) return;
    previewVisible = true;
    previewFailed = false;
    previewReady = false;
    lastPreviewSignature = null;
    lastPreviewChange = Date.now();
    el('camera-stream').hidden = false;
    el('camera-placeholder').hidden = true;
    el('scan-corners').hidden = true;
    el('camera-stream').src = previewUrl();
    el('camera-label').textContent = 'Hide live view';
  }
  function closePreview() {
    previewVisible = false;
    previewReady = false;
    clearTimeout(retryTimer);
    el('camera-stream').removeAttribute('src');
    el('camera-stream').hidden = true;
    el('camera-placeholder').hidden = false;
    el('scan-corners').hidden = true;
    el('camera-label').textContent = 'Show live camera';
  }
  el('camera-stream').addEventListener('load', () => {
    previewFailed = false;
    previewReady = true;
    clearTimeout(retryTimer);
    if (previewVisible) {
      el('camera-stream').hidden = false;
      el('camera-placeholder').hidden = true;
      if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
      if (el('camera-fps-pill')) el('camera-fps-pill').hidden = false;
      el('camera-status').textContent = 'Camera online';
      el('scan-status').textContent = scanActive ? 'Scanning booking QR live' : 'Live view · QR scan paused';
    }
  });
  el('camera-stream').addEventListener('error', () => {
    if (!previewVisible) return;
    previewFailed = true;
    previewReady = false;
    const stream = el('camera-stream');
    if (stream.naturalWidth > 0 && el('camera-reconnect-pill')) {
      el('camera-reconnect-pill').hidden = false;
    } else {
      stream.hidden = true;
      el('camera-placeholder').hidden = false;
      el('camera-placeholder').querySelector('small').textContent = localWebsite
        ? 'Reconnecting to the local camera bridge…'
        : 'Live camera streams directly from the reception laptop running Blossom Clinic IoT Bridge.';
    }
    el('camera-status').textContent = localWebsite ? 'Reconnecting…' : 'Reception PC only';
    clearTimeout(retryTimer);
    retryTimer = setTimeout(() => { if (previewVisible) { previewFailed = false; stream.src = previewUrl(); } }, 1500);
  });
  function watchPreview() {
    if (previewVisible) {
      const now = Date.now(), stream = el('camera-stream');
      if (stream.naturalWidth > 0 && !previewFailed) {
        previewReady = true;
        stream.hidden = false;
        el('camera-placeholder').hidden = true;
        if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
      }
      // Do not tear down healthy live video on transient /sync-status hiccups.
      const shouldRestart = (previewFailed && now - lastPreviewRestart > 2000)
        || (previewAlive === false && now - lastPreviewChange > 18000 && now - lastPreviewRestart > 12000);
      if (shouldRestart) {
        lastPreviewRestart = now;
        lastPreviewChange = now;
        el('camera-status').textContent = 'Reconnecting camera…';
        if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = false;
        stream.src = previewUrl();
      }
    }
    setTimeout(watchPreview, 3000);
  }
  watchPreview();
  async function refresh() {
    try {
      const response = await fetch(root.dataset.statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok) throw new Error('Session unavailable. Refresh or sign in again.');
      const data = await response.json(), patient = data.patient;
      if (currentAppointment !== patient?.appointment_id || currentStatus !== data.status) {
        localMeasurementStep = null;
        currentAppointment = patient?.appointment_id;
      }
      currentStatus = data.status;
      scanActive = !!data.camera_active;
      if (localWebsite && !previewVisible && !previewHiddenByStaff) openPreview();
      const scanningLive = ['ready', 'paused', 'done'].includes(data.status) && (previewReady || !!data.camera_online);
      el('camera-status').textContent = previewReady || (!previewVisible && data.camera_online) ? 'Camera online' : 'Camera reconnecting…';
      el('camera-idle').hidden = true;
      el('scan-corners').hidden = !previewVisible;
      el('scan-status').textContent = scanningLive ? (previewVisible ? 'Live camera ready · Only Blossom Clinic booking QRs (BC-...) are scanned.' : 'Scanning Blossom Clinic QRs in background') : scanActive ? 'Waiting for camera video…' : patient ? 'QR accepted · queue ' + (patient.queue_number || 'pending') : previewReady ? 'Live view active · Only Blossom Clinic QRs (BC-...) accepted' : 'Waiting for camera video…';
      el('sensor-status').textContent = data.sensor_online ? 'ESP32 connected' : 'ESP32 offline';
      el('height-ready').textContent = data.sensor_online ? (data.height_prototype_mode ? 'HC-SR04: object prototype' : data.height_calibrated ? 'HC-SR04: calibrated' : 'HC-SR04: calibrate height') : 'HC-SR04: offline';
      const liveDemoHeight = data.sensor_online && data.height_prototype_mode ? data.prototype_demo_height_cm : null;
      const demoHeight = liveDemoHeight ?? patient?.prototype_demo_height_cm ?? null;
      el('height-label').textContent = 'HEIGHT';
      el('live-height-label').textContent = 'Live height';
      el('measurement-help').textContent = data.status === 'scanned'
        ? 'Press Activate sensors, then clear the area beneath the height sensor.'
        : data.status === 'measuring' ? 'Follow the sensor status above.'
          : data.status === 'done' ? 'Height has been saved for this visit.'
            : 'Scan a booking QR first.';
      el('measurement-stage').textContent = data.status === 'scanned' ? 'QR saved · ready to activate sensor'
        : data.status === 'measuring' ? (data.sensor_online ? 'Sensor active · checking measurement stage…' : 'Sensor active · waiting for USB sensor')
          : data.status === 'done' ? 'Measurement saved'
            : 'Scan a booking QR to begin.';
      showMeasurementStep();
      el('weight-ready').textContent = data.sensor_online && data.weight_connected ? (data.weight_calibrated ? 'HX711: calibrated' : 'HX711: calibrate weight') : 'HX711: not connected yet';
      value('live-height', data.height_prototype_mode ? liveDemoHeight : data.sensor_online ? data.live_height_cm : null);
      value('live-weight', data.sensor_online && data.weight_connected ? data.live_weight_kg : null);
      el('station-status').textContent = data.status.replaceAll('_', ' ');
      value('now-serving', data.now_serving);
      value('latest-queue', data.latest_queue_number);
      if (el('kpi-now-serving')) value('kpi-now-serving', data.now_serving);
      if (el('kpi-latest-queue')) value('kpi-latest-queue', data.latest_queue_number);
      lastSlotWindows = data.slot_windows || [];
      lastAllBookings = data.today_bookings || [];
      if (el('kpi-outpatient-count')) el('kpi-outpatient-count').textContent = String(lastAllBookings.filter(v => v.service_type !== 'medical_checkup').length);
      if (el('kpi-checkup-count')) el('kpi-checkup-count').textContent = String(lastAllBookings.filter(v => v.service_type === 'medical_checkup').length);
      renderSlotStrip();
      renderSessionStrip();
      renderArrivalsTable();
      el('patient-empty').hidden = !!patient; el('patient-details').hidden = !patient;
      if (patient) {
        value('patient-name', patient.name); value('queue-number', patient.queue_number);
        value('appointment-id', '#' + patient.appointment_id);
        value('patient-slot', patient.slot_label || 'Today');
        const typeEl = el('patient-service-type');
        typeEl.textContent = patient.service_type_label || 'Outpatient';
        typeEl.className = 'visit-type-pill ' + (patient.service_type === 'medical_checkup' ? 'is-checkup' : 'is-outpatient');
        value('height', patient.height_cm ?? demoHeight); value('weight', patient.weight_kg); value('bmi', patient.bmi);
        renderScreeningPanel(patient);
      } else {
        ['height','weight','bmi'].forEach(id => value(id, null));
        loadedFormAppointment = null;
        renderScreeningPanel(null);
      }
      // Let staff arm the measurement after a valid QR even if USB is
      // reconnecting; the bridge will save the reading when it returns.
      el('activate-sensors').disabled = sensorRequestPending || !patient || (!data.height_calibrated && !data.height_prototype_mode) || ['measuring', 'done'].includes(data.status);
      el('activate-label').textContent = sensorRequestPending ? 'Activating…' : data.status === 'measuring' ? 'Sensors active' : data.status === 'done' ? 'Measurement saved' : 'Activate sensors';
      if (data.operations_open === false) {
        if (el('save-vital-signs-btn')) el('save-vital-signs-btn').disabled = true;
        if (el('screening-guidance')) el('screening-guidance').textContent = 'Clinic operations closed (10:30 PM – 8:00 AM). Queue resets until 8:00 AM.';
        message('Clinic operations closed (10:30 PM – 8:00 AM). Reopens at 8:00 AM.');
      } else {
        if (el('save-vital-signs-btn')) el('save-vital-signs-btn').disabled = false;
        if (data.grace_window) {
          message('Grace window active (10:00 – 10:30 PM): finishing 8:00 – 10:00 PM slot patients only.');
        }
      }
      if (previewFailed) {
        if (!localWebsite && data.camera_online) {
          message('USB camera is online on the reception computer. Live video runs on the reception laptop.');
          if (el('camera-status')) el('camera-status').textContent = 'Online on Reception PC';
        } else {
          message('Camera preview unavailable. Check the IoT bridge, USB driver, and ESP32-CAM Wi-Fi/IP.');
        }
      }
      else if (data.camera_active && !data.camera_online && !previewReady) message('ESP32-CAM offline. Start the IoT bridge and check the camera Wi-Fi/IP.');
      else if (data.status === 'measuring') message(data.height_prototype_mode ? 'Prototype active. Clear the sensor, then hold the test object steady under it.' : 'Sensors active. Ask the patient to step away, then stand still under the height sensor.');
      else if (data.status === 'done') message(patient?.height_source === 'prototype_scaled' ? 'Height saved in the patient record. Weight and BMI remain pending.' : 'Measurements saved and shared with doctor, admin and patient.');
      else if (data.status === 'scanned') message(!data.sensor_online ? 'QR accepted. Connect the sensor ESP32 by USB.' : data.height_prototype_mode ? 'QR accepted. Activate the sensor to save a labelled prototype height estimate.' : !data.height_calibrated ? 'QR accepted. Calibrate HC-SR04 before recording a patient.' : 'QR accepted. Check the patient details, then activate sensors.');
      else message('Waiting for a booking QR scan.');
    } catch (error) { message(error.message); }
  }
  function renderSlotStrip() {
    const strip = el('staff-slot-strip');
    if (!strip) return;
    const allBtn = document.createElement('button');
    allBtn.type = 'button';
    allBtn.className = 'staff-slot-pill' + (selectedSlotFilter === '' ? ' is-active' : '');
    allBtn.textContent = `All Slots (${lastAllBookings.length})`;
    allBtn.addEventListener('click', () => { selectedSlotFilter = ''; renderSlotStrip(); renderArrivalsTable(); });
    const btns = [allBtn, ...lastSlotWindows.map(win => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'staff-slot-pill' + (selectedSlotFilter === win.key ? ' is-active' : '') + (win.is_full ? ' is-full' : '');
      btn.textContent = `${win.short_label || win.label} · ${win.booked}/${win.capacity}`;
      btn.addEventListener('click', () => { selectedSlotFilter = selectedSlotFilter === win.key ? '' : win.key; renderSlotStrip(); renderArrivalsTable(); });
      return btn;
    })];
    strip.replaceChildren(...btns);
  }
  function matchesSessionFilter(visit) {
    const scr = visit.screening || {};
    const checkedIn = visit.scan_status === 'QR scanned';
    switch (selectedSessionFilter) {
      case 'awaiting_qr': return visit.scan_status === 'Awaiting QR';
      case 'measurement': return checkedIn && visit.height_cm == null;
      case 'vital_signs':
        return checkedIn && (visit.service_type === 'medical_checkup'
          ? (!scr.temperature_done || !scr.blood_test_done || !scr.bp_done || !scr.urine_done || !scr.eyes_done || !scr.colour_blindness_done)
          : !scr.temperature_done);
      default: return true;
    }
  }
  function renderSessionStrip() {
    const strip = el('staff-session-strip');
    if (!strip) return;
    const sessions = [
      ['all', 'All Visits'],
      ['awaiting_qr', 'Awaiting QR'],
      ['measurement', 'Measurement Pending'],
      ['vital_signs', 'Vital Signs Pending'],
    ];
    strip.replaceChildren(...sessions.map(([key, label]) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'staff-slot-pill staff-session-pill' + (selectedSessionFilter === key ? ' is-active' : '');
      btn.textContent = label;
      btn.addEventListener('click', () => { selectedSessionFilter = key; renderSessionStrip(); renderArrivalsTable(); });
      return btn;
    }));
  }
  function appendActionButton(actionCell, visit) {
    if (!visit.can_resume && !visit.can_select) {
      actionCell.textContent = '—';
      return;
    }
    const wrap = document.createElement('div');
    wrap.style.cssText = 'display:inline-flex;gap:4px;flex-wrap:wrap;justify-content:flex-end;';
    if (visit.can_resume) {
      const resumeBtn = document.createElement('button');
      resumeBtn.type = 'button';
      resumeBtn.className = 'resume-patient';
      resumeBtn.textContent = 'Resume height';
      resumeBtn.addEventListener('click', () => action(root.dataset.resumeUrl, { appointment_id: visit.appointment_id }));
      wrap.append(resumeBtn);
    }
    if (visit.can_select) {
      const screenBtn = document.createElement('button');
      screenBtn.type = 'button';
      screenBtn.className = 'resume-patient';
      screenBtn.textContent = currentAppointment === visit.appointment_id ? 'Editing' : 'Screen';
      screenBtn.addEventListener('click', async () => {
        loadedFormAppointment = null;
        const ok = await action(root.dataset.selectUrl, { appointment_id: visit.appointment_id });
        if (ok) {
          el('screening-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
      wrap.append(screenBtn);
    }
    actionCell.append(wrap);
  }
  function renderArrivalsTable() {
    const arrivals = lastAllBookings.filter(visit => (!selectedSlotFilter || visit.slot_window === selectedSlotFilter) && matchesSessionFilter(visit));
    const outpatientList = arrivals.filter(visit => visit.service_type !== 'medical_checkup');
    const checkupList = arrivals.filter(visit => visit.service_type === 'medical_checkup');
    el('arrival-count').textContent = `${arrivals.length} visit${arrivals.length === 1 ? '' : 's'}`;
    if (el('outpatient-count')) el('outpatient-count').textContent = `${outpatientList.length} outpatient`;
    if (el('checkup-count')) el('checkup-count').textContent = `${checkupList.length} checkup`;

    const outBody = el('outpatient-arrivals');
    if (outBody) {
      outBody.replaceChildren();
      if (!outpatientList.length) {
        const row = outBody.insertRow(); const cell = row.insertCell(); cell.colSpan = 8; cell.textContent = 'No outpatient bookings matching this filter.';
      } else outpatientList.forEach(visit => {
        const row = outBody.insertRow();
        const scr = visit.screening;
        const metrics = `${visit.height_cm == null ? '—' : visit.height_cm + ' cm'} / ${visit.weight_kg == null ? '—' : visit.weight_kg + ' kg'} / ${visit.bmi ?? '—'}`;
        const tempText = scr?.temperature_done ? `${scr.temperature_c} °C ✓` : 'Pending';
        [visit.slot, visit.queue || '—', visit.name, visit.scan_status, visit.sensor_status, metrics, tempText].forEach(item => { row.insertCell().textContent = item ?? '—'; });
        appendActionButton(row.insertCell(), visit);
      });
    }

    const chkBody = el('checkup-arrivals');
    if (chkBody) {
      chkBody.replaceChildren();
      if (!checkupList.length) {
        const row = chkBody.insertRow(); const cell = row.insertCell(); cell.colSpan = 8; cell.textContent = 'No medical checkup bookings matching this filter.';
      } else checkupList.forEach(visit => {
        const row = chkBody.insertRow();
        const scr = visit.screening;
        const metrics = `${visit.height_cm == null ? '—' : visit.height_cm + ' cm'} / ${visit.weight_kg == null ? '—' : visit.weight_kg + ' kg'} / ${visit.bmi ?? '—'}`;
        const stepsText = `VS ${scr?.vital_signs_done ? '✓' : '·'} | Blood ${scr?.blood_test_done ? '✓' : '·'} | Urine ${scr?.urine_done ? '✓' : '·'} | Eye ${scr?.eye_test_done ? '✓' : '·'}`;
        [visit.slot, visit.queue || '—', visit.name, visit.scan_status, visit.sensor_status, metrics, stepsText].forEach(item => { row.insertCell().textContent = item ?? '—'; });
        appendActionButton(row.insertCell(), visit);
      });
    }
  }
  function renderScreeningPanel(patient) {
    const wrap = el('screening-forms-wrap');
    const stepper = el('screening-stepper');
    const badge = el('screening-progress-badge');
    const checkupFields = el('checkup-vital-signs-fields');
    const outpatientBox = el('outpatient-handoff-box');
    const form = el('form-vital-signs');
    if (!patient) {
      wrap.hidden = true;
      stepper.replaceChildren();
      badge.textContent = 'Select or scan a patient';
      el('screening-guidance').textContent = 'Scan a booking QR or click Screen below to enter Vital Signs.';
      return;
    }
    wrap.hidden = false;
    const isCheckup = patient.service_type === 'medical_checkup';
    const scr = patient.screening || {};
    checkupFields.hidden = !isCheckup;
    checkupFields.style.display = isCheckup ? 'grid' : 'none';
    checkupFields.querySelectorAll('input, select').forEach((field) => {
      field.disabled = !isCheckup;
    });
    outpatientBox.hidden = isCheckup;

    const vitalSignsComplete = isCheckup
      ? (!!scr.temperature_done && !!scr.bp_done && !!scr.blood_test_done && !!scr.urine_done && !!scr.eye_test_done)
      : !!scr.temperature_done;

    if (el('input-bp-sys')) el('input-bp-sys').required = isCheckup;
    if (el('input-bp-dia')) el('input-bp-dia').required = isCheckup;

    const steps = isCheckup
      ? [
          ['QR Check-In', true],
          ['Measurement', patient.height_cm != null],
          ['Vital Signs', !!scr.vital_signs_done],
          ['Blood Test', !!scr.blood_test_done],
          ['Urine Test', !!scr.urine_done],
          ['Eye Test', !!scr.eye_test_done],
        ]
      : [
          ['QR Check-In', true],
          ['Measurement', patient.height_cm != null],
          ['Vital Signs', !!scr.temperature_done],
        ];
    stepper.replaceChildren(...steps.map(([label, done]) => {
      const pill = document.createElement('span');
      pill.className = 'screening-pill' + (done ? ' done' : '');
      pill.textContent = (done ? '✓ ' : '') + label;
      return pill;
    }));
    badge.textContent = isCheckup ? `Medical Checkup · ${scr.completed_count ?? 0}/6` : `Outpatient · ${scr.temperature_done ? 'Vital Signs Done' : 'Pending Temp'}`;
    el('screening-guidance').textContent = isCheckup
      ? 'Enter Vital Signs (BP, Temp, SpO2, HR, Pulse, Pain), Blood Test (FBC, Blood Sugar, Lipid), Urine Test (Kidney Function) & Eye Test below.'
      : 'Enter the patient\'s Temperature (BP, SpO2, HR, Pulse & Pain Score optional) and click Save to hand off to the Doctor.';

    form?.classList.toggle('done', vitalSignsComplete);
    if (el('badge-vital-signs')) el('badge-vital-signs').textContent = (isCheckup ? scr.vital_signs_done : scr.temperature_done) ? '✓ Vital Signs Saved' : 'Pending';
    if (el('badge-blood-test')) el('badge-blood-test').textContent = scr.blood_test_done ? '✓ Saved' : 'Pending';
    if (el('badge-urine-test')) el('badge-urine-test').textContent = scr.urine_done ? '✓ Saved' : 'Pending';
    if (el('badge-eyes-test')) el('badge-eyes-test').textContent = scr.eye_test_done ? `${scr.eyes_left ?? '—'}/${scr.eyes_right ?? '—'}` : 'Pending';

    if (loadedFormAppointment !== patient.appointment_id) {
      loadedFormAppointment = patient.appointment_id;
      el('input-temperature-c').value = scr.temperature_c ?? '';
      if (el('input-spo2')) el('input-spo2').value = scr.spo2_percent ?? '';
      if (el('input-heart-rate')) el('input-heart-rate').value = scr.heart_rate_bpm ?? '';
      el('input-bp-sys').value = scr.bp_systolic ?? '';
      el('input-bp-dia').value = scr.bp_diastolic ?? '';
      el('input-pulse-bpm').value = scr.pulse_bpm ?? '';
      if (el('input-pain-score')) el('input-pain-score').value = scr.pain_score ?? '';
      if (el('input-bp-notes')) el('input-bp-notes').value = scr.bp_notes ?? '';
      if (el('input-temperature-status')) el('input-temperature-status').value = scr.temperature_status ?? 'normal';
      if (el('input-vital-signs-status')) el('input-vital-signs-status').value = scr.vital_signs_status ?? 'normal';
      el('input-blood-fbc').value = scr.blood_fbc_result ?? '';
      if (el('input-blood-sugar')) el('input-blood-sugar').value = scr.blood_sugar_result ?? '';
      el('input-blood-lipid').value = scr.blood_lipid_result ?? '';
      el('input-blood-notes').value = scr.blood_test_notes ?? '';
      if (el('input-blood-test-status')) el('input-blood-test-status').value = scr.blood_test_status ?? 'normal';
      el('input-urine-result').value = scr.urine_result ?? '';
      el('input-urine-notes').value = scr.urine_notes ?? '';
      if (el('input-urine-test-status')) el('input-urine-test-status').value = scr.urine_test_status ?? 'normal';
      el('input-eyes-left').value = scr.eyes_left ?? '';
      el('input-eyes-right').value = scr.eyes_right ?? '';
      el('input-eyes-notes').value = scr.eyes_notes ?? '';
      if (el('input-eyes-test-status')) el('input-eyes-test-status').value = scr.eyes_test_status ?? 'normal';
      el('input-colour-result').value = scr.colour_blindness_result ?? '';
      el('input-colour-notes').value = scr.colour_blindness_notes ?? '';
      if (el('input-colour-blindness-status')) el('input-colour-blindness-status').value = scr.colour_blindness_status ?? 'normal';
    }
  }
  el('form-vital-signs')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!currentAppointment) return;
    const payload = Object.fromEntries(new FormData(event.currentTarget).entries());
    const url = `${root.dataset.screeningBaseUrl}/${currentAppointment}/vital-signs`;
    await action(url, payload, { queueOffline: true, queueLabel: 'Vital Signs & Screening' });
  });
  async function action(url, body = null, options = {}) {
    if (options.queueOffline && !navigator.onLine) {
      enqueueOffline(url, body, options.queueLabel);
      message(`Offline · ${options.queueLabel || 'Data'} saved locally. Will auto-sync to Supabase when internet returns.`);
      return true;
    }
    try {
      const response = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}) }, body: body ? JSON.stringify(body) : null });
      if (options.queueOffline && [502, 503, 504].includes(response.status)) {
        enqueueOffline(url, body, options.queueLabel);
        message(`Connection interrupted · ${options.queueLabel || 'Data'} saved locally. Will auto-sync to Supabase.`);
        return true;
      }
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Action failed.');
      message(data.message); await refresh(); return true;
    } catch (error) {
      if (options.queueOffline && error instanceof TypeError) {
        enqueueOffline(url, body, options.queueLabel);
        message(`Offline · ${options.queueLabel || 'Data'} saved locally. Will auto-sync to Supabase when internet returns.`);
        return true;
      }
      message(error.message); return false;
    }
  }
  el('camera-toggle').addEventListener('click', async () => {
    if (previewVisible) {
      previewHiddenByStaff = true;
      closePreview();
    } else {
      previewHiddenByStaff = false;
      openPreview();
      if (currentStatus === 'ready' || currentStatus === 'paused') await action(root.dataset.cameraStartUrl);
    }
  });
  el('activate-sensors').addEventListener('click', async () => {
    if (sensorRequestPending) return;
    sensorRequestPending = true;
    el('activate-sensors').disabled = true;
    el('activate-label').textContent = 'Activating…';
    el('measurement-stage').textContent = 'Sending activation request…';
    const activated = await action(root.dataset.activateUrl);
    sensorRequestPending = false;
    if (!activated) el('measurement-stage').textContent = 'Activation failed · please try again';
    el('activate-label').textContent = currentStatus === 'measuring' ? 'Sensors active' : currentStatus === 'done' ? 'Measurement saved' : 'Activate sensors';
    el('activate-sensors').disabled = ['measuring', 'done'].includes(currentStatus) || !currentAppointment;
  });
  el('reset-station').addEventListener('click', () => action(root.dataset.resetUrl));
  async function poll() {
    if (!document.hidden) {
      await flushOfflineQueue();
      await refresh();
      renderSyncBadge();
    }
    setTimeout(poll, 5000);
  }
  async function pollLocalStation() {
    const source = el('camera-toggle').dataset.previewUrl;
    if (!source) return;
    if (!document.hidden) {
      try {
        const url = new URL(source);
        url.pathname = '/sync-status';
        const result = await fetch(url, { cache: 'no-store', signal: AbortSignal.timeout(4000) });
        if (result.ok) {
          const state = await result.json();
          previewAlive = typeof state.preview_alive === 'boolean' ? state.preview_alive : null;
          if (state.pending_sync && typeof state.pending_sync.total === 'number') {
            bridgePendingCount = state.pending_sync.total;
            renderSyncBadge();
          }
          const fpsPill = el('camera-fps-pill');
          if (fpsPill && previewVisible) {
            const fps = Number(state.preview_fps || 0);
            const srcTag = state.preview_source === 'usb' ? 'USB LIVE' : 'LIVE';
            fpsPill.hidden = !previewAlive;
            fpsPill.textContent = fps > 0 ? `${srcTag} · ${fps.toFixed(0)} FPS` : srcTag;
          }
          el('sync-status').textContent = state.message;
          const ev = state.scan_event;
          if (ev && typeof ev.id === 'number') {
            if (lastHandledScanEventId === null) {
              lastHandledScanEventId = ev.id;
            } else if (ev.id !== lastHandledScanEventId) {
              lastHandledScanEventId = ev.id;
              playScanSound(ev.status);
              showScanToast(ev);
              const reticle = el('scan-corners');
              if (reticle) {
                reticle.classList.add('is-locked');
                setTimeout(() => reticle.classList.remove('is-locked'), 1100);
              }
              if (ev.status === 'accepted' && ev.queue_number) {
                value('latest-queue', ev.queue_number);
                if (el('kpi-latest-queue')) value('kpi-latest-queue', ev.queue_number);
                message(ev.message || `Checked in queue ${ev.queue_number}`);
                await refresh();
              } else if (ev.status === 'rejected') {
                message(ev.message || 'QR scan rejected.');
                await refresh();
              }
            }
          }
          const previousStep = localMeasurementStep;
          localMeasurementStep = state.measurement_step;
          localStepAt = Date.now();
          showMeasurementStep();
          if (previousStep !== localMeasurementStep && ['ready_to_activate', 'saved'].includes(localMeasurementStep)) {
            await refresh();
          }
          if (state.frame_sequence !== lastPreviewSignature) {
            lastPreviewSignature = state.frame_sequence ?? null;
            lastPreviewChange = Date.now();
          }
        }
      } catch (_) {
        previewAlive = null;
        el('sync-status').textContent = 'Waiting for the reception computer to report its sync status.';
      }
    }
    setTimeout(pollLocalStation, 1000);
  }
  pollLocalStation();
  if (localWebsite) openPreview();
  window.lucide?.createIcons();
  poll();
});
