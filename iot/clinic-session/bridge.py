"""ESP32-CAM QR + USB ESP32 vitals bridge. Run on the reception computer."""
import json
import hmac
import os
import re
import threading
import time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

import cv2
import requests
import serial
from serial.tools import list_ports

from measurement import MeasurementGate
from camera_discovery import camera_ip_from_serial, stream_url_with_ip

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
preview_condition = threading.Condition()
preview_frame = b''
preview_sequence = 0
camera_stream_url = CAMERA_URL
camera_port = None
camera_discovered = threading.Event()


class PreviewHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        global preview_frame, preview_sequence
        request = urlparse(self.path)
        supplied = parse_qs(request.query).get('key', [''])[0]
        if request.path != '/preview' or not CAMERA_KEY or not hmac.compare_digest(supplied, CAMERA_KEY):
            self.send_error(403)
            return
        self.send_response(200)
        self.send_header('Content-Type', 'multipart/x-mixed-replace; boundary=frame')
        self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        seen = 0
        try:
            while True:
                with preview_condition:
                    preview_condition.wait_for(lambda: preview_sequence != seen, timeout=5)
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


def preview_worker():
    try:
        ThreadingHTTPServer(('127.0.0.1', PREVIEW_PORT), PreviewHandler).serve_forever()
    except OSError as error:
        print(f'Local camera preview unavailable: {error}', flush=True)


def api(method, path, **kwargs):
    # A cold Supabase connection can take longer than the local camera startup.
    response = requests.request(method, API + path, headers=HEADERS, timeout=(3, 25), **kwargs)
    data = response.json()
    if not response.ok:
        raise RuntimeError(data.get('message', 'Clinic API error'))
    return data


def candidate_ports():
    known = {0x10C4, 0x1A86, 0x303A, 0x0403, 0x067B}
    override = setting('IOT_SENSOR_PORT')
    if override:
        return [override]
    return [port.device for port in list_ports.comports()
            if port.vid in known or any(word in (port.description or '').lower()
                                     for word in ('esp32', 'cp210', 'ch340', 'usb serial'))]


def serial_port_worker(port):
    global latest_sensor, last_sensor_at, camera_stream_url, camera_port

    try:
        print(f'IoT USB: checking {port}', flush=True)
        with serial.Serial(port, 115200, timeout=0.5, dsrdtr=False, rtscts=False) as device:
            # USB programmer boards hold ESP32-CAM in reset when these lines remain asserted.
            device.dtr = False
            device.rts = False
            deadline = time.monotonic() + 35
            ready = False
            while time.monotonic() < deadline:
                line = device.readline().decode('utf-8', errors='replace').strip()
                camera_ip = camera_ip_from_serial(line)
                if camera_ip:
                    with lock:
                        camera_stream_url = stream_url_with_ip(CAMERA_URL, camera_ip)
                        camera_port = port
                    camera_discovered.set()
                    print(f'ESP32-CAM found on {port} at {camera_ip}.', flush=True)
                    return
                if line == 'BC-IOT-READY':
                    ready = True
                    print(f'Sensor USB connected: {port}', flush=True)
                    break
            if not ready:
                return
            last_line = time.monotonic()
            while True:
                line = device.readline().decode('utf-8', errors='replace').strip()
                if not line:
                    if time.monotonic() - last_line > 10:
                        return
                    continue
                last_line = time.monotonic()
                if line.startswith('{'):
                    reading = json.loads(line)
                    if reading.get('type') == 'vitals':
                        with lock:
                            latest_sensor = reading
                            last_sensor_at = time.monotonic()
    except (OSError, serial.SerialException, ValueError, json.JSONDecodeError) as error:
        print(f'IoT USB unavailable on {port}: {error}', flush=True)


def serial_worker():
    # A sensor can stream continuously; give each USB device its own reader.
    active_ports = {}
    while True:
        for port in candidate_ports():
            if port == camera_port:
                continue
            worker = active_ports.get(port)
            if worker is None or not worker.is_alive():
                worker = threading.Thread(target=serial_port_worker, args=(port,), daemon=True)
                active_ports[port] = worker
                worker.start()
        time.sleep(3)

def run():
    global preview_frame, preview_sequence
    threading.Thread(target=serial_worker, daemon=True).start()
    threading.Thread(target=preview_worker, daemon=True).start()
    # The .local hostname can stall OpenCV on Windows. Prefer the camera IP
    # announced over USB before opening the first stream.
    camera_discovered.wait(timeout=8)
    detector = cv2.QRCodeDetector()
    camera = None
    opened_camera_url = None
    last_camera_attempt = 0
    last_frame_at = 0
    last_preview_at = 0
    last_decode_at = 0
    last_qr_seen_at = 0
    last_decoded_code = ''
    last_scan = {}
    gate = MeasurementGate()
    last_status = time.monotonic()
    last_heartbeat = time.monotonic()
    last_upload_attempt = 0
    last_arm_attempt = 0
    last_processed_sensor_at = 0
    api_workers = ThreadPoolExecutor(max_workers=4, thread_name_prefix='clinic-api')
    status_future = None
    heartbeat_future = None
    arm_future = None
    scan_future = None
    vitals_future = None
    # Open the USB-discovered stream while Laravel finishes its first request.
    # QR check-in remains disabled until the clinic confirms camera_active.
    station = {'status': 'ready', 'camera_active': False}
    print('Clinic IoT bridge running. Waiting for ESP32-CAM and USB sensor station.', flush=True)
    while True:
        now = time.monotonic()
        if status_future is not None and status_future.done():
            try:
                station = status_future.result()
                gate.select(station['appointment_id'] if station['sensor_active'] else None)
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Clinic API unavailable: {error}', flush=True)
            status_future = None
        if status_future is None and now - last_status >= 10:
            status_future = api_workers.submit(api, 'GET', '/station/status')
            last_status = now
        if arm_future is not None and arm_future.done():
            try:
                arm_future.result()
                station['camera_active'] = True
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Camera activation: {error}', flush=True)
            arm_future = None
        if (camera is not None and station.get('status') == 'ready'
                and not station.get('camera_active') and arm_future is None
                and now - last_arm_attempt >= 10):
            arm_future = api_workers.submit(api, 'POST', '/station/arm-camera')
            last_arm_attempt = now
        with lock:
            target_camera_url = camera_stream_url
        if camera is not None and opened_camera_url != target_camera_url:
            camera.release()
            camera = None
            opened_camera_url = None
        should_capture = station.get('camera_active') or station.get('status') == 'ready'
        if not should_capture and camera is not None:
            camera.release()
            camera = None
        if should_capture and camera is None and now - last_camera_attempt >= 3:
            last_camera_attempt = now
            camera = cv2.VideoCapture(target_camera_url, cv2.CAP_FFMPEG, [
                cv2.CAP_PROP_OPEN_TIMEOUT_MSEC, 5000,
                cv2.CAP_PROP_READ_TIMEOUT_MSEC, 5000,
            ])
            if not camera.isOpened():
                camera.release()
                camera = None
            else:
                opened_camera_url = target_camera_url
                print('ESP32-CAM stream connected.', flush=True)
        if camera is not None:
            ok, frame = camera.read()
            if ok:
                last_frame_at = now
                if station.get('camera_active') and now - last_decode_at >= 0.25:
                    decoded, _, _ = detector.detectAndDecode(frame)
                    last_decode_at = now
                    if decoded and re.fullmatch(r'BC-[A-Z0-9-]{1,39}', decoded, re.IGNORECASE):
                        last_decoded_code = decoded
                        last_qr_seen_at = now
                if now - last_preview_at >= 0.08:
                    encoded, jpeg = cv2.imencode('.jpg', frame, [cv2.IMWRITE_JPEG_QUALITY, 70])
                    if encoded:
                        with preview_condition:
                            preview_frame = jpeg.tobytes()
                            preview_sequence += 1
                            preview_condition.notify_all()
                    last_preview_at = now
            else:
                camera.release()
                camera = None
                print('ESP32-CAM stream lost. Reconnecting…', flush=True)
        blossom_qr_visible = bool(station.get('camera_active') and now - last_qr_seen_at < 1)
        if scan_future is not None and scan_future.done():
            try:
                result = scan_future.result()
                print('Checked in queue ' + str(result.get('queue_number', '')), flush=True)
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'QR check-in: {error}', flush=True)
            scan_future = None
        if blossom_qr_visible and scan_future is None and now - last_scan.get(last_decoded_code, 0) > 15:
            last_scan[last_decoded_code] = now
            scan_future = api_workers.submit(api, 'POST', '/check-in', json={
                'qr_code': last_decoded_code, 'station_id': 1,
            })
        now = time.monotonic()
        with lock:
            reading = latest_sensor
            sensor_time = last_sensor_at
            sensor_recent = now - last_sensor_at < 10
        if vitals_future is not None and vitals_future.done():
            try:
                result = vitals_future.result()
                print('Vitals saved for visit #' + str(result['appointment_id']), flush=True)
                gate.select(None)
                station['sensor_active'] = False
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Vitals upload: {error}', flush=True)
            vitals_future = None
        if (vitals_future is None and station.get('sensor_active') and station.get('qr_code')
                and sensor_recent and reading and not reading.get('prototype_mode')
                and sensor_time != last_processed_sensor_at):
            last_processed_sensor_at = sensor_time
            stable = gate.feed(reading)
            if stable and now - last_upload_attempt > 5:
                last_upload_attempt = now
                vitals_future = api_workers.submit(api, 'POST', '/vitals', json={
                    **stable, 'qr_code': station['qr_code'], 'station_id': 1,
                })
        if heartbeat_future is not None and heartbeat_future.done():
            try:
                heartbeat_future.result()
            except (requests.RequestException, RuntimeError, ValueError):
                pass
            heartbeat_future = None
        if heartbeat_future is None and now - last_heartbeat > 15:
            heartbeat = {'camera': now - last_frame_at < 10, 'sensor': sensor_recent, 'qr_visible': blossom_qr_visible}
            if sensor_recent and reading:
                heartbeat.update({
                    'height_calibrated': bool(reading.get('height_calibrated')),
                    'height_prototype_mode': bool(reading.get('prototype_mode')),
                    'weight_connected': bool(reading.get('weight_connected')),
                    'weight_calibrated': bool(reading.get('weight_calibrated')),
                    'live_height_cm': reading.get('height_cm'),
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
