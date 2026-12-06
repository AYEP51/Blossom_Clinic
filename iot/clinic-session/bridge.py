"""ESP32-CAM QR + USB ESP32 vitals bridge. Run on the reception computer."""
import json
import hmac
import os
import re
import subprocess
import threading
import time
from datetime import datetime, timezone
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

import cv2
import numpy as np
import requests
import serial
from serial.tools import list_ports

from measurement import MeasurementGate
from prototype_height import PrototypeHeightGate
from camera_discovery import camera_ip_from_serial, stream_url_with_ip
from serial_camera import FRAME_PREFIX, read_jpeg_frame
from mjpeg import MjpegStream
from outbox import Outbox
from station_config import setting, validate_api_url

ROOT = Path(__file__).resolve().parents[2]


API = validate_api_url(setting('CLINIC_API_BASE', 'http://127.0.0.1:8000/api/clinic'))
CAMERA_URL = setting('IOT_CAMERA_STREAM_URL', 'http://blossom-cam.local:81/stream')
PREVIEW_PORT = int(setting('IOT_PREVIEW_PORT', '8765'))
CAMERA_KEY = parse_qs(urlparse(CAMERA_URL).query).get('key', [''])[0]
TOKEN = setting('CLINIC_SCANNER_TOKEN')
HEADERS = {'X-Clinic-Scanner-Key': TOKEN, 'Accept': 'application/json'}
PREVIEW_ORIGINS = {setting('APP_URL').rstrip('/'), setting('IOT_PREVIEW_ALLOWED_ORIGIN').rstrip('/')}
if not TOKEN:
    raise SystemExit('Set CLINIC_SCANNER_TOKEN in the Laravel .env file first.')

lock = threading.Lock()
latest_sensor = None
last_sensor_at = 0.0
sensor_port = None
sensor_generation = 0
preview_condition = threading.Condition()
preview_frame = b''
preview_sequence = 0
preview_at = 0.0
camera_stream_url = CAMERA_URL
camera_port = None
camera_discovered = threading.Event()
camera_reset_requested = threading.Event()
serial_camera_frame = b''
serial_camera_at = 0.0
serial_camera_sequence = 0
usb_video_requested = threading.Event()
wifi_frame = (0.0, b'')
sync_message = 'Waiting for a booking QR.'
measurement_step = 'idle'
measurement_diagnostics = {}
api_start_lock = threading.Lock()
last_api_start = 0.0


class PreviewHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        global preview_frame, preview_sequence
        request = urlparse(self.path)
        supplied = parse_qs(request.query).get('key', [''])[0]
        if request.path not in ('/preview', '/sync-status') or not CAMERA_KEY or not hmac.compare_digest(supplied, CAMERA_KEY):
            self.send_error(403)
            return
        if request.path == '/sync-status':
            self.send_response(200)
            self.send_header('Content-Type', 'application/json')
            self.send_header('Cache-Control', 'no-store')
            self.allow_origin()
            self.end_headers()
            try:
                self.wfile.write(json.dumps({'message': sync_message, 'frame_sequence': preview_sequence,
                                             'measurement_step': measurement_step,
                                             'sensor': measurement_diagnostics}).encode())
            except (BrokenPipeError, ConnectionAbortedError, ConnectionResetError, OSError):
                pass
            return
        with preview_condition:
            available = bool(preview_frame) and time.monotonic() - preview_at <= 4
        if not available:
            try:
                self.send_error(503, 'Camera stream is starting')
            except (BrokenPipeError, ConnectionAbortedError, ConnectionResetError):
                pass
            return
        self.send_response(200)
        self.send_header('Content-Type', 'multipart/x-mixed-replace; boundary=frame')
        self.send_header('Cache-Control', 'no-store')
        self.allow_origin()
        self.end_headers()
        seen = 0
        try:
            while True:
                with preview_condition:
                    preview_condition.wait_for(lambda: preview_sequence != seen, timeout=5)
                    if preview_sequence == seen and time.monotonic() - preview_at > 6:
                        return
                    if preview_sequence == seen or not preview_frame:
                        continue
                    seen, frame = preview_sequence, preview_frame
                self.wfile.write(b'--frame\r\nContent-Type: image/jpeg\r\nContent-Length: ' +
                                 str(len(frame)).encode('ascii') + b'\r\n\r\n' + frame + b'\r\n')
                self.wfile.flush()
        except (BrokenPipeError, ConnectionResetError, OSError):
            pass

    def allow_origin(self):
        origin = self.headers.get('Origin', '')
        if origin and origin in PREVIEW_ORIGINS:
            self.send_header('Access-Control-Allow-Origin', origin)
            self.send_header('Vary', 'Origin')

    def log_message(self, *_):
        pass


def preview_worker(server):
    server.serve_forever()


def play_check_in_sound():
    """Play a short confirmation on the reception PC after a saved check-in."""
    try:
        import winsound
        winsound.Beep(1046, 110)
        winsound.Beep(1318, 130)
    except (ImportError, RuntimeError, OSError):
        try:
            import winsound
            winsound.MessageBeep()
        except (ImportError, RuntimeError, OSError):
            pass


def reset_camera_usb():
    """Ask the serial worker to pulse reset without fighting it for COM access."""
    with lock:
        port = camera_port
    if not port:
        return False
    camera_reset_requested.set()
    return True


class ApiError(RuntimeError):
    def __init__(self, status, message):
        super().__init__(message)
        self.status = status

    @property
    def rejected(self):
        return self.status in (400, 404, 409, 410, 422)


def api(method, path, **kwargs):
    # A cold Supabase connection can take longer than the local camera startup.
    try:
        response = requests.request(method, API + path, headers=HEADERS, timeout=(3, 60), **kwargs)
    except requests.ConnectionError:
        ensure_local_api()
        raise
    if not response.ok:
        try:
            message = response.json().get('message', 'Clinic API error')
        except (ValueError, AttributeError):
            message = 'Clinic API error'
        raise ApiError(response.status_code, message)
    return response.json()


def upload_measurement(endpoint, body):
    payload = dict(body)
    sensor_state = payload.pop('sensor_state')
    api('POST', '/station/heartbeat', json=sensor_state)
    api('POST', '/station/replay-measurement', json={
        'station_id': payload['station_id'], 'qr_code': payload['qr_code'],
    })
    return api('POST', endpoint, json=payload)


def ensure_local_api():
    """Bring the private Laravel endpoint back after a laptop sleep or PHP exit."""
    global last_api_start
    parsed = urlparse(API)
    if parsed.hostname not in ('127.0.0.1', 'localhost'):
        return
    with api_start_lock:
        if time.monotonic() - last_api_start < 30:
            return
        last_api_start = time.monotonic()
    script = ROOT / '.vscode' / 'start-iot-api.ps1'
    subprocess.Popen(['powershell.exe', '-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', str(script)],
                     cwd=str(ROOT), stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                     creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))


def candidate_ports():
    known = {0x10C4, 0x1A86, 0x303A, 0x0403, 0x067B}
    override = setting('IOT_SENSOR_PORT')
    ports = [port.device for port in list_ports.comports()
             if port.vid in known or any(word in (port.description or '').lower()
                                      for word in ('esp32', 'cp210', 'ch340', 'usb serial'))]
    if override and override not in ports:
        ports.insert(0, override)
    return ports


def serial_port_worker(port):
    global latest_sensor, last_sensor_at, sensor_port, sensor_generation
    global camera_stream_url, camera_port
    global serial_camera_frame, serial_camera_at, serial_camera_sequence

    kind = None
    try:
        print(f'IoT USB: checking {port}', flush=True)
        details = next((item for item in list_ports.comports() if item.device == port), None)
        initial_baud = 921600 if details and details.vid == 0x0403 else 115200
        with serial.Serial(port, initial_baud, timeout=0.5, dsrdtr=False, rtscts=False) as device:
            # USB programmer boards hold ESP32-CAM in reset when these lines remain asserted.
            device.dtr = False
            device.rts = False
            deadline = time.monotonic() + 55
            switch_baud_at = time.monotonic() + 27
            switched_baud = False
            ready = False
            while time.monotonic() < deadline:
                if not switched_baud and time.monotonic() >= switch_baud_at:
                    device.baudrate = 115200 if initial_baud == 921600 else 921600
                    switched_baud = True
                line = device.readline().decode('utf-8', errors='replace').strip()
                camera_ip = camera_ip_from_serial(line)
                if camera_ip:
                    kind = 'camera'
                    with lock:
                        camera_stream_url = stream_url_with_ip(CAMERA_URL, camera_ip)
                        camera_port = port
                    camera_discovered.set()
                    print(f'ESP32-CAM found on {port} at {camera_ip}.', flush=True)
                    ready = True
                    break
                if line == 'BC-IOT-READY' or (line.startswith('{') and '"type":"vitals"' in line):
                    ready = True
                    kind = 'sensor'
                    with lock:
                        sensor_port = port
                        sensor_generation += 1
                        latest_sensor = None
                        last_sensor_at = 0.0
                    print(f'Sensor USB connected: {port}', flush=True)
                    break
                if line.startswith(FRAME_PREFIX):
                    jpeg = read_jpeg_frame(device, line)
                    if jpeg:
                        kind = 'camera'
                        with lock:
                            camera_port = port
                            serial_camera_frame = jpeg
                            serial_camera_at = time.monotonic()
                            serial_camera_sequence += 1
                        ready = True
                        break
                if line == 'BC-CAM-READY':
                    kind = 'camera'
                    with lock:
                        camera_port = port
                    if setting('IOT_CAMERA_FORCE_USB', 'false').lower() == 'true':
                        device.write(b'BC-CAM-USB\n')
                        print('ESP32-CAM USB-only request sent.', flush=True)
                    ready = True
                    print(f'ESP32-CAM USB connected: {port}', flush=True)
                    break
            if not ready:
                return
            last_line = time.monotonic()
            while True:
                if port == camera_port and usb_video_requested.is_set():
                    device.write(b'BC-CAM-USB\n')
                    usb_video_requested.clear()
                if port == camera_port and camera_reset_requested.is_set():
                    device.dtr = False
                    device.rts = True
                    time.sleep(0.15)
                    device.rts = False
                    camera_reset_requested.clear()
                    camera_discovered.clear()
                    print(f'ESP32-CAM reset on {port}; waiting for Wi-Fi reconnect.', flush=True)
                line = device.readline().decode('utf-8', errors='replace').strip()
                if not line:
                    if port != camera_port and time.monotonic() - last_line > 10:
                        return
                    continue
                last_line = time.monotonic()
                camera_ip = camera_ip_from_serial(line)
                if camera_ip:
                    discovered_url = stream_url_with_ip(CAMERA_URL, camera_ip)
                    with lock:
                        changed = discovered_url != camera_stream_url
                        camera_stream_url = discovered_url
                        camera_port = port
                    camera_discovered.set()
                    if changed:
                        print(f'ESP32-CAM Wi-Fi IP changed to {camera_ip}; reconnecting video.', flush=True)
                    continue
                if line.startswith(FRAME_PREFIX):
                    jpeg = read_jpeg_frame(device, line)
                    if jpeg:
                        with lock:
                            camera_port = port
                            first_usb_frame = serial_camera_sequence == 0
                            serial_camera_frame = jpeg
                            serial_camera_at = time.monotonic()
                            serial_camera_sequence += 1
                        if first_usb_frame:
                            print('ESP32-CAM USB video frames received.', flush=True)
                    continue
                if line == 'BC-CAM-USB-ACTIVE':
                    print('ESP32-CAM switched to USB-only video.', flush=True)
                    continue
                if kind == 'sensor' and line.startswith('{'):
                    try:
                        reading = json.loads(line)
                    except json.JSONDecodeError:
                        continue
                    if reading.get('type') == 'vitals':
                        with lock:
                            sensor_port = port
                            latest_sensor = reading
                            last_sensor_at = time.monotonic()
    except (OSError, serial.SerialException, ValueError, json.JSONDecodeError) as error:
        print(f'IoT USB unavailable on {port}: {error}', flush=True)
    finally:
        with lock:
            if kind == 'sensor' and sensor_port == port:
                sensor_port = None
                sensor_generation += 1
                latest_sensor = None
                last_sensor_at = 0.0
            if kind == 'camera' and camera_port == port:
                camera_port = None
                serial_camera_frame = b''
                serial_camera_at = 0.0
                camera_discovered.clear()


def serial_worker():
    # A sensor can stream continuously; give each USB device its own reader.
    active_ports = {}
    while True:
        for port in candidate_ports():
            worker = active_ports.get(port)
            if worker is None or not worker.is_alive():
                worker = threading.Thread(target=serial_port_worker, args=(port,), daemon=True)
                active_ports[port] = worker
                worker.start()
        time.sleep(3)

def wifi_camera_worker():
    global wifi_frame
    while True:
        with lock:
            url = camera_stream_url
            usb_available = bool(serial_camera_frame) and time.monotonic() - serial_camera_at < 3
        if usb_available:
            time.sleep(1)
            continue
        camera = None
        try:
            camera = MjpegStream(url)
            while True:
                jpeg = camera.read_frame()
                with lock:
                    if url != camera_stream_url:
                        break
                    wifi_frame = (time.monotonic(), jpeg)
        except (requests.RequestException, ConnectionError, StopIteration, OSError, ValueError):
            pass
        finally:
            if camera:
                camera.close()
        time.sleep(2)


def run():
    global preview_frame, preview_sequence, preview_at, sync_message, measurement_step, measurement_diagnostics
    try:
        preview_server = ThreadingHTTPServer(('127.0.0.1', PREVIEW_PORT), PreviewHandler)
    except OSError as error:
        print(f'Local camera preview already occupied: {error}', flush=True)
        return
    threading.Thread(target=serial_worker, daemon=True).start()
    threading.Thread(target=preview_worker, args=(preview_server,), daemon=True).start()
    ensure_local_api()
    # The .local hostname can stall OpenCV on Windows. Prefer the camera IP
    # announced over USB before opening the first stream.
    camera_discovered.wait(timeout=8)
    cv2.setNumThreads(1)
    detector = cv2.QRCodeDetector()
    outbox = Outbox(ROOT / '.runtime' / 'clinic-station-outbox.sqlite3')
    threading.Thread(target=wifi_camera_worker, daemon=True).start()
    last_wifi_at = 0.0
    last_usb_request = 0.0
    last_serial_sequence = 0
    last_frame_at = 0
    started_at = time.monotonic()
    last_usb_reset = started_at
    last_preview_at = 0
    first_preview_sent = False
    last_decode_at = 0
    last_qr_seen_at = 0
    last_decoded_code = ''
    last_scan = {}
    gate = MeasurementGate()
    prototype_gate = PrototypeHeightGate()
    last_status = 0
    status_started_at = station_changed_at = 0.0
    last_heartbeat = time.monotonic()
    next_scan_attempt = next_vitals_attempt = 0
    last_processed_sensor_at = 0
    last_sensor_generation = -1
    # Telemetry is low priority and the local PHP server handles one request at a time.
    # Keep it serial; QR check-ins use scan_workers so they are never queued behind telemetry here.
    api_workers = ThreadPoolExecutor(max_workers=1, thread_name_prefix='clinic-api')
    scan_workers = ThreadPoolExecutor(max_workers=1, thread_name_prefix='clinic-scan')
    qr_workers = ThreadPoolExecutor(max_workers=1, thread_name_prefix='clinic-qr')
    status_future = None
    heartbeat_future = None
    scan_future = None
    vitals_future = None
    scan_request = vitals_request = None
    decode_future = None
    # The preview and QR detection run regardless of whether staff opened the page.
    # The authenticated API validates each Blossom booking before allocating a queue.
    station = {'status': 'ready', 'camera_active': False}
    print('Clinic IoT bridge running. Waiting for ESP32-CAM and USB sensor station.', flush=True)
    while True:
        now = time.monotonic()
        if status_future is not None and status_future.done():
            try:
                snapshot = status_future.result()
                if status_started_at >= station_changed_at:
                    station = snapshot
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Clinic API unavailable: {error}', flush=True)
            status_future = None
            last_status = now
        if status_future is None and now - last_status >= 8:
            status_future = api_workers.submit(api, 'GET', '/station/status')
            status_started_at = now
            last_status = now
        with lock:
            wifi_at, wifi_jpeg = wifi_frame
            usb_port = camera_port
            usb_jpeg = serial_camera_frame
            usb_frame_at = serial_camera_at
            usb_sequence = serial_camera_sequence
        usb_recent = bool(usb_jpeg) and now - usb_frame_at < 3
        source_jpeg = None
        if wifi_at != last_wifi_at and now - wifi_at < 2:
            last_wifi_at = wifi_at
            source_jpeg = wifi_jpeg
        elif usb_recent and usb_sequence != last_serial_sequence and now - wifi_at > 1:
            last_serial_sequence = usb_sequence
            source_jpeg = usb_jpeg
        if source_jpeg:
            last_frame_at = time.monotonic()
            if now - last_preview_at >= 0.08:
                # Forward the camera's JPEG unchanged. Decoding and encoding every
                # preview frame delayed video on the reception laptop.
                with preview_condition:
                    preview_frame = source_jpeg
                    preview_sequence += 1
                    preview_at = time.monotonic()
                    preview_condition.notify_all()
                if not first_preview_sent:
                    print('First live camera frame is available.', flush=True)
                    first_preview_sent = True
                last_preview_at = now
            if (decode_future is None and station.get('status') in ('ready', 'paused', 'done')
                    and now - last_decode_at >= 0.45):
                frame = cv2.imdecode(np.frombuffer(source_jpeg, dtype=np.uint8), cv2.IMREAD_COLOR)
                if frame is not None:
                    decode_future = qr_workers.submit(detector.detectAndDecode, frame)
                last_decode_at = now
        if decode_future is not None and decode_future.done():
            try:
                decoded, _, _ = decode_future.result()
                if decoded and re.fullmatch(r'BC-[A-Z0-9-]{1,39}', decoded, re.IGNORECASE):
                    last_decoded_code = decoded
                    last_qr_seen_at = now
            except cv2.error as error:
                print(f'QR decoder unavailable: {type(error).__name__}', flush=True)
            decode_future = None
        if usb_port and now - max(last_frame_at, started_at) > 10 and now - last_usb_request > 12:
            usb_video_requested.set()
            last_usb_request = now
        if (now - max(last_frame_at, started_at) > 40
                and now - last_usb_reset > 60):
            last_usb_reset = now
            reset_camera_usb()
        blossom_qr_visible = bool(now - last_qr_seen_at < 1)
        if scan_future is not None and scan_future.done():
            try:
                result = scan_future.result()
                station_changed_at = now
                outbox.acknowledge(scan_request[0])
                sync_message = 'Check-in saved. Clear the measuring surface.'
                print('Checked in queue ' + str(result.get('queue_number', '')), flush=True)
                if result.get('sensor_active'):
                    station.update(status='measuring', camera_active=False, sensor_active=True,
                                   appointment_id=result['appointment_id'], qr_code=scan_request[2]['qr_code'])
                else:
                    station.update(status='scanned', camera_active=False, sensor_active=False,
                                   appointment_id=result['appointment_id'], qr_code=scan_request[2]['qr_code'])
                if not result.get('already_checked_in'):
                    threading.Thread(target=play_check_in_sound, daemon=True).start()
            except (requests.RequestException, RuntimeError, ValueError) as error:
                if isinstance(error, ApiError) and error.rejected:
                    sync_message = 'Check-in declined. Check the booking status and slot time.'
                    outbox.reject_scan(scan_request[2]['qr_code'])
                    print(f'QR check-in rejected ({error.status}): {error}', flush=True)
                else:
                    sync_message = 'Check-in waiting for connection. Clear the surface, then place the object.'
                    print('QR check-in saved locally. Waiting to reconnect.', flush=True)
                    next_scan_attempt = now + 8
            scan_future = None
        if blossom_qr_visible and last_decoded_code not in last_scan and not outbox.first('scan') and not station.get('sensor_active'):
            last_scan[last_decoded_code] = now
            outbox.put('scan', '/check-in', {
                'captured_at': datetime.now(timezone.utc).isoformat(), 'qr_code': last_decoded_code.upper(), 'station_id': 1, 'auto_measure': False,
            })
            sync_message = 'QR detected · confirming booking and queue. You may lower the phone.'
        last_scan = {code: seen for code, seen in last_scan.items() if now - seen < 20}
        pending_scan = outbox.first('scan')
        if pending_scan and scan_future is None and now >= next_scan_attempt:
            scan_request = pending_scan
            _, endpoint, body = scan_request
            scan_future = scan_workers.submit(api, 'POST', endpoint, json=body)
        now = time.monotonic()
        with lock:
            reading = latest_sensor
            sensor_time = last_sensor_at
            current_sensor_generation = sensor_generation
            sensor_recent = now - last_sensor_at < 10
        if current_sensor_generation != last_sensor_generation:
            last_sensor_generation = current_sensor_generation
            last_processed_sensor_at = 0
            gate.select(None)
            prototype_gate.select(None)
        if vitals_future is not None and vitals_future.done():
            try:
                result = vitals_future.result()
                station_changed_at = now
                outbox.acknowledge(vitals_request[0])
                sync_message = 'Measurement saved in the visit record.'
                print('Sensor result saved for visit #' + str(result['appointment_id']), flush=True)
                if station.get('appointment_id') == result['appointment_id']:
                    gate.select(None)
                    prototype_gate.select(None)
                    station.update(status='done', sensor_active=False)
            except (requests.RequestException, RuntimeError, ValueError) as error:
                if isinstance(error, ApiError) and error.rejected:
                    outbox.acknowledge(vitals_request[0])
                    sync_message = 'Measurement declined. Check the active visit before measuring again.'
                    print(f'Measurement rejected ({error.status}): {error}', flush=True)
                else:
                    sync_message = 'Measurement saved locally. Waiting for connection.'
                    print('Measurement saved locally. Waiting to reconnect.', flush=True)
                    next_vitals_attempt = now + 8
            vitals_future = None
        capture_qr = station.get('qr_code') if station.get('sensor_active') else None
        if not capture_qr and pending_scan:
            capture_qr = pending_scan[2]['qr_code']
        gate.select(capture_qr)
        prototype_gate.select(capture_qr)
        if capture_qr and sensor_recent and reading and sensor_time != last_processed_sensor_at:
            last_processed_sensor_at = sensor_time
            prototype = bool(reading.get('prototype_mode'))
            stable = prototype_gate.feed(reading) if prototype else gate.feed(reading)
            if stable:
                endpoint = '/prototype-height' if prototype else '/vitals'
                outbox.put('vitals', endpoint, {
                    **stable, 'qr_code': capture_qr, 'station_id': 1,
                    'sensor_state': {'sensor': True, 'height_prototype_mode': prototype,
                                     'height_calibrated': bool(reading.get('height_calibrated'))},
                })
        if station.get('status') == 'done':
            measurement_step = 'saved'
        elif station.get('sensor_active'):
            if not sensor_recent:
                measurement_step = 'waiting_sensor'
            elif reading and reading.get('prototype_mode'):
                measurement_step = ('clear_surface' if prototype_gate.baseline_distance_cm is None
                                    else 'place_object' if prototype_gate.live_object_height_cm is None
                                    else 'hold_object')
            else:
                measurement_step = 'measure_height'
        elif station.get('status') == 'scanned':
            measurement_step = 'ready_to_activate'
        else:
            measurement_step = 'idle'
        measurement_diagnostics = {
            'connected': sensor_recent,
            'distance_cm': reading.get('distance_cm') if reading else None,
            'baseline_cm': prototype_gate.baseline_distance_cm,
            'object_height_cm': prototype_gate.live_object_height_cm,
        }
        if vitals_future is None and now >= next_vitals_attempt:
            vitals_request = outbox.first('vitals')
            if vitals_request and not (pending_scan and pending_scan[2]['qr_code'] == vitals_request[2]['qr_code']):
                _, endpoint, body = vitals_request
                vitals_future = api_workers.submit(upload_measurement, endpoint, body)
        if heartbeat_future is not None and heartbeat_future.done():
            try:
                heartbeat_future.result()
            except (requests.RequestException, RuntimeError, ValueError):
                pass
            heartbeat_future = None
            last_heartbeat = now
        if heartbeat_future is None and now - last_heartbeat > 25:
            heartbeat = {'camera': now - last_frame_at < 10, 'sensor': sensor_recent, 'qr_visible': blossom_qr_visible}
            if sensor_recent and reading:
                heartbeat.update({
                    'height_calibrated': bool(reading.get('height_calibrated')),
                    'height_prototype_mode': bool(reading.get('prototype_mode')),
                    'weight_connected': bool(reading.get('weight_connected')),
                    'weight_calibrated': bool(reading.get('weight_calibrated')),
                    'live_height_cm': (prototype_gate.live_object_height_cm
                                       if reading.get('prototype_mode') else reading.get('height_cm')),
                    'live_weight_kg': reading.get('weight_kg'),
                })
            heartbeat_future = api_workers.submit(api, 'POST', '/station/heartbeat', json=heartbeat)
            last_heartbeat = now
        if source_jpeg is None:
            time.sleep(0.08)


if __name__ == '__main__':
    try:
        run()
    except KeyboardInterrupt:
        print('Clinic IoT bridge stopped.', flush=True)
