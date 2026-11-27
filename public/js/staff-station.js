document.addEventListener('DOMContentLoaded', () => {
  const root = document.body, token = document.querySelector('meta[name="csrf-token"]').content;
  const localWebsite = ['127.0.0.1', 'localhost', '::1'].includes(window.location.hostname);
  const el = id => document.getElementById(id);
  const message = text => { el('station-message').textContent = text; };
  const value = (id, data) => { el(id).textContent = data ?? '—'; };
  let previewVisible = false, previewFailed = false, previewReady = false, previewHiddenByStaff = false, retryTimer = null;
  let currentStatus = 'ready', scanActive = false;
  let lastPreviewSignature = null, lastPreviewChange = Date.now(), lastPreviewRestart = 0;
  const probeCanvas = document.createElement('canvas');
  probeCanvas.width = 128; probeCanvas.height = 24;
  const probeContext = probeCanvas.getContext('2d', { willReadFrequently: true });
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
    el('camera-stream').crossOrigin = 'anonymous';
    el('camera-stream').src = previewUrl();
    el('camera-toggle').textContent = 'Hide live view';
  }
  function closePreview() {
    previewVisible = false;
    previewReady = false;
    clearTimeout(retryTimer);
    el('camera-stream').removeAttribute('src');
    el('camera-stream').hidden = true;
    el('camera-placeholder').hidden = false;
    el('scan-corners').hidden = true;
    el('camera-toggle').textContent = 'Show live camera';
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
    el('camera-placeholder').querySelector('small').textContent = 'No video from the local camera bridge. Start the bridge and check the ESP32-CAM Wi-Fi connection.';
    message('Camera preview unavailable. Check the IoT bridge, USB driver, and ESP32-CAM Wi-Fi/IP.');
    clearTimeout(retryTimer);
    retryTimer = setTimeout(() => { if (previewVisible) el('camera-stream').src = previewUrl(); }, 5000);
  });
  function watchPreview() {
    if (previewVisible && probeContext) {
      const now = Date.now(), stream = el('camera-stream');
      if (stream.naturalWidth > 0) {
        try {
          probeContext.drawImage(stream, 0, 0, 128, 24, 0, 0, 128, 24);
          const pixels = probeContext.getImageData(0, 0, 128, 24).data;
          let signature = 0;
          for (let i = 0; i < pixels.length; i += 4) {
            signature = ((signature * 31) + pixels[i] + pixels[i + 1] + pixels[i + 2]) >>> 0;
          }
          if (signature !== lastPreviewSignature) {
            lastPreviewSignature = signature;
            lastPreviewChange = now;
            previewReady = true;
            previewFailed = false;
            stream.hidden = false;
            el('camera-placeholder').hidden = true;
          }
        } catch (_) { /* The image error handler still retries if a browser blocks pixel checks. */ }
      }
      if (now - lastPreviewChange > 9000 && now - lastPreviewRestart > 9000) {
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
      currentStatus = data.status;
      scanActive = !!data.camera_active;
      if (localWebsite && !previewVisible && !previewHiddenByStaff) openPreview();
      const scanningLive = !patient && (previewReady || !!data.camera_online);
      el('camera-status').textContent = previewReady || (!previewVisible && data.camera_online) ? 'Camera online' : 'Camera reconnecting…';
      el('camera-frame').classList.toggle('is-idle', previewVisible && scanningLive && !data.qr_visible);
      el('camera-idle').hidden = !previewVisible || !scanningLive || !!data.qr_visible;
      el('scan-corners').hidden = !previewVisible || !scanningLive;
      el('scan-status').textContent = scanningLive ? (previewVisible ? 'Scanning booking QR live' : 'Scanning QR in background') : scanActive ? 'Waiting for camera video…' : patient ? 'QR accepted · queue ' + (patient.queue_number || 'pending') : previewReady ? 'Live view · QR scan paused' : 'Waiting for camera video…';
      el('sensor-status').textContent = data.sensor_online ? 'ESP32 connected' : 'ESP32 offline';
      el('height-ready').textContent = data.sensor_online ? (data.height_prototype_mode ? 'HC-SR04: object prototype' : data.height_calibrated ? 'HC-SR04: calibrated' : 'HC-SR04: calibrate height') : 'HC-SR04: offline';
      const liveDemoHeight = data.sensor_online && data.height_prototype_mode ? data.prototype_demo_height_cm : null;
      const demoHeight = liveDemoHeight ?? patient?.prototype_demo_height_cm ?? null;
      el('height-label').textContent = data.height_prototype_mode ? 'DEMO HEIGHT' : 'HEIGHT';
      el('live-height-label').textContent = data.height_prototype_mode ? 'Scaled prototype demo' : 'Live height';
      el('measurement-help').textContent = data.height_prototype_mode
        ? `Prototype estimate: after activating, remove the test object briefly so the sensor reads the empty surface. Then place it back. 135 + 4 × ${data.live_height_cm ?? '—'} cm = ${demoHeight ?? 'waiting for object'} cm. This is stored as patient height with a prototype source label, not as a measured body height.`
        : 'After activation, ask the patient to step away, then stand still under the height sensor. Height can be saved after calibration; BMI appears when weight is available.';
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
        const row = arrivalBody.insertRow(); const cell = row.insertCell(); cell.colSpan = 9; cell.textContent = 'No bookings today.';
      } else arrivals.forEach(visit => {
        const row = arrivalBody.insertRow();
        [visit.slot, visit.name, visit.queue, visit.arrived_at, visit.scan_status, visit.sensor_status, visit.height_cm == null ? '—' : visit.height_cm + ' cm' + (visit.height_source === 'prototype_scaled' ? ' (prototype estimate)' : ''), visit.weight_kg == null ? '—' : visit.weight_kg + ' kg', visit.bmi ?? '—'].forEach(item => { row.insertCell().textContent = item ?? '—'; });
      });
      el('patient-empty').hidden = !!patient; el('patient-details').hidden = !patient;
      if (patient) {
        value('patient-name', patient.name); value('queue-number', patient.queue_number);
        value('appointment-id', '#' + patient.appointment_id);
        value('height', demoHeight !== null ? `${demoHeight} demo` : patient.height_cm); value('weight', patient.weight_kg); value('bmi', patient.bmi);
      } else { ['height','weight','bmi'].forEach(id => value(id, null)); }
      el('activate-sensors').disabled = !patient || !data.sensor_online || (!data.height_calibrated && !data.height_prototype_mode) || data.sensor_active || data.status === 'done';
      if (previewFailed) message('Camera preview unavailable. Check the IoT bridge, USB driver, and ESP32-CAM Wi-Fi/IP.');
      else if (data.camera_active && !data.camera_online && !previewReady) message('ESP32-CAM offline. Start the IoT bridge and check the camera Wi-Fi/IP.');
      else if (data.status === 'measuring') message(data.height_prototype_mode ? 'Prototype active. Clear the sensor, then hold the test object steady under it.' : 'Sensors active. Ask the patient to step away, then stand still under the height sensor.');
      else if (data.status === 'done') message(patient?.height_source === 'prototype_scaled' ? 'Prototype height estimate saved in the patient record and labelled for patient, doctor and admin. Weight and BMI remain pending.' : 'Measurements saved and shared with doctor, admin and patient.');
      else if (data.status === 'scanned') message(!data.sensor_online ? 'QR accepted. Connect the sensor ESP32 by USB.' : data.height_prototype_mode ? 'QR accepted. Activate the sensor to save a labelled prototype height estimate.' : !data.height_calibrated ? 'QR accepted. Calibrate HC-SR04 before recording a patient.' : 'QR accepted. Check the patient details, then activate sensors.');
      else message('Waiting for a booking QR scan.');
    } catch (error) { message(error.message); }
  }
  async function action(url) {
    try {
      const response = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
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
  el('activate-sensors').addEventListener('click', () => action(root.dataset.activateUrl));
  el('reset-station').addEventListener('click', () => action(root.dataset.resetUrl));
  async function poll() {
    if (!document.hidden) await refresh();
    setTimeout(poll, 15000);
  }
  poll();
});
