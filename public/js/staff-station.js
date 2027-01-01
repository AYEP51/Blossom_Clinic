document.addEventListener('DOMContentLoaded', () => {
  const root = document.body, token = document.querySelector('meta[name="csrf-token"]').content;
  const localWebsite = ['127.0.0.1', 'localhost', '::1'].includes(window.location.hostname);
  const isMobileDevice = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
  const el = id => document.getElementById(id);
  const message = text => { el('station-message').textContent = text; };
  const value = (id, data) => { el(id).textContent = data ?? '—'; };
  let previewVisible = false, previewFailed = false, previewReady = false, previewHiddenByStaff = false, retryTimer = null;
  let currentStatus = 'ready', scanActive = false, selectedSlotFilter = '', selectedSessionFilter = 'all', lastSlotWindows = [], lastAllBookings = [];
  let sensorRequestPending = false, localMeasurementStep = null, localStepAt = 0, currentAppointment = null, currentAppointmentKey = null, loadedFormAppointment = null;
  let dismissedScreeningAppointmentId = null, manualEditingAppointment = null, refreshSeq = 0;
  let audioCtx = null, soundEnabled = true, lastHandledScanEventId = null, previewAlive = null, toastTimer = null;
  let localBridgeReachable = localWebsite ? true : null, previewMode = null, cloudRelayTimer = null, cloudFrameAvailable = false;
  let liveStreamUrl = null, activeTunnelUrl = null, tunnelRetryCount = 0;
  let activeVideoWs = null, wsVideoFrames = [], wsDecodeBusy = false, wsGotFrame = false, wsFallbackTimer = null, wsGeneration = 0;
  let mjpegFallbackTimer = null;
  const RESERVED_TUNNEL_SUBS = new Set(['api', 'www', 'update', 'dash', 'developers', 'blog', 'support', 'status', 'cdn', 'argotunnel']);
  function isValidTunnelUrl(raw) {
    if (!raw || typeof raw !== 'string') return false;
    try {
      const u = new URL(raw);
      if (u.protocol !== 'https:' || u.pathname !== '/preview') return false;
      const m = u.hostname.toLowerCase().match(/^([a-z0-9]+(?:-[a-z0-9]+){2,})\.trycloudflare\.com$/);
      if (!m || RESERVED_TUNNEL_SUBS.has(m[1])) return false;
      return true;
    } catch (_) {
      return false;
    }
  }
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
    waiting_sensor: ['Sensor active · waiting for USB sensor', 'Connect the height & weight sensor USB. The reading will continue automatically.'],
    clear_surface: ['Sensor active · clear the scale & surface', 'Remove any object from the scale under the sensor for a few seconds to tare & learn the empty baseline.'],
    place_object: ['Ready · place the object on the scale', 'Empty baseline recorded. Place the object flat on the 20kg scale directly under the height sensor.'],
    hold_object: ['Object detected · hold steady', 'Keep the object still on the scale until height, weight & BMI are saved.'],
    measure_height: ['Sensor active · measuring height & weight', 'Keep the patient still on the scale under the calibrated sensor.'],
    saved: ['Measurement saved', 'Height, weight & BMI have been saved for this visit.'],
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
  function setFieldValue(id, val) {
    const node = el(id);
    if (!node) return;
    node.value = val ?? '';
  }
  function setSelectValue(id, val, fallback = '') {
    const node = el(id);
    if (!node) return;
    const desired = val !== null && val !== undefined && String(val).trim() !== '' ? String(val) : fallback;
    if (desired && !Array.from(node.options).some(opt => opt.value === desired)) {
      const opt = document.createElement('option');
      opt.value = desired;
      opt.textContent = desired;
      node.append(opt);
    }
    node.value = desired;
  }
  let cloudAbortController = null, lastCloudEtag = '', activeCloudBlobUrl = null, cloudFrameTimes = [];
  function stopCloudRelay() {
    if (cloudRelayTimer) { clearTimeout(cloudRelayTimer); cloudRelayTimer = null; }
    if (cloudAbortController) { try { cloudAbortController.abort(); } catch (_) {} cloudAbortController = null; }
    if (activeCloudBlobUrl) {
      try { URL.revokeObjectURL(activeCloudBlobUrl); } catch (_) {}
      activeCloudBlobUrl = null;
    }
    cloudFrameTimes = [];
  }
  async function fetchCloudFrame() {
    if (!previewVisible || previewMode !== 'cloud') return;
    const frameBase = root.dataset.cameraFrameUrl;
    if (!frameBase) return;
    const controller = new AbortController();
    cloudAbortController = controller;
    const timeoutId = setTimeout(() => { try { controller.abort(); } catch (_) {} }, 3500);
    let nextDelay = 25;
    try {
      const headers = { Accept: 'image/jpeg' };
      if (lastCloudEtag) headers['If-None-Match'] = lastCloudEtag;
      const res = await fetch(`${frameBase}?t=${Date.now()}`, {
        headers,
        cache: 'no-store',
        signal: controller.signal,
      });
      clearTimeout(timeoutId);
      if (!previewVisible || previewMode !== 'cloud') return;
      if (res.status === 304) {
        nextDelay = 45;
      } else if (res.status === 200) {
        const etag = res.headers.get('ETag');
        if (etag) lastCloudEtag = etag;
        const blob = await res.blob();
        if (!previewVisible || previewMode !== 'cloud') return;
        if (blob && blob.size >= 400) {
          const nextUrl = URL.createObjectURL(blob);
          const prevUrl = activeCloudBlobUrl;
          const stream = el('camera-stream');
          activeCloudBlobUrl = nextUrl;
          stream.onload = () => {
            if (prevUrl && prevUrl !== nextUrl) {
              try { URL.revokeObjectURL(prevUrl); } catch (_) {}
            }
          };
          stream.src = nextUrl;
          stream.hidden = false;
          el('camera-placeholder').hidden = true;
          if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
          const nowMs = performance.now();
          cloudFrameTimes.push(nowMs);
          while (cloudFrameTimes.length > 0 && nowMs - cloudFrameTimes[0] > 2000) {
            cloudFrameTimes.shift();
          }
          const fps = cloudFrameTimes.length >= 2
            ? Math.round(((cloudFrameTimes.length - 1) / Math.max(0.15, (nowMs - cloudFrameTimes[0]) / 1000)) * 10) / 10
            : 0;
          if (el('camera-fps-pill')) {
            el('camera-fps-pill').hidden = false;
            el('camera-fps-pill').textContent = fps > 0 ? `CLOUD LIVE · ${fps.toFixed(1)} FPS` : 'CLOUD LIVE';
          }
          el('camera-status').textContent = 'Live via Cloud Relay';
          el('scan-status').textContent = 'Live view from Reception PC camera (Cloud Relay).';
          previewFailed = false;
          previewReady = true;
          nextDelay = 25;
        } else {
          nextDelay = 120;
        }
      } else if (res.status === 204) {
        if (!previewReady) {
          el('camera-stream').hidden = true;
          el('camera-placeholder').hidden = false;
          const small = el('camera-placeholder').querySelector('small');
          if (small) small.textContent = 'Waiting for Reception PC camera to publish a live snapshot…';
          el('camera-status').textContent = 'Waiting for PC camera';
        }
        nextDelay = 350;
      } else {
        nextDelay = 350;
      }
    } catch (_) {
      clearTimeout(timeoutId);
      if (!previewVisible || previewMode !== 'cloud') return;
      if (!previewReady) {
        el('camera-stream').hidden = true;
        el('camera-placeholder').hidden = false;
        const small = el('camera-placeholder').querySelector('small');
        if (small) small.textContent = 'Reconnecting to Reception PC camera…';
        el('camera-status').textContent = 'Waiting for PC camera';
      }
      nextDelay = 350;
    } finally {
      if (cloudAbortController === controller) cloudAbortController = null;
    }
    if (previewVisible && previewMode === 'cloud') {
      cloudRelayTimer = setTimeout(fetchCloudFrame, nextDelay);
    }
  }
  function startCloudRelay() {
    stopCloudRelay();
    previewMode = 'cloud';
    previewVisible = true;
    previewFailed = false;
    el('camera-label').textContent = 'Hide live view';
    el('scan-corners').hidden = false;
    el('camera-status').textContent = 'Connecting relay…';
    fetchCloudFrame();
  }
  async function probeLocalBridgeQuick() {
    const source = el('camera-toggle').dataset.previewUrl;
    if (!source) return false;
    try {
      const url = new URL(source);
      url.pathname = '/sync-status';
      const res = await fetch(url, { cache: 'no-store', signal: AbortSignal.timeout(450) });
      localBridgeReachable = res.ok;
      return res.ok;
    } catch (_) {
      localBridgeReachable = false;
      return false;
    }
  }
  function tunnelPreviewUrl(baseUrl) {
    const url = new URL(baseUrl);
    url.searchParams.set('retry', String(Date.now()));
    return url.href;
  }
  function stopWebSocketVideo() {
    wsGeneration += 1;
    if (wsFallbackTimer) { clearTimeout(wsFallbackTimer); wsFallbackTimer = null; }
    if (activeVideoWs) {
      const ws = activeVideoWs;
      activeVideoWs = null;
      try { ws.onopen = null; ws.onmessage = null; ws.onerror = null; ws.onclose = null; ws.close(); } catch (_) {}
    }
    wsVideoFrames = [];
    wsDecodeBusy = false;
    wsGotFrame = false;
    const canvas = el('camera-canvas');
    if (canvas) canvas.hidden = true;
  }
  function buildWsVideoUrl(httpBaseUrl) {
    const url = new URL(httpBaseUrl);
    url.protocol = url.protocol === 'https:' ? 'wss:' : 'ws:';
    url.pathname = '/ws-video';
    url.searchParams.set('t', String(Date.now()));
    return url.href;
  }
  function stopMjpegFallbackTimer() {
    if (mjpegFallbackTimer) { clearTimeout(mjpegFallbackTimer); mjpegFallbackTimer = null; }
  }
  function fallbackToMjpeg(httpBaseUrl, isTunnel) {
    if (!previewVisible) return;
    stopWebSocketVideo();
    stopMjpegFallbackTimer();
    previewMode = isTunnel ? 'tunnel' : 'local';
    previewFailed = false;
    previewReady = false;
    const stream = el('camera-stream');
    stream.hidden = false;
    el('camera-placeholder').hidden = true;
    if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
    el('scan-corners').hidden = !isTunnel;
    el('camera-status').textContent = 'Connecting live video…';
    stream.src = isTunnel ? tunnelPreviewUrl(httpBaseUrl) : previewUrl();
    el('camera-label').textContent = 'Hide live view';
    if (isTunnel) {
      mjpegFallbackTimer = setTimeout(() => {
        if (previewVisible && previewMode === 'tunnel' && !previewReady) {
          startCloudRelay();
        }
      }, 5000);
    }
  }
  function openWebSocketVideo(httpBaseUrl, isTunnel) {
    if (!httpBaseUrl) return;
    if (typeof window.WebSocket !== 'function' || typeof window.createImageBitmap !== 'function') {
      fallbackToMjpeg(httpBaseUrl, isTunnel);
      return;
    }
    stopCloudRelay();
    stopWebSocketVideo();
    stopMjpegFallbackTimer();
    const myGen = wsGeneration;
    previewMode = isTunnel ? 'tunnel' : 'local';
    activeTunnelUrl = isTunnel ? httpBaseUrl : null;
    previewVisible = true;
    previewFailed = false;
    previewReady = false;
    wsGotFrame = false;
    wsVideoFrames = [];
    lastPreviewSignature = null;
    lastPreviewChange = Date.now();
    const stream = el('camera-stream');
    const canvas = el('camera-canvas');
    if (stream) { stream.removeAttribute('src'); stream.hidden = true; }
    if (canvas) canvas.hidden = true;
    el('camera-placeholder').hidden = false;
    if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
    el('scan-corners').hidden = false;
    el('camera-status').textContent = 'Connecting live video…';
    el('camera-label').textContent = 'Hide live view';

    let ws;
    try {
      ws = new WebSocket(buildWsVideoUrl(httpBaseUrl));
    } catch (_) {
      fallbackToMjpeg(httpBaseUrl, isTunnel);
      return;
    }
    ws.binaryType = 'blob';
    activeVideoWs = ws;

    // If WebSocket handshake or first frame stalls, seamlessly fall back to HTTP/1.1 chunked MJPEG.
    wsFallbackTimer = setTimeout(() => {
      if (myGen === wsGeneration && previewVisible && !wsGotFrame) {
        fallbackToMjpeg(httpBaseUrl, isTunnel);
      }
    }, isTunnel ? 4500 : 2500);

    ws.onmessage = async (event) => {
      if (myGen !== wsGeneration || !previewVisible) return;
      if (!(event.data instanceof Blob) || event.data.size < 400) return;
      // Drop stale frame if GPU decoder is still painting previous frame.
      if (wsDecodeBusy) return;
      wsDecodeBusy = true;
      try {
        const bitmap = await createImageBitmap(event.data);
        if (myGen !== wsGeneration || !previewVisible) { bitmap.close?.(); return; }
        const target = el('camera-canvas');
        if (target) {
          if (target.width !== bitmap.width || target.height !== bitmap.height) {
            target.width = bitmap.width;
            target.height = bitmap.height;
          }
          const ctx = target.getContext('2d', { alpha: false });
          if (ctx) ctx.drawImage(bitmap, 0, 0, target.width, target.height);
          target.hidden = false;
        }
        bitmap.close?.();
        if (!wsGotFrame) {
          wsGotFrame = true;
          clearTimeout(wsFallbackTimer);
          wsFallbackTimer = null;
          el('camera-placeholder').hidden = true;
          if (stream) stream.hidden = true;
        }
        if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
        previewFailed = false;
        previewReady = true;
        tunnelRetryCount = 0;
        lastPreviewChange = Date.now();
        const nowMs = performance.now();
        wsVideoFrames.push(nowMs);
        while (wsVideoFrames.length > 0 && nowMs - wsVideoFrames[0] > 2000) {
          wsVideoFrames.shift();
        }
        const fps = wsVideoFrames.length >= 2
          ? Math.round(((wsVideoFrames.length - 1) / Math.max(0.15, (nowMs - wsVideoFrames[0]) / 1000)) * 10) / 10
          : 0;
        const fpsPill = el('camera-fps-pill');
        if (fpsPill) {
          fpsPill.hidden = false;
          fpsPill.textContent = fps > 0 ? `LIVE VIDEO · ${fps.toFixed(1)} FPS` : 'LIVE VIDEO';
        }
        el('camera-status').textContent = isTunnel ? 'Live Video · Online' : 'Camera online';
        el('scan-status').textContent = isTunnel
          ? 'Real-time ESP32-CAM video · Auto-detecting Blossom Clinic QRs'
          : (scanActive ? 'Scanning booking QR live' : 'Live view · QR scan paused');
      } catch (_) {
        // Ignore single corrupted blob and keep video flowing.
      } finally {
        wsDecodeBusy = false;
      }
    };
    const handleDrop = () => {
      if (myGen !== wsGeneration || !previewVisible || activeVideoWs !== ws) return;
      clearTimeout(wsFallbackTimer);
      wsFallbackTimer = null;
      activeVideoWs = null;
      if (!wsGotFrame) {
        fallbackToMjpeg(httpBaseUrl, isTunnel);
        return;
      }
      if (isTunnel) {
        if (tunnelRetryCount < 2 && liveStreamUrl) {
          tunnelRetryCount += 1;
          el('camera-status').textContent = 'Reconnecting live video…';
          if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = false;
          clearTimeout(retryTimer);
          retryTimer = setTimeout(() => {
            if (previewVisible && liveStreamUrl) openWebSocketVideo(liveStreamUrl, true);
          }, 1200);
          return;
        }
        fallbackToMjpeg(httpBaseUrl, true);
      } else {
        el('camera-status').textContent = 'Reconnecting camera…';
        if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = false;
        clearTimeout(retryTimer);
        retryTimer = setTimeout(() => {
          if (previewVisible && el('camera-toggle').dataset.previewUrl) openWebSocketVideo(el('camera-toggle').dataset.previewUrl, false);
        }, 1200);
      }
    };
    ws.onerror = handleDrop;
    ws.onclose = handleDrop;
  }
  function openTunnelPreview(url) {
    if (!url) return;
    openWebSocketVideo(url, true);
  }
  function openDirectPreview() {
    const base = el('camera-toggle').dataset.previewUrl;
    if (!base) return;
    openWebSocketVideo(base, false);
  }
  async function openPreview() {
    if (!el('camera-toggle').dataset.previewUrl && !root.dataset.cameraFrameUrl && !liveStreamUrl) return;
    if (previewVisible) return;
    if (localWebsite || localBridgeReachable === true) {
      openDirectPreview();
      return;
    }
    if (liveStreamUrl) {
      tunnelRetryCount = 0;
      openTunnelPreview(liveStreamUrl);
      return;
    }
    if (isMobileDevice || cloudFrameAvailable || localBridgeReachable === false) {
      startCloudRelay();
      return;
    }
    el('camera-status').textContent = 'Connecting live video…';
    const isLocal = await probeLocalBridgeQuick();
    if (previewHiddenByStaff) return;
    if (isLocal) openDirectPreview();
    else if (liveStreamUrl) openTunnelPreview(liveStreamUrl);
    else startCloudRelay();
  }
  function closePreview() {
    stopWebSocketVideo();
    stopMjpegFallbackTimer();
    stopCloudRelay();
    previewMode = null;
    activeTunnelUrl = null;
    tunnelRetryCount = 0;
    previewVisible = false;
    previewReady = false;
    clearTimeout(retryTimer);
    el('camera-stream').removeAttribute('src');
    el('camera-stream').hidden = true;
    if (el('camera-canvas')) el('camera-canvas').hidden = true;
    el('camera-placeholder').hidden = false;
    el('scan-corners').hidden = true;
    if (el('camera-fps-pill')) el('camera-fps-pill').hidden = true;
    el('camera-label').textContent = 'Show live camera';
  }
  el('camera-stream').addEventListener('load', () => {
    if (previewMode === 'cloud') return;
    stopMjpegFallbackTimer();
    previewFailed = false;
    previewReady = true;
    tunnelRetryCount = 0;
    clearTimeout(retryTimer);
    if (previewVisible) {
      el('camera-stream').hidden = false;
      el('camera-placeholder').hidden = true;
      if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = true;
      if (el('camera-fps-pill')) {
        el('camera-fps-pill').hidden = false;
        if (previewMode === 'tunnel' && !el('camera-fps-pill').textContent.includes('FPS')) {
          el('camera-fps-pill').textContent = 'LIVE VIDEO';
        }
      }
      el('camera-status').textContent = previewMode === 'tunnel' ? 'Live Video · Online' : 'Camera online';
      el('scan-status').textContent = previewMode === 'tunnel'
        ? 'Live ESP32-CAM video · Auto-detecting Blossom Clinic QRs'
        : (scanActive ? 'Scanning booking QR live' : 'Live view · QR scan paused');
    }
  });
  el('camera-stream').addEventListener('error', () => {
    if (!previewVisible || previewMode === 'cloud' || activeVideoWs) return;
    previewFailed = true;
    previewReady = false;
    if (previewMode === 'tunnel') {
      if (tunnelRetryCount < 2 && liveStreamUrl) {
        tunnelRetryCount += 1;
        el('camera-status').textContent = 'Reconnecting live video…';
        clearTimeout(retryTimer);
        retryTimer = setTimeout(() => {
          if (previewVisible && previewMode === 'tunnel' && liveStreamUrl) {
            previewFailed = false;
            el('camera-stream').src = tunnelPreviewUrl(liveStreamUrl);
          }
        }, 1500);
        return;
      }
      startCloudRelay();
      return;
    }
    if (!localWebsite) {
      if (liveStreamUrl) openTunnelPreview(liveStreamUrl);
      else startCloudRelay();
      return;
    }
    const stream = el('camera-stream');
    if (stream.naturalWidth > 0 && el('camera-reconnect-pill')) {
      el('camera-reconnect-pill').hidden = false;
    } else {
      stream.hidden = true;
      el('camera-placeholder').hidden = false;
      el('camera-placeholder').querySelector('small').textContent = 'Reconnecting to the local camera bridge…';
    }
    el('camera-status').textContent = 'Reconnecting…';
    clearTimeout(retryTimer);
    retryTimer = setTimeout(() => { if (previewVisible && previewMode === 'local') { previewFailed = false; stream.src = previewUrl(); } }, 1500);
  });
  function watchPreview() {
    if (previewVisible && previewMode === 'tunnel' && activeVideoWs && wsGotFrame) {
      if (Date.now() - lastPreviewChange > 12000) {
        if (tunnelRetryCount < 2 && liveStreamUrl) {
          tunnelRetryCount += 1;
          lastPreviewChange = Date.now();
          el('camera-status').textContent = 'Reconnecting live video…';
          if (el('camera-reconnect-pill')) el('camera-reconnect-pill').hidden = false;
          openWebSocketVideo(liveStreamUrl, true);
        } else {
          startCloudRelay();
        }
      }
    } else if (previewVisible && previewMode === 'local' && !activeVideoWs) {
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
    const mySeq = ++refreshSeq;
    try {
      const response = await fetch(root.dataset.statusUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok) throw new Error('Session unavailable. Refresh or sign in again.');
      const data = await response.json(), patient = data.patient;
      if (mySeq !== refreshSeq) return;
      if (!manualEditingAppointment && (currentAppointment !== patient?.appointment_id || currentStatus !== data.status)) {
        if (currentAppointment !== patient?.appointment_id) {
          dismissedScreeningAppointmentId = null;
        }
        localMeasurementStep = null;
        currentAppointment = patient?.appointment_id;
        currentAppointmentKey = patient?.appointment_route_key ?? null;
      }
      cloudFrameAvailable = !!data.cloud_frame_available;
      liveStreamUrl = isValidTunnelUrl(data.live_stream_url) ? data.live_stream_url : null;
      currentStatus = data.status;
      scanActive = !!data.camera_active;
      if ((localWebsite || localBridgeReachable === true) && !previewVisible && !previewHiddenByStaff) {
        openPreview();
      } else if (previewVisible && previewMode === 'cloud' && liveStreamUrl && !previewHiddenByStaff) {
        // Automatically upgrade fallback preview into TRUE live MJPEG video stream!
        tunnelRetryCount = 0;
        openTunnelPreview(liveStreamUrl);
      } else if (previewVisible && previewMode === 'tunnel' && liveStreamUrl && liveStreamUrl !== activeTunnelUrl) {
        tunnelRetryCount = 0;
        openTunnelPreview(liveStreamUrl);
      }
      const scanningLive = ['ready', 'paused', 'done'].includes(data.status) && (previewReady || !!data.camera_online);
      if (previewMode === 'tunnel') {
        el('camera-status').textContent = previewReady ? 'Live Video · Online' : 'Connecting live video…';
      } else if (previewMode === 'cloud') {
        el('camera-status').textContent = previewReady ? 'Backup Live Preview' : (liveStreamUrl ? 'Upgrading to live video…' : (cloudFrameAvailable ? 'Loading backup view…' : 'Waiting for PC camera'));
      } else {
        el('camera-status').textContent = previewReady || (!previewVisible && data.camera_online) ? 'Camera online' : (liveStreamUrl ? 'Live video ready' : (localBridgeReachable === false ? (cloudFrameAvailable ? 'Backup view ready' : 'Reception PC offline') : 'Camera reconnecting…'));
      }
      el('camera-idle').hidden = true;
      el('scan-corners').hidden = !previewVisible;
      el('scan-status').textContent = scanningLive ? (previewVisible ? 'Live camera ready · Only Blossom Clinic booking QRs (BC-...) are scanned.' : 'Scanning Blossom Clinic QRs in background') : scanActive ? 'Waiting for camera video…' : patient ? 'QR accepted · queue ' + (patient.queue_number || 'pending') : previewReady ? 'Live view active · Only Blossom Clinic QRs (BC-...) accepted' : 'Waiting for camera video…';
      el('sensor-status').textContent = data.sensor_online ? 'ESP32 connected' : 'ESP32 offline';
      const hcConnected = !!data.sensor_online;
      const hxConnected = !!(data.sensor_online && data.weight_connected);
      const hcEl = el('height-ready');
      if (hcEl) {
        hcEl.textContent = hcConnected
          ? ((data.height_prototype_mode || data.height_calibrated) ? 'HC-SR04: connected' : 'HC-SR04: connected (calibrate)')
          : 'HC-SR04: offline';
        hcEl.classList.toggle('is-connected', hcConnected);
        hcEl.classList.toggle('is-offline', !hcConnected);
      }
      const liveDemoHeight = data.sensor_online && data.height_prototype_mode ? data.prototype_demo_height_cm : null;
      const liveDemoWeight = data.sensor_online && data.weight_connected && data.height_prototype_mode ? data.prototype_demo_weight_kg : null;
      const demoHeight = liveDemoHeight ?? patient?.prototype_demo_height_cm ?? null;
      el('height-label').textContent = 'HEIGHT';
      el('live-height-label').textContent = 'Live height';
      el('measurement-help').textContent = data.status === 'scanned'
        ? 'Press Activate sensors, then clear the scale beneath the height sensor.'
        : data.status === 'measuring' ? 'Follow the sensor status above.'
          : data.status === 'done' ? (patient?.weight_kg != null ? 'Height, weight & BMI have been saved for this visit.' : 'Height has been saved for this visit.')
            : 'Scan a booking QR first.';
      el('measurement-stage').textContent = data.status === 'scanned' ? 'QR saved · ready to activate sensor'
        : data.status === 'measuring' ? (data.sensor_online ? 'Sensor active · checking measurement stage…' : 'Sensor active · waiting for USB sensor')
          : data.status === 'done' ? 'Measurement saved'
            : 'Scan a booking QR to begin.';
      showMeasurementStep();
      const hxEl = el('weight-ready');
      if (hxEl) {
        hxEl.textContent = hxConnected
          ? ((data.height_prototype_mode || data.weight_calibrated) ? 'HX711: connected' : 'HX711: connected (calibrate)')
          : 'HX711: offline';
        hxEl.classList.toggle('is-connected', hxConnected);
        hxEl.classList.toggle('is-offline', !hxConnected);
      }
      value('live-height', data.height_prototype_mode ? liveDemoHeight : data.sensor_online ? data.live_height_cm : null);
      value('live-weight', hxConnected ? (data.height_prototype_mode ? (liveDemoWeight ?? data.live_weight_kg) : data.live_weight_kg) : null);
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
      if (manualEditingAppointment) {
        const latestMatch = (patient && patient.appointment_id === manualEditingAppointment.appointment_id)
          ? patient
          : lastAllBookings.find(v => v.appointment_id === manualEditingAppointment.appointment_id);
        if (latestMatch) {
          manualEditingAppointment = {
            ...manualEditingAppointment,
            height_cm: latestMatch.height_cm,
            height_source: latestMatch.height_source,
            prototype_demo_height_cm: latestMatch.prototype_demo_height_cm,
            weight_kg: latestMatch.weight_kg,
            bmi: latestMatch.bmi,
            screening: latestMatch.screening || manualEditingAppointment.screening || {},
            slot_label: latestMatch.slot_label || latestMatch.slot || manualEditingAppointment.slot_label,
            date_time_label: latestMatch.date_time_label || manualEditingAppointment.date_time_label,
            queue_number: latestMatch.queue_number || latestMatch.queue || manualEditingAppointment.queue_number,
          };
        }
        const editDemoHeight = (data.sensor_online && data.height_prototype_mode && patient?.appointment_id === manualEditingAppointment.appointment_id)
          ? data.prototype_demo_height_cm
          : (manualEditingAppointment.prototype_demo_height_cm ?? null);
        el('patient-empty').hidden = true;
        el('patient-details').hidden = false;
        value('patient-name', manualEditingAppointment.name);
        value('queue-number', manualEditingAppointment.queue_number);
        value('appointment-id', '#' + manualEditingAppointment.appointment_id);
        value('patient-slot', manualEditingAppointment.date_time_label || manualEditingAppointment.slot_label || 'Today');
        const typeEl = el('patient-service-type');
        typeEl.textContent = manualEditingAppointment.service_type_label || 'Outpatient';
        typeEl.className = 'visit-type-pill ' + (manualEditingAppointment.service_type === 'medical_checkup' ? 'is-checkup' : 'is-outpatient');
        value('height', manualEditingAppointment.height_cm ?? editDemoHeight);
        value('weight', manualEditingAppointment.weight_kg);
        value('bmi', manualEditingAppointment.bmi);
        updateBmiBadge(manualEditingAppointment.bmi);
        renderScreeningPanel(manualEditingAppointment, false);
      } else {
        el('patient-empty').hidden = !!patient; el('patient-details').hidden = !patient;
        if (patient) {
          value('patient-name', patient.name); value('queue-number', patient.queue_number);
          value('appointment-id', '#' + patient.appointment_id);
          value('patient-slot', patient.date_time_label || patient.slot_label || 'Today');
          const typeEl = el('patient-service-type');
          typeEl.textContent = patient.service_type_label || 'Outpatient';
          typeEl.className = 'visit-type-pill ' + (patient.service_type === 'medical_checkup' ? 'is-checkup' : 'is-outpatient');
          value('height', patient.height_cm ?? demoHeight); value('weight', patient.weight_kg); value('bmi', patient.bmi);
          updateBmiBadge(patient.bmi);
          renderScreeningPanel(patient);
        } else {
          ['height','weight','bmi'].forEach(id => value(id, null));
          updateBmiBadge(null);
          loadedFormAppointment = null;
          renderScreeningPanel(null);
        }
      }
      // Let staff arm the measurement after a valid QR even if USB is
      // reconnecting; the bridge will save the reading when it returns.
      el('activate-sensors').disabled = sensorRequestPending || !patient || (!data.height_calibrated && !data.height_prototype_mode) || ['measuring', 'done'].includes(data.status);
      el('activate-label').textContent = sensorRequestPending ? 'Activating…' : data.status === 'measuring' ? 'Sensors active' : data.status === 'done' ? 'Measurement saved' : 'Activate sensors';
      if (data.operations_open === false) {
        if (el('save-vital-signs-btn')) el('save-vital-signs-btn').disabled = true;
        document.querySelectorAll('[data-step-save]').forEach(btn => { btn.disabled = true; });
        if (el('screening-guidance')) el('screening-guidance').textContent = 'Clinic operations closed (10:30 PM – 8:00 AM). Queue resets until 8:00 AM.';
        message('Clinic operations closed (10:30 PM – 8:00 AM). Reopens at 8:00 AM.');
      } else {
        if (el('save-vital-signs-btn')) el('save-vital-signs-btn').disabled = false;
        document.querySelectorAll('[data-step-save]').forEach(btn => { btn.disabled = false; });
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
      else if (data.status === 'measuring') message('Sensors active. Clear the sensor, then hold steady for height & weight reading.');
      else if (data.status === 'done') message(patient?.weight_kg != null ? 'Height, weight & BMI saved and shared with doctor, admin and patient.' : patient?.height_source === 'prototype_scaled' ? 'Height saved in the patient record. Weight and BMI remain pending.' : 'Measurements saved and shared with doctor, admin and patient.');
      else if (data.status === 'scanned') message(!data.sensor_online ? 'QR accepted. Connect the sensor ESP32 by USB.' : (!data.height_calibrated && !data.height_prototype_mode) ? 'QR accepted. Calibrate HC-SR04 before recording a patient.' : 'QR accepted. Check the patient details, then activate sensors.');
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
      case 'in_progress':
        return ['called', 'in_consultation'].includes(visit.queue_status) || (visit.queue_status === 'completed' && visit.payment_status === 'pending');
      case 'completed':
        return visit.queue_status === 'completed';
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
      ['in_progress', 'Consult / Payment'],
      ['completed', 'Completed Today'],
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
  function formatCareSummary(visit) {
    const parts = [];
    if (visit.queue_status === 'completed') {
      parts.push('Completed');
    } else if (['called', 'in_consultation'].includes(visit.queue_status)) {
      parts.push('In Consultation');
    } else {
      parts.push(visit.care_status || 'Waiting');
    }
    if (visit.doctor_name) parts.push(visit.doctor_name);
    if (visit.payment_status) parts.push(visit.payment_status === 'paid' ? 'Paid' : 'Pay Pending');
    if (visit.completed_at) parts.push(visit.completed_at);
    return parts.join(' · ');
  }
  function appendActionButton(actionCell, visit) {
    const wrap = document.createElement('div');
    wrap.style.cssText = 'display:inline-flex;gap:4px;flex-wrap:nowrap;align-items:center;justify-content:flex-end;';
    if (!visit.can_resume && !visit.can_select) {
      actionCell.textContent = '—';
      return;
    }
    if (visit.can_resume) {
      const resumeBtn = document.createElement('button');
      resumeBtn.type = 'button';
      resumeBtn.className = 'resume-patient';
      resumeBtn.textContent = 'Resume height';
      resumeBtn.addEventListener('click', () => action(root.dataset.resumeUrl, { appointment_route_key: visit.appointment_route_key }));
      wrap.append(resumeBtn);
    }
    if (visit.can_select) {
      const hasSaved = !!(visit.screening && (visit.screening.temperature_done || visit.screening.completed_count > 0));
      const sensorMissing = visit.height_cm === null || visit.height_cm === undefined || String(visit.height_cm) === '';
      const screenBtn = document.createElement('button');
      screenBtn.type = 'button';
      screenBtn.className = 'resume-patient';
      screenBtn.textContent = ((manualEditingAppointment?.appointment_id === visit.appointment_id) || (currentAppointment === visit.appointment_id && dismissedScreeningAppointmentId !== visit.appointment_id))
        ? 'Editing'
        : (hasSaved ? 'View / Edit' : (sensorMissing ? 'Select / Sensor' : 'Screen'));
      screenBtn.addEventListener('click', async () => {
        refreshSeq += 1;
        dismissedScreeningAppointmentId = null;
        const snapshot = {
          name: visit.name,
          appointment_id: visit.appointment_id,
          appointment_route_key: visit.appointment_route_key,
          service_type: visit.service_type,
          service_type_label: visit.service_type_label,
          appointment_date: visit.appointment_date,
          appointment_time: visit.appointment_time,
          slot_label: visit.slot,
          date_time_label: visit.date_time_label,
          queue_number: visit.queue,
          height_cm: visit.height_cm,
          height_source: visit.height_source,
          prototype_demo_height_cm: visit.prototype_demo_height_cm,
          weight_kg: visit.weight_kg,
          bmi: visit.bmi,
          screening: visit.screening || {},
        };
        manualEditingAppointment = snapshot;
        currentAppointment = snapshot.appointment_id;
        currentAppointmentKey = snapshot.appointment_route_key || null;
        el('patient-empty').hidden = true;
        el('patient-details').hidden = false;
        value('patient-name', snapshot.name);
        value('queue-number', snapshot.queue_number);
        value('appointment-id', '#' + snapshot.appointment_id);
        value('patient-slot', snapshot.date_time_label || snapshot.slot_label || 'Today');
        const typeEl = el('patient-service-type');
        typeEl.textContent = snapshot.service_type_label || 'Outpatient';
        typeEl.className = 'visit-type-pill ' + (snapshot.service_type === 'medical_checkup' ? 'is-checkup' : 'is-outpatient');
        value('height', snapshot.height_cm);
        value('weight', snapshot.weight_kg);
        value('bmi', snapshot.bmi);
        renderScreeningPanel(snapshot, true);
        renderArrivalsTable();
        el('screening-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });

        try {
          const response = await fetch(root.dataset.selectUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ appointment_route_key: visit.appointment_route_key }),
          });
          const data = await response.json();
          if (manualEditingAppointment?.appointment_id !== snapshot.appointment_id) return;
          if (!response.ok) throw new Error(data.message || 'Unable to load patient.');
          message(data.message);
          if (data.patient) {
            manualEditingAppointment = data.patient;
            currentAppointment = data.patient.appointment_id;
            currentAppointmentKey = data.patient.appointment_route_key || currentAppointmentKey;
            renderScreeningPanel(data.patient, loadedFormAppointment !== data.patient.appointment_id);
          }
          await refresh();
        } catch (error) {
          message(error.message);
        }
      });
      wrap.append(screenBtn);
    }
    actionCell.append(wrap);
  }
  function appendDateTimeCell(row, visit) {
    const cell = row.insertCell();
    const dateEl = document.createElement('strong');
    dateEl.style.display = 'block';
    dateEl.style.whiteSpace = 'nowrap';
    dateEl.textContent = visit.appointment_date || 'Today';
    const timeEl = document.createElement('small');
    timeEl.style.display = 'block';
    timeEl.style.color = '#7a5f6e';
    timeEl.style.whiteSpace = 'nowrap';
    timeEl.textContent = visit.slot || visit.appointment_time || '—';
    cell.append(dateEl, timeEl);
  }
  const bmiClasses = ['bmi-underweight', 'bmi-normal', 'bmi-overweight', 'bmi-obese-1', 'bmi-obese-2'];
  const bmiChipClasses = ['bmi-chip-underweight', 'bmi-chip-normal', 'bmi-chip-overweight', 'bmi-chip-obese-1', 'bmi-chip-obese-2'];
  function classifyBmi(raw) {
    const val = Number(raw);
    if (!raw || !Number.isFinite(val) || val <= 0) return null;
    if (val < 18.5) return { label: 'Underweight', short: 'Underweight', cls: 'bmi-underweight', chip: 'bmi-chip-underweight' };
    if (val < 25.0) return { label: 'Normal', short: 'Normal', cls: 'bmi-normal', chip: 'bmi-chip-normal' };
    if (val < 30.0) return { label: 'Overweight', short: 'Overweight', cls: 'bmi-overweight', chip: 'bmi-chip-overweight' };
    if (val < 35.0) return { label: 'Obese (Class I)', short: 'Obese I', cls: 'bmi-obese-1', chip: 'bmi-chip-obese-1' };
    return { label: 'Obese (Class II+)', short: 'Obese II+', cls: 'bmi-obese-2', chip: 'bmi-chip-obese-2' };
  }
  function updateBmiBadge(raw) {
    const cat = classifyBmi(raw);
    const pill = el('bmi-category');
    const tile = el('bmi-tile');
    if (pill) {
      pill.classList.remove(...bmiClasses);
      if (cat) {
        pill.textContent = cat.short;
        pill.classList.add(cat.cls);
        pill.hidden = false;
      } else {
        pill.textContent = '';
        pill.hidden = true;
      }
    }
    if (tile) {
      tile.classList.remove(...bmiChipClasses);
      if (cat) tile.classList.add(cat.chip);
    }
  }
  function appendMetricsCell(row, visit) {
    const cell = row.insertCell();
    const metricsText = `${visit.height_cm == null ? '—' : visit.height_cm + ' cm'} / ${visit.weight_kg == null ? '—' : visit.weight_kg + ' kg'} / ${visit.bmi ?? '—'}`;
    const line = document.createElement('span');
    line.textContent = metricsText;
    cell.append(line);
    const cat = classifyBmi(visit.bmi);
    if (cat) {
      cell.append(' ');
      const pill = document.createElement('span');
      pill.className = 'bmi-pill ' + cat.cls;
      pill.textContent = cat.short;
      cell.append(pill);
    }
  }
  function createTempPill(scr) {
    const pill = document.createElement('span');
    if (scr?.temperature_done && scr.temperature_c !== null && scr.temperature_c !== undefined) {
      const val = Number(scr.temperature_c);
      const isHigh = scr.temperature_status === 'abnormal' || val >= 37.5;
      pill.className = 'staff-status-pill ' + (isHigh ? 'is-abnormal' : 'is-complete');
      pill.textContent = `${val.toFixed(1)} °C`;
    } else {
      pill.className = 'staff-status-pill is-muted';
      pill.textContent = 'Pending';
    }
    return pill;
  }
  function createCheckupStatusPill(visit) {
    const scr = visit.screening || {};
    const doneCount = [scr.vital_signs_done, scr.blood_test_done, scr.urine_done, scr.eye_test_done].filter(Boolean).length;
    const sensorMissing = visit.height_cm === null || visit.height_cm === undefined || String(visit.height_cm) === '';
    const pill = document.createElement('span');
    if (doneCount >= 4) {
      pill.className = 'staff-status-pill is-complete';
      pill.textContent = 'Complete';
    } else if (doneCount > 0) {
      pill.className = 'staff-status-pill is-progress';
      pill.textContent = `In Progress (${doneCount}/4)`;
    } else if (sensorMissing) {
      pill.className = 'staff-status-pill is-pending';
      pill.textContent = 'Awaiting Sensor';
    } else {
      pill.className = 'staff-status-pill is-pending';
      pill.textContent = 'Pending';
    }
    return pill;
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
        const row = outBody.insertRow(); const cell = row.insertCell(); cell.colSpan = 9; cell.textContent = 'No outpatient bookings matching this filter.';
      } else outpatientList.forEach(visit => {
        const row = outBody.insertRow();
        const scr = visit.screening;
        const metrics = `${visit.height_cm == null ? '—' : visit.height_cm + ' cm'} / ${visit.weight_kg == null ? '—' : visit.weight_kg + ' kg'} / ${visit.bmi ?? '—'}`;
        appendDateTimeCell(row, visit);
        [visit.queue || '—', visit.name, visit.scan_status, visit.sensor_status].forEach(item => { row.insertCell().textContent = item ?? '—'; });
        appendMetricsCell(row, visit);
        row.insertCell().append(createTempPill(scr));
        row.insertCell().textContent = formatCareSummary(visit);
        appendActionButton(row.insertCell(), visit);
      });
    }

    const chkBody = el('checkup-arrivals');
    if (chkBody) {
      chkBody.replaceChildren();
      if (!checkupList.length) {
        const row = chkBody.insertRow(); const cell = row.insertCell(); cell.colSpan = 10; cell.textContent = 'No medical checkup bookings matching this filter.';
      } else checkupList.forEach(visit => {
        const row = chkBody.insertRow();
        const scr = visit.screening;
        appendDateTimeCell(row, visit);
        [visit.queue || '—', visit.name, visit.scan_status, visit.sensor_status].forEach(item => { row.insertCell().textContent = item ?? '—'; });
        appendMetricsCell(row, visit);
        row.insertCell().append(createTempPill(scr));
        row.insertCell().append(createCheckupStatusPill(visit));
        row.insertCell().textContent = formatCareSummary(visit);
        appendActionButton(row.insertCell(), visit);
      });
    }
    window.lucide?.createIcons?.();
  }
  function renderScreeningPanel(patient, forcePopulate = false) {
    const wrap = el('screening-forms-wrap');
    const gate = el('screening-sensor-gate');
    const gateDesc = el('screening-gate-desc');
    const stepper = el('screening-stepper');
    const badge = el('screening-progress-badge');
    const extraVitals = el('checkup-extra-vitals');
    const checkupFields = el('checkup-vital-signs-fields');
    const outpatientBox = el('outpatient-handoff-box');
    const form = el('form-vital-signs');
    const formTitle = el('vital-signs-form-title');
    const saveBtn = el('save-vital-signs-btn');
    if (!patient) {
      wrap.hidden = true;
      if (gate) gate.hidden = true;
      stepper.replaceChildren();
      badge.textContent = 'Select or scan a patient';
      el('screening-guidance').textContent = 'Scan a booking QR, complete the height & weight sensor, then fill in Temperature / Screening.';
      return;
    }
    const isCheckup = patient.service_type === 'medical_checkup';
    const scr = patient.screening || {};
    const sensorDone = patient.height_cm !== null && patient.height_cm !== undefined && String(patient.height_cm) !== '';
    const hasExistingScreening = !!(scr.temperature_done || scr.vital_signs_done || scr.blood_test_done || scr.urine_done || scr.eye_test_done);

    const steps = isCheckup
      ? [
          ['QR Check-In', true],
          ['Measurement', sensorDone],
          ['Vital Signs', !!scr.vital_signs_done],
          ['Blood Test', !!scr.blood_test_done],
          ['Urine Test', !!scr.urine_done],
          ['Eye Test', !!scr.eye_test_done],
        ]
      : [
          ['QR Check-In', true],
          ['Measurement', sensorDone],
          ['Vital Signs', !!scr.vital_signs_done || !!scr.temperature_done],
        ];
    stepper.replaceChildren(...steps.map(([label, done]) => {
      const pill = document.createElement('span');
      pill.className = 'screening-pill' + (done ? ' done' : '');
      pill.textContent = (done ? '✓ ' : '') + label;
      return pill;
    }));

    // Keep form closed after Save or Cancel until staff explicitly clicks View / Edit or Screen.
    if (dismissedScreeningAppointmentId === patient.appointment_id && !forcePopulate) {
      wrap.hidden = true;
      if (gate) gate.hidden = true;
      badge.textContent = isCheckup
        ? `Medical Checkup · ${scr.completed_count ?? 0}/6`
        : `Outpatient · ${(scr.vital_signs_done || scr.temperature_done) ? 'Vital Signs Saved' : 'Pending'}`;
      return;
    }

    // Sensor-first gate: do NOT display Vital Signs / Blood / Urine / Eye inputs until sensor measurement is saved!
    if (!sensorDone && !hasExistingScreening) {
      wrap.hidden = true;
      if (gate) gate.hidden = false;
      if (gateDesc) {
        gateDesc.textContent = isCheckup
          ? 'Complete height & weight sensor measurement above to unlock the Vital Signs, Temperature, Blood, Urine & Eye Screening form.'
          : 'Complete height & weight sensor measurement above to unlock the Outpatient Vital Signs form (Temperature, SpO2, Pain Score, BP, Heart Rate & Pulse).';
      }
      badge.textContent = isCheckup ? 'Medical Checkup · Awaiting Sensor' : 'Outpatient · Awaiting Sensor';
      el('screening-guidance').textContent = isCheckup
        ? 'Flow: QR Check-In → Height & Weight Sensor → Vital Signs & Screening.'
        : 'Flow: QR Check-In → Height & Weight Sensor → Vital Signs.';
      return;
    }

    if (gate) gate.hidden = true;
    wrap.hidden = false;
    // Restore ALL Vital Signs fields for BOTH Outpatient and Medical Checkup; Blood/Urine/Eye remain Checkup-only.
    if (extraVitals) {
      extraVitals.hidden = false;
      extraVitals.style.display = 'grid';
      extraVitals.querySelectorAll('input, select').forEach((field) => {
        field.disabled = false;
      });
    }
    checkupFields.hidden = !isCheckup;
    checkupFields.style.display = isCheckup ? 'grid' : 'none';
    checkupFields.querySelectorAll('input, select').forEach((field) => {
      field.disabled = !isCheckup;
    });
    if (outpatientBox) outpatientBox.hidden = true;
    form?.classList.remove('is-outpatient-slim');
    if (formTitle) formTitle.textContent = isCheckup
      ? 'Vital Signs · Temp, BP, SpO2, HR, Pulse & Pain Score'
      : 'Outpatient · Vital Signs (Temp, BP, SpO2, HR, Pulse & Pain Score)';
    if (saveBtn) saveBtn.textContent = isCheckup ? 'Save All & Close' : 'Save Vital Signs';

    const vitalSignsComplete = isCheckup
      ? (!!scr.temperature_done && !!scr.bp_done && !!scr.blood_test_done && !!scr.urine_done && !!scr.eye_test_done)
      : (!!scr.vital_signs_done || !!scr.temperature_done);
    const sectionDoneMap = {
      vital_signs: isCheckup ? !!scr.vital_signs_done : !!(scr.vital_signs_done || scr.temperature_done),
      blood_test: !!scr.blood_test_done,
      urine_test: !!scr.urine_done,
      eye_test: !!scr.eye_test_done,
    };
    const sectionIdMap = {
      vital_signs: 'section-vital-signs',
      blood_test: 'section-blood-test',
      urine_test: 'section-urine-test',
      eye_test: 'section-eye-test',
    };
    Object.entries(sectionDoneMap).forEach(([stepKey, isDone]) => {
      const card = el(sectionIdMap[stepKey]);
      if (!card) return;
      card.classList.toggle('is-done', isDone);
      const stepBtn = card.querySelector('[data-step-save]');
      if (stepBtn) {
        stepBtn.classList.toggle('is-done', isDone);
        const label = stepBtn.querySelector('span');
        if (label) label.textContent = isDone ? 'Done · Update' : 'Done';
      }
    });

    if (el('input-bp-sys')) el('input-bp-sys').required = isCheckup;
    if (el('input-bp-dia')) el('input-bp-dia').required = isCheckup;

    badge.textContent = isCheckup
      ? `Medical Checkup · ${scr.completed_count ?? 0}/6`
      : `Outpatient · ${(scr.vital_signs_done || scr.temperature_done) ? 'Vital Signs Saved' : 'Enter Vital Signs'}`;
    el('screening-guidance').textContent = isCheckup
      ? 'Tap Done on each section (1 → 2 → 3 → 4) to turn the Patient Care Journey green step-by-step, or Save All & Close when finished.'
      : 'Height & weight saved. Enter Outpatient Vital Signs (Temperature, SpO2, Pain Score, BP, Heart Rate & Pulse) below and tap Done or Save.';

    form?.classList.toggle('done', vitalSignsComplete);
    if (el('badge-vital-signs')) {
      el('badge-vital-signs').textContent = sectionDoneMap.vital_signs ? '✓ Done' : 'Pending';
      el('badge-vital-signs').classList.toggle('is-done', sectionDoneMap.vital_signs);
    }
    if (el('badge-blood-test')) {
      el('badge-blood-test').textContent = scr.blood_test_done ? '✓ Done' : 'Pending';
      el('badge-blood-test').classList.toggle('is-done', !!scr.blood_test_done);
    }
    if (el('badge-urine-test')) {
      el('badge-urine-test').textContent = scr.urine_done ? '✓ Done' : 'Pending';
      el('badge-urine-test').classList.toggle('is-done', !!scr.urine_done);
    }
    if (el('badge-eyes-test')) {
      el('badge-eyes-test').textContent = scr.eye_test_done ? `✓ ${scr.eyes_left ?? '—'}/${scr.eyes_right ?? '—'}` : 'Pending';
      el('badge-eyes-test').classList.toggle('is-done', !!scr.eye_test_done);
    }

    if (forcePopulate || loadedFormAppointment !== patient.appointment_id) {
      loadedFormAppointment = patient.appointment_id;
      setFieldValue('input-temperature-c', scr.temperature_c);
      setFieldValue('input-spo2', scr.spo2_percent);
      setFieldValue('input-heart-rate', scr.heart_rate_bpm);
      setFieldValue('input-bp-sys', scr.bp_systolic);
      setFieldValue('input-bp-dia', scr.bp_diastolic);
      setFieldValue('input-pulse-bpm', scr.pulse_bpm);
      setFieldValue('input-pain-score', scr.pain_score);
      setFieldValue('input-bp-notes', scr.bp_notes);
      setSelectValue('input-temperature-status', scr.temperature_status, 'normal');
      setSelectValue('input-vital-signs-status', scr.vital_signs_status, 'normal');
      setFieldValue('input-blood-fbc', scr.blood_fbc_result);
      setFieldValue('input-blood-sugar', scr.blood_sugar_result);
      setFieldValue('input-blood-lipid', scr.blood_lipid_result);
      setFieldValue('input-blood-notes', scr.blood_test_notes);
      setSelectValue('input-blood-test-status', scr.blood_test_status, 'normal');
      setSelectValue('input-urine-result', scr.urine_result, '');
      setFieldValue('input-urine-notes', scr.urine_notes);
      setSelectValue('input-urine-test-status', scr.urine_test_status, 'normal');
      setFieldValue('input-eyes-left', scr.eyes_left);
      setFieldValue('input-eyes-right', scr.eyes_right);
      setFieldValue('input-eyes-notes', scr.eyes_notes);
      setSelectValue('input-eyes-test-status', scr.eyes_test_status, 'normal');
      setSelectValue('input-colour-result', scr.colour_blindness_result, '');
      setFieldValue('input-colour-notes', scr.colour_blindness_notes);
      setSelectValue('input-colour-blindness-status', scr.colour_blindness_status, 'normal');
    }
  }
  document.querySelectorAll('[data-step-save]').forEach((stepBtn) => {
    stepBtn.addEventListener('click', async () => {
      if (!currentAppointment && !currentAppointmentKey) return;
      const step = stepBtn.dataset.stepSave;
      const card = stepBtn.closest('.screening-section-card');
      if (!step || !card) return;
      const fields = Array.from(card.querySelectorAll('input:not(:disabled), select:not(:disabled)'));
      for (const field of fields) {
        if (!field.reportValidity()) return;
      }
      const payload = {};
      fields.forEach((field) => {
        if (field.name) payload[field.name] = field.value;
      });
      const routeKey = currentAppointmentKey || currentAppointment;
      const url = `${root.dataset.screeningBaseUrl}/${routeKey}/screening/${step}`;
      const labelSpan = stepBtn.querySelector('span');
      const prevText = labelSpan ? labelSpan.textContent : 'Done';
      stepBtn.disabled = true;
      if (labelSpan) labelSpan.textContent = 'Saving…';
      try {
        if (!navigator.onLine) {
          enqueueOffline(url, payload, step.replaceAll('_', ' '));
          message(`Offline · ${step.replaceAll('_', ' ')} saved locally. Will auto-sync to Supabase.`);
          card.classList.add('is-done');
          stepBtn.classList.add('is-done');
          if (labelSpan) labelSpan.textContent = 'Queued';
          return;
        }
        const response = await fetch(url, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Unable to save this section.');
        message(data.message);
        if (data.screening) {
          if (manualEditingAppointment) {
            manualEditingAppointment = { ...manualEditingAppointment, screening: data.screening };
            renderScreeningPanel(manualEditingAppointment, false);
          } else {
            const match = lastAllBookings.find(v => v.appointment_id === currentAppointment);
            if (match) match.screening = data.screening;
            renderScreeningPanel({ ...(match || {}), appointment_id: currentAppointment, appointment_route_key: currentAppointmentKey, service_type: match?.service_type || 'medical_checkup', height_cm: match?.height_cm ?? 1, screening: data.screening }, false);
          }
        }
        await refresh();
      } catch (error) {
        if (error instanceof TypeError) {
          enqueueOffline(url, payload, step.replaceAll('_', ' '));
          message(`Offline · ${step.replaceAll('_', ' ')} saved locally. Will auto-sync to Supabase.`);
          if (labelSpan) labelSpan.textContent = 'Queued';
        } else {
          message(error.message);
          if (labelSpan) labelSpan.textContent = prevText;
        }
      } finally {
        stepBtn.disabled = false;
      }
    });
  });
  el('form-vital-signs')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!currentAppointment && !currentAppointmentKey) return;
    refreshSeq += 1;
    const savedAppointmentId = currentAppointment;
    const payload = Object.fromEntries(new FormData(event.currentTarget).entries());
    const routeKey = currentAppointmentKey || currentAppointment;
    const url = `${root.dataset.screeningBaseUrl}/${routeKey}/vital-signs`;
    const ok = await action(url, payload, { queueOffline: true, queueLabel: 'Vital Signs & Screening' });
    if (ok) {
      refreshSeq += 1;
      manualEditingAppointment = null;
      dismissedScreeningAppointmentId = savedAppointmentId;
      loadedFormAppointment = null;
      const wrap = el('screening-forms-wrap');
      const gate = el('screening-sensor-gate');
      if (wrap) wrap.hidden = true;
      if (gate) gate.hidden = true;
      if (el('screening-guidance')) {
        el('screening-guidance').textContent = 'Vital signs saved and form closed. Tap View / Edit on any patient below to reopen.';
      }
      await refresh();
    }
  });
  el('cancel-vital-signs-btn')?.addEventListener('click', () => {
    refreshSeq += 1;
    const cancelledAppointmentId = manualEditingAppointment?.appointment_id ?? currentAppointment;
    manualEditingAppointment = null;
    dismissedScreeningAppointmentId = cancelledAppointmentId;
    loadedFormAppointment = null;
    el('form-vital-signs')?.reset();
    const wrap = el('screening-forms-wrap');
    const gate = el('screening-sensor-gate');
    if (wrap) wrap.hidden = true;
    if (gate) gate.hidden = true;
    if (el('screening-guidance')) {
      el('screening-guidance').textContent = 'Edit cancelled. No changes were saved. Tap View / Edit or Screen on any patient below to reopen.';
    }
    message('Edit cancelled. No changes were saved.');
    renderArrivalsTable();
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
  el('reset-station').addEventListener('click', () => {
    refreshSeq += 1;
    manualEditingAppointment = null;
    dismissedScreeningAppointmentId = null;
    loadedFormAppointment = null;
    action(root.dataset.resetUrl);
  });
  async function poll() {
    if (!document.hidden) {
      await flushOfflineQueue();
      await refresh();
      renderSyncBadge();
    }
    setTimeout(poll, 5000);
  }
  async function pollLocalStation() {
    const usingTunnel = !localWebsite && previewMode === 'tunnel' && !!activeTunnelUrl;
    if (!localWebsite && !usingTunnel && isMobileDevice) {
      setTimeout(pollLocalStation, 2500);
      return;
    }
    const source = usingTunnel ? activeTunnelUrl : el('camera-toggle').dataset.previewUrl;
    if (!source) {
      setTimeout(pollLocalStation, 2500);
      return;
    }
    if (!document.hidden) {
      try {
        const url = new URL(source);
        url.pathname = '/sync-status';
        const result = await fetch(url, { cache: 'no-store', signal: AbortSignal.timeout(1800) });
        if (result.ok) {
          if (!usingTunnel) localBridgeReachable = true;
          const state = await result.json();
          previewAlive = typeof state.preview_alive === 'boolean' ? state.preview_alive : null;
          if (state.pending_sync && typeof state.pending_sync.total === 'number') {
            bridgePendingCount = state.pending_sync.total;
            renderSyncBadge();
          }
          const fpsPill = el('camera-fps-pill');
          if (fpsPill && previewVisible) {
            const fps = Number(state.preview_fps || 0);
            const srcTag = state.preview_source === 'usb' ? 'USB LIVE VIDEO' : 'LIVE VIDEO';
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
        if (!localWebsite) localBridgeReachable = false;
        el('sync-status').textContent = localWebsite
          ? 'Waiting for the reception computer to report its sync status.'
          : (liveStreamUrl ? 'Live video tunnel active · connecting sync status…' : 'Remote mode · waiting for Reception PC live video tunnel.');
      }
    }
    setTimeout(pollLocalStation, usingTunnel ? 2500 : (localBridgeReachable === false ? 3500 : 1000));
  }
  pollLocalStation();
  if (localWebsite) openPreview();
  window.lucide?.createIcons();
  poll();
});
