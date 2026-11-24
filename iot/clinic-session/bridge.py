"""ESP32-CAM QR + USB ESP32 vitals bridge. Run on the reception computer."""
import json
import hmac
import os
import re
import threading
import time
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
    response = requests.request(method, API + path, headers=HEADERS, timeout=7, **kwargs)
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
    detector = cv2.QRCodeDetector()
    camera = None
    opened_camera_url = None
    last_camera_attempt = 0
    last_frame_at = 0
    last_preview_at = 0
    last_scan = {}
    gate = MeasurementGate()
    last_status = 0
    last_heartbeat = 0
    last_upload_attempt = 0
    last_processed_sensor_at = 0
    station = {}
    print('Clinic IoT bridge running. Waiting for ESP32-CAM and USB sensor station.', flush=True)
    while True:
        now = time.monotonic()
        if now - last_status >= 2:
            try:
                station = api('GET', '/station/status')
                gate.select(station['appointment_id'] if station['sensor_active'] else None)
                if camera is not None and station.get('status') == 'ready' and not station.get('camera_active'):
                    api('POST', '/station/arm-camera')
                    station['camera_active'] = True
            except (requests.RequestException, RuntimeError, ValueError) as error:
                print(f'Clinic API unavailable: {error}', flush=True)
            last_status = now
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
            camera = cv2.VideoCapture(target_camera_url)
            if not camera.isOpened():
                camera.release()
                camera = None
            else:
                opened_camera_url = target_camera_url
                print('ESP32-CAM stream connected.', flush=True)
        decoded = ''
        if camera is not None:
            ok, frame = camera.read()
            if ok:
                last_frame_at = now
                if station.get('camera_active'):
                    decoded, _, _ = detector.detectAndDecode(frame)
                if station.get('camera_active') and now - last_preview_at >= 0.2:
                    encoded, jpeg = cv2.imencode('.jpg', frame, [cv2.IMWRITE_JPEG_QUALITY, 75])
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
        blossom_qr_visible = bool(decoded and re.fullmatch(r'BC-[A-Z0-9-]{1,39}', decoded, re.IGNORECASE))
        if station.get('camera_active') and blossom_qr_visible:
            if now - last_scan.get(decoded, 0) > 15:
                last_scan[decoded] = now
                try:
                    result = api('POST', '/check-in', json={'qr_code': decoded, 'station_id': 1})
                    print('Checked in queue ' + str(result.get('queue_number', '')), flush=True)
                except (requests.RequestException, RuntimeError, ValueError) as error:
                    print(f'QR check-in: {error}', flush=True)
        now = time.monotonic()
        with lock:
            reading = latest_sensor
            sensor_time = last_sensor_at
            sensor_recent = now - last_sensor_at < 10
        if station.get('sensor_active') and station.get('qr_code') and sensor_recent and reading and not reading.get('prototype_mode') and sensor_time != last_processed_sensor_at:
            last_processed_sensor_at = sensor_time
            stable = gate.feed(reading)
            if stable and now - last_upload_attempt > 5:
                last_upload_attempt = now
                try:
                    result = api('POST', '/vitals', json={**stable, 'qr_code': station['qr_code'], 'station_id': 1})
                    print('Vitals saved for visit #' + str(result['appointment_id']), flush=True)
                    gate.select(None)
                    station['sensor_active'] = False
                except (requests.RequestException, RuntimeError, ValueError) as error:
                    print(f'Vitals upload: {error}', flush=True)
        if now - last_heartbeat > 5:
            try:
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
                api('POST', '/station/heartbeat', json=heartbeat)
            except (requests.RequestException, RuntimeError, ValueError):
                pass
            last_heartbeat = now
        if camera is None:
            time.sleep(0.25)


if __name__ == '__main__':
    try:
        run()
    except KeyboardInterrupt:
        print('Clinic IoT bridge stopped.', flush=True)
