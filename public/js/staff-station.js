document.addEventListener('DOMContentLoaded', () => {
  const root = document.body, token = document.querySelector('meta[name="csrf-token"]').content;
  const localWebsite = ['127.0.0.1', 'localhost', '::1'].includes(window.location.hostname);
  const el = id => document.getElementById(id);
  const message = text => { el('station-message').textContent = text; };
  const value = (id, data) => { el(id).textContent = data ?? '—'; };
  let previewVisible = false, previewFailed = false, previewReady = false, previewHiddenByStaff = false, retryTimer = null;
  let currentStatus = 'ready', scanActive = false;
  let sensorRequestPending = false, localMeasurementStep = null, localStepAt = 0, currentAppointment = null, loadedFormAppointment = null;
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
    if (previewVisible) {
      el('camera-stream').hidden = false;
      el('camera-placeholder').hidden = true;
      el('camera-status').textContent = 'Camera online';
      el('scan-status').textContent = scanActive ? 'Scanning booking QR live' : 'Live view · QR scan paused';
    }
  });
  el('camera-stream').addEventListener('error', () => {
    if (!previewVisible) return;
    previewFailed = true;
    previewReady = false;
    el('camera-stream').hidden = true;
    el('camera-placeholder').hidden = false;
    el('camera-placeholder').querySelector('small').textContent = 'No video from the local camera bridge. Check that the camera is powered and the reception bridge is running. USB video also works when camera Wi-Fi is unavailable.';
    message('Camera preview unavailable. Check the IoT bridge, USB driver, and ESP32-CAM Wi-Fi/IP.');
    clearTimeout(retryTimer);
    retryTimer = setTimeout(() => { if (previewVisible) { previewFailed = false; el('camera-stream').src = previewUrl(); } }, 5000);
  });
  function watchPreview() {
    if (previewVisible) {
      const now = Date.now(), stream = el('camera-stream');
      if (stream.naturalWidth > 0 && !previewFailed) {
        previewReady = true;
        stream.hidden = false;
        el('camera-placeholder').hidden = true;
      }
      if ((!previewReady || lastPreviewSignature !== null) && now - lastPreviewChange > 12000 && now - lastPreviewRestart > 9000) {
        lastPreviewRestart = now;
        lastPreviewChange = now;
        previewReady = false;
        el('camera-status').textContent = 'Reconnecting camera…';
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
      el('scan-corners').hidden = !previewVisible || !scanningLive;
      el('scan-status').textContent = scanningLive ? (previewVisible ? 'Scanning booking QR live' : 'Scanning QR in background') : scanActive ? 'Waiting for camera video…' : patient ? 'QR accepted · queue ' + (patient.queue_number || 'pending') : previewReady ? 'Live view · QR scan paused' : 'Waiting for camera video…';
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
      const arrivals = data.today_bookings || [];
      el('arrival-count').textContent = `${arrivals.length} visit${arrivals.length === 1 ? '' : 's'}`;
      const arrivalBody = el('today-arrivals');
      arrivalBody.replaceChildren();
      if (!arrivals.length) {
        const row = arrivalBody.insertRow(); const cell = row.insertCell(); cell.colSpan = 12; cell.textContent = 'No bookings today.';
      } else arrivals.forEach(visit => {
        const row = arrivalBody.insertRow();
        const scr = visit.screening;
        const scrText = visit.service_type === 'medical_checkup'
          ? `${scr?.completed_count ?? 0}/5`
          : (scr?.temperature_done ? `${scr.temperature_c} °C ✓` : '0/1');
        [visit.slot, visit.service_type_label, visit.name, visit.queue, visit.arrived_at, visit.scan_status, visit.sensor_status, visit.height_cm == null ? '—' : visit.height_cm + ' cm', visit.weight_kg == null ? '—' : visit.weight_kg + ' kg', visit.bmi ?? '—', scrText].forEach(item => { row.insertCell().textContent = item ?? '—'; });
        const actionCell = row.insertCell();
        if (visit.can_resume) {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'resume-patient';
          button.textContent = 'Resume height';
          button.addEventListener('click', () => action(root.dataset.resumeUrl, { appointment_id: visit.appointment_id }));
          actionCell.append(button);
        } else if (visit.can_select) {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'resume-patient';
          button.textContent = currentAppointment === visit.appointment_id ? 'Active' : 'Screen';
          button.addEventListener('click', () => action(root.dataset.selectUrl, { appointment_id: visit.appointment_id }));
          actionCell.append(button);
        } else actionCell.textContent = '—';
      });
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
      if (previewFailed) message('Camera preview unavailable. Check the IoT bridge, USB driver, and ESP32-CAM Wi-Fi/IP.');
      else if (data.camera_active && !data.camera_online && !previewReady) message('ESP32-CAM offline. Start the IoT bridge and check the camera Wi-Fi/IP.');
      else if (data.status === 'measuring') message(data.height_prototype_mode ? 'Prototype active. Clear the sensor, then hold the test object steady under it.' : 'Sensors active. Ask the patient to step away, then stand still under the height sensor.');
      else if (data.status === 'done') message(patient?.height_source === 'prototype_scaled' ? 'Height saved in the patient record. Weight and BMI remain pending.' : 'Measurements saved and shared with doctor, admin and patient.');
      else if (data.status === 'scanned') message(!data.sensor_online ? 'QR accepted. Connect the sensor ESP32 by USB.' : data.height_prototype_mode ? 'QR accepted. Activate the sensor to save a labelled prototype height estimate.' : !data.height_calibrated ? 'QR accepted. Calibrate HC-SR04 before recording a patient.' : 'QR accepted. Check the patient details, then activate sensors.');
      else message('Waiting for a booking QR scan.');
    } catch (error) { message(error.message); }
  }
  function renderScreeningPanel(patient) {
    const wrap = el('screening-forms-wrap');
    const stepper = el('screening-stepper');
    const badge = el('screening-progress-badge');
    const checkupPanel = el('checkup-screening-panel');
    const outpatientBox = el('outpatient-handoff-box');
    if (!patient) {
      wrap.hidden = true;
      stepper.replaceChildren();
      badge.textContent = 'Select or scan a patient';
      el('screening-guidance').textContent = 'Scan a patient QR or click Screen in Today\'s bookings below to record temperature (and medical checkup tests when applicable).';
      return;
    }
    wrap.hidden = false;
    const isCheckup = patient.service_type === 'medical_checkup';
    const scr = patient.screening || {};
    checkupPanel.hidden = !isCheckup;
    outpatientBox.hidden = isCheckup;

    const steps = isCheckup
      ? [
          ['QR Check-In', true],
          ['Height & Weight', patient.height_cm != null],
          ['Temperature', !!scr.temperature_done],
          ['Blood Pressure', !!scr.bp_done],
          ['Urine Test', !!scr.urine_done],
          ['Eyes Test', !!scr.eyes_done],
          ['Colour Blindness', !!scr.colour_blindness_done],
        ]
      : [
          ['QR Check-In', true],
          ['Height & Weight', patient.height_cm != null],
          ['Temperature', !!scr.temperature_done],
        ];
    stepper.replaceChildren(...steps.map(([label, done]) => {
      const pill = document.createElement('span');
      pill.className = 'screening-pill' + (done ? ' done' : '');
      pill.textContent = (done ? '✓ ' : '') + label;
      return pill;
    }));
    badge.textContent = isCheckup ? `Medical Checkup · ${scr.completed_count ?? 0}/5` : `Outpatient · ${scr.temperature_done ? 'Done' : 'Temp pending'}`;
    el('screening-guidance').textContent = isCheckup
      ? 'Enter each clinical screening test below and press Enter or Done. Each saved test turns green immediately on the patient\'s live journey tracker.'
      : 'Enter the patient\'s Temperature and press Done. Once saved, the patient proceeds to Doctor Consultation.';

    const setStepState = (formId, badgeId, done, doneLabel) => {
      el(formId).classList.toggle('done', !!done);
      el(badgeId).textContent = done ? `✓ ${doneLabel}` : 'Pending';
    };
    setStepState('form-temperature', 'badge-temperature', scr.temperature_done, scr.temperature_c != null ? `${scr.temperature_c} °C` : 'Saved');
    setStepState('form-blood-pressure', 'badge-blood-pressure', scr.bp_done, scr.bp_systolic ? `${scr.bp_systolic}/${scr.bp_diastolic}` : 'Saved');
    setStepState('form-urine-test', 'badge-urine-test', scr.urine_done, scr.urine_result || 'Saved');
    setStepState('form-eyes-test', 'badge-eyes-test', scr.eyes_done, scr.eyes_left ? `${scr.eyes_left} / ${scr.eyes_right}` : 'Saved');
    setStepState('form-colour-blindness', 'badge-colour-blindness', scr.colour_blindness_done, scr.colour_blindness_result || 'Saved');

    if (loadedFormAppointment !== patient.appointment_id) {
      loadedFormAppointment = patient.appointment_id;
      el('input-temperature-c').value = scr.temperature_c ?? '';
      el('input-bp-sys').value = scr.bp_systolic ?? '';
      el('input-bp-dia').value = scr.bp_diastolic ?? '';
      el('input-pulse-bpm').value = scr.pulse_bpm ?? '';
      el('input-urine-result').value = scr.urine_result ?? '';
      el('input-urine-notes').value = scr.urine_notes ?? '';
      el('input-eyes-left').value = scr.eyes_left ?? '';
      el('input-eyes-right').value = scr.eyes_right ?? '';
      el('input-eyes-notes').value = scr.eyes_notes ?? '';
      el('input-colour-result').value = scr.colour_blindness_result ?? '';
      el('input-colour-notes').value = scr.colour_blindness_notes ?? '';
    }
  }
  document.querySelectorAll('#screening-forms-wrap form[data-step]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!currentAppointment) return;
      const payload = Object.fromEntries(new FormData(form).entries());
      const url = `${root.dataset.screeningBaseUrl}/${currentAppointment}/screening/${form.dataset.step}`;
      await action(url, payload);
    });
  });
  async function action(url, body = null) {
    try {
      const response = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}) }, body: body ? JSON.stringify(body) : null });
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Action failed.');
      message(data.message); await refresh(); return true;
    } catch (error) { message(error.message); return false; }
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
    if (!document.hidden) await refresh();
    setTimeout(poll, 15000);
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
          el('sync-status').textContent = state.message;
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
        lastPreviewSignature = null;
        el('sync-status').textContent = 'Waiting for the reception computer to report its sync status.';
      }
    }
    setTimeout(pollLocalStation, 1500);
  }
  pollLocalStation();
  if (localWebsite) openPreview();
  window.lucide?.createIcons();
  poll();
});
