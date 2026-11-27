"""ESP32-CAM QR + USB ESP32 vitals bridge. Run on the reception computer."""
import json
import hmac
import os
import re
import subprocess
import threading
import time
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

ROOT = Path(__file__).resolve().parents[2]


def setting(name, default=''):
    if os.environ.get(name):
        return os.environ[name]
    for line in (ROOT / '.env').read_text(encoding='utf-8').splitlines():
        if line.startswith(name + '='):
            return line.split('=', 1)[1].strip().strip('"')
    return default


API = setting('CLINIC_API_BASE', 'http://127.0.0.1:8000/api/clinic').rstrip('/')
CAMERA_URL = setting('IOT_CAMERA_STREAM_URL', 'http://blossom-cam.local:81/stream')
PREVIEW_PORT = int(setting('IOT_PREVIEW_PORT', '8765'))
CAMERA_KEY = parse_qs(urlparse(CAMERA_URL).query).get('key', [''])[0]
TOKEN = setting('CLINIC_SCANNER_TOKEN')
HEADERS = {'X-Clinic-Scanner-Key': TOKEN, 'Accept': 'application/json'}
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
api_start_lock = threading.Lock()
last_api_start = 0.0


class PreviewHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        global preview_frame, preview_sequence
        request = urlparse(self.path)
        supplied = parse_qs(request.query).get('key', [''])[0]
        if request.path != '/preview' or not CAMERA_KEY or not hmac.compare_digest(supplied, CAMERA_KEY):
            self.send_error(403)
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
        origin = self.headers.get('Origin', '')
        allowed_origins = {setting('APP_URL').rstrip('/'), setting('IOT_PREVIEW_ALLOWED_ORIGIN').rstrip('/')}
        if origin and origin in allowed_origins:
            self.send_header('Access-Control-Allow-Origin', origin)
            self.send_header('Vary', 'Origin')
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


def api(method, path, **kwargs):
    # A cold Supabase connection can take longer than the local camera startup.
    try:
        response = requests.request(method, API + path, headers=HEADERS, timeout=(3, 60), **kwargs)
    except requests.ConnectionError:
        ensure_local_api()
        raise
    data = response.json()
    if not response.ok:
        raise RuntimeError(data.get('message', 'Clinic API error'))
    return data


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
                if line == 'BC-IOT-READY':
                    ready = True
                    kind = 'sensor'
                    with lock:
                        sensor_port = port
                        sensor_generation += 1
                        latest_sensor = None
                        last_sensor_at = 0.0
                    print(f'Sensor USB connected: {port}', flush=True)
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
                if line.startswith('{'):
                    reading = json.loads(line)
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

def run():
    global preview_frame, preview_sequence, preview_at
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
    detector = cv2.QRCodeDetector()
    camera = None
    opened_camera_url = None
    last_camera_attempt = 0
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
    last_heartbeat = time.monotonic()
    last_upload_attempt = 0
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
    decode_future = None
    # The preview and QR detection run regardless of whether staff opened the page.
    # The authenticated API validates each Blossom booking before allocating a queue.
    station = {'status': 'ready', 'camera_active': False}
    print('Clinic IoT bridge running. Waiting for ESP32-CAM and USB sensor station.', flush=True)
    while True:
        now = time.monotonic()
        if status_future is not None and status_future.done():
            try:
                station = status_future.result()
                gate.select(station['appointment_id'] if station['sensor_active'] else None)
                prototype_gate.select(station['appointment_id'] if station['sensor_active'] else None)
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Clinic API unavailable: {error}', flush=True)
            status_future = None
            last_status = now
        if status_future is None and now - last_status >= 30:
            status_future = api_workers.submit(api, 'GET', '/station/status')
            last_status = now
        with lock:
            target_camera_url = camera_stream_url
            usb_jpeg = serial_camera_frame
            usb_frame_at = serial_camera_at
            usb_sequence = serial_camera_sequence
        usb_recent = bool(usb_jpeg) and now - usb_frame_at < 3
        if camera is not None and opened_camera_url != target_camera_url:
            camera.close()
            camera = None
            opened_camera_url = None
        # Keep one video connection open independently of staff login and preview.
        if camera is None and not usb_recent and now - last_camera_attempt >= 3:
            last_camera_attempt = now
            try:
                camera = MjpegStream(target_camera_url)
            except (requests.RequestException, OSError) as error:
                camera = None
                print(f'ESP32-CAM stream unavailable: {type(error).__name__}', flush=True)
            if camera is not None:
                opened_camera_url = target_camera_url
                print('ESP32-CAM stream connected.', flush=True)
        frame = None
        if camera is not None:
            stream_failed = False
            try:
                jpeg = camera.read_frame()
                frame = cv2.imdecode(np.frombuffer(jpeg, dtype=np.uint8), cv2.IMREAD_COLOR)
            except (requests.RequestException, ConnectionError, StopIteration, OSError, ValueError):
                stream_failed = True
            if stream_failed:
                camera.close()
                camera = None
                with preview_condition:
                    preview_frame = b''
                    preview_condition.notify_all()
                print('ESP32-CAM stream lost. Reconnecting.', flush=True)
        if frame is None and usb_recent and usb_sequence != last_serial_sequence:
            last_serial_sequence = usb_sequence
            frame = cv2.imdecode(np.frombuffer(usb_jpeg, dtype=np.uint8), cv2.IMREAD_COLOR)
        if frame is not None:
            last_frame_at = time.monotonic()
            if now - last_preview_at >= 0.08:
                preview = frame.copy()
                cv2.rectangle(preview, (0, 0), (128, 24), (30, 20, 45), -1)
                cv2.putText(preview, time.strftime('LIVE %H:%M:%S'), (5, 17),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.43, (255, 255, 255), 1, cv2.LINE_AA)
                encoded, jpeg = cv2.imencode('.jpg', preview, [cv2.IMWRITE_JPEG_QUALITY, 70])
                if encoded:
                    with preview_condition:
                        preview_frame = jpeg.tobytes()
                        preview_sequence += 1
                        preview_at = time.monotonic()
                        preview_condition.notify_all()
                    if not first_preview_sent:
                        print('First live camera frame is available.', flush=True)
                        first_preview_sent = True
                last_preview_at = now
            if (decode_future is None and station.get('status') in ('ready', 'paused')
                    and now - last_decode_at >= 0.25):
                decode_future = qr_workers.submit(detector.detectAndDecode, frame.copy())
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
        if (camera is None and now - max(last_frame_at, started_at) > 40
                and now - last_usb_reset > 60):
            last_usb_reset = now
            if reset_camera_usb():
                last_camera_attempt = now + 12
        blossom_qr_visible = bool(now - last_qr_seen_at < 1)
        if scan_future is not None and scan_future.done():
            try:
                result = scan_future.result()
                print('Checked in queue ' + str(result.get('queue_number', '')), flush=True)
                if not result.get('already_checked_in'):
                    station['status'] = 'scanned'
                    station['camera_active'] = False
                    threading.Thread(target=play_check_in_sound, daemon=True).start()
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'QR check-in: {error}', flush=True)
                last_scan[last_decoded_code] = time.monotonic() - 12
            scan_future = None
        if blossom_qr_visible and scan_future is None and now - last_scan.get(last_decoded_code, 0) > 15:
            last_scan[last_decoded_code] = now
            scan_future = scan_workers.submit(api, 'POST', '/check-in', json={
                'qr_code': last_decoded_code, 'station_id': 1,
            })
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
            if station.get('sensor_active'):
                gate.select(station.get('appointment_id'))
                prototype_gate.select(station.get('appointment_id'))
        if vitals_future is not None and vitals_future.done():
            try:
                result = vitals_future.result()
                print('Sensor result saved for visit #' + str(result['appointment_id']), flush=True)
                gate.select(None)
                prototype_gate.select(None)
                station['sensor_active'] = False
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Vitals upload: {error}', flush=True)
            vitals_future = None
        if (vitals_future is None and station.get('sensor_active') and station.get('qr_code')
                and sensor_recent and reading and sensor_time != last_processed_sensor_at):
            last_processed_sensor_at = sensor_time
            prototype = bool(reading.get('prototype_mode'))
            stable = prototype_gate.feed(reading) if prototype else gate.feed(reading)
            if stable and now - last_upload_attempt > 5:
                last_upload_attempt = now
                endpoint = '/prototype-height' if prototype else '/vitals'
                vitals_future = api_workers.submit(api, 'POST', endpoint, json={
                    **stable, 'qr_code': station['qr_code'], 'station_id': 1,
                })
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
        if camera is None:
            time.sleep(0.25)


if __name__ == '__main__':
    try:
        run()
    except KeyboardInterrupt:
        print('Clinic IoT bridge stopped.', flush=True)
