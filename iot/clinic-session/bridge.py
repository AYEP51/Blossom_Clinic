"""ESP32-CAM QR + USB ESP32 vitals bridge. Run on the reception computer."""
import json
import base64
import hashlib
import hmac
import os
import re
import select
import shutil
import socket
import struct
import subprocess
import sys
import tempfile
import threading
import time
from collections import deque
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
from serial_camera import FRAME_PREFIX, SerialCameraBuffer, read_jpeg_frame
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
def expand_preview_origins(*origins):
    """Allow both 127.0.0.1 and localhost variants for each configured local origin."""
    expanded = set()
    for raw in origins:
        origin = (raw or '').strip().rstrip('/')
        if not origin:
            continue
        expanded.add(origin)
        parsed = urlparse(origin)
        if parsed.scheme and parsed.hostname in ('127.0.0.1', 'localhost'):
            alt_host = 'localhost' if parsed.hostname == '127.0.0.1' else '127.0.0.1'
            port_part = f':{parsed.port}' if parsed.port else ''
            expanded.add(f'{parsed.scheme}://{alt_host}{port_part}')
    return expanded


PREVIEW_ORIGINS = expand_preview_origins(setting('APP_URL'), setting('IOT_PREVIEW_ALLOWED_ORIGIN'))
if not TOKEN:
    raise SystemExit('Set CLINIC_SCANNER_TOKEN in the Laravel .env file first.')

lock = threading.Lock()
latest_sensor = None
last_sensor_at = 0.0
sensor_port = None
sensor_generation = 0
preview_condition = threading.Condition()
preview_frame = b''
preview_frame_lite = b''
preview_sequence = 0
preview_is_interpolated = False
preview_at = 0.0
preview_real_at = 0.0
preview_bgr_prev = None
preview_bgr_curr = None
preview_timestamps = deque(maxlen=40)
preview_fps = 0.0
preview_source_kind = 'waiting'
last_frame_global_at = 0.0
outbox_instance = None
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
scan_event = None
scan_event_id = 0
api_start_lock = threading.Lock()
last_api_start = 0.0
tunnel_public_base = ''
tunnel_changed = threading.Event()
tunnel_process = None
TUNNEL_URL_PATTERN = re.compile(r'https://([a-z0-9\-]+)\.trycloudflare\.com', re.IGNORECASE)
RESERVED_TRYCLOUDFLARE_SUBDOMAINS = frozenset({
    'api', 'www', 'update', 'dash', 'developers', 'blog', 'support', 'status', 'cdn', 'argotunnel',
})


def extract_quick_tunnel_url(line):
    """Return a genuine random Cloudflare quick-tunnel URL, ignoring reserved docs/API hosts."""
    if not line:
        return ''
    for match in TUNNEL_URL_PATTERN.finditer(line):
        sub = match.group(1).lower()
        if sub in RESERVED_TRYCLOUDFLARE_SUBDOMAINS:
            continue
        if sub.count('-') < 2:
            continue
        return f'https://{sub}.trycloudflare.com'
    return ''


def wait_for_tunnel_dns(hostname, stop_event, timeout_s=40.0):
    """Wait via Cloudflare DoH until the quick-tunnel A record is live so Windows DNS never negative-caches NXDOMAIN."""
    if not hostname:
        return False
    deadline = time.monotonic() + timeout_s
    doh_errors = 0
    while time.monotonic() < deadline and not stop_event.is_set():
        try:
            resp = requests.get(
                'https://cloudflare-dns.com/dns-query',
                params={'name': hostname, 'type': 'A'},
                headers={'Accept': 'application/dns-json'},
                timeout=(3, 4),
            )
            if resp.status_code == 200:
                data = resp.json()
                if data.get('Status') == 0 and data.get('Answer'):
                    return True
                doh_errors = 0
        except (requests.RequestException, ValueError, OSError):
            doh_errors += 1
            if doh_errors >= 3:
                stop_event.wait(8.0)
                return True
        if stop_event.wait(2.0):
            return False
    return False


def verify_tunnel_reachable(base_url, attempts=1, delay_s=1.5):
    """Verify the tunnel reaches this bridge's /sync-status endpoint before advertising it."""
    if not base_url or not CAMERA_KEY:
        return False
    probe_url = f'{base_url.rstrip("/")}/sync-status?key={CAMERA_KEY}'
    for idx in range(max(1, attempts)):
        try:
            resp = requests.get(probe_url, timeout=(3, 4))
            if resp.status_code == 200 and isinstance(resp.json(), dict):
                return True
        except (requests.RequestException, ValueError, OSError):
            pass
        if idx + 1 < attempts:
            time.sleep(delay_s)
    return False


def find_cloudflared():
    bundled = ROOT / '.runtime' / 'cloudflared.exe'
    if bundled.is_file():
        return str(bundled)
    return shutil.which('cloudflared')


def cleanup_stale_cloudflared():
    """Remove orphaned cloudflared quick-tunnel processes & stale logs from earlier runs."""
    tmp = Path(tempfile.gettempdir())
    if os.name == 'nt':
        target_port = f'127.0.0.1:{PREVIEW_PORT}'
        ps_cmd = (
            "Get-CimInstance Win32_Process -Filter \"Name='cloudflared.exe'\" | "
            f"Where-Object {{ $_.CommandLine -like '*{target_port}*' }} | "
            "ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }"
        )
        try:
            subprocess.run(
                ['powershell.exe', '-NoProfile', '-NonInteractive', '-Command', ps_cmd],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                timeout=8,
                creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0),
                check=False,
            )
        except (OSError, subprocess.TimeoutExpired):
            pass
    for old_log in tmp.glob('blossom-cloudflared-*.log'):
        try:
            old_log.unlink()
        except OSError:
            pass


def tunnel_worker():
    """Expose local live video stream over HTTPS via a verified Cloudflare quick tunnel."""
    global tunnel_public_base, tunnel_process
    exe = find_cloudflared()
    if not exe:
        print('cloudflared not found; remote phones will use snapshot fallback.', flush=True)
        return
    cleanup_stale_cloudflared()
    flags = (subprocess.CREATE_NO_WINDOW | 0x00000020) if os.name == 'nt' else 0
    while True:
        proc = None
        stop_watchdog = threading.Event()
        verified_state = {'url': ''}
        cf_log = Path(tempfile.gettempdir()) / f'blossom-cloudflared-{os.getpid()}-{int(time.time() * 1000)}.log'
        cf_log.parent.mkdir(parents=True, exist_ok=True)

        def verify_and_watch(candidate_url, active_proc):
            global tunnel_public_base
            # Confirm via Cloudflare DoH first so Windows DNS does not negative-cache NXDOMAIN for 60s.
            hostname = urlparse(candidate_url).hostname or ''
            if not wait_for_tunnel_dns(hostname, stop_watchdog, timeout_s=40.0) or stop_watchdog.is_set() or active_proc.poll() is not None:
                print(f'Video tunnel DNS not ready, retrying: {candidate_url}', flush=True)
                if active_proc.poll() is None:
                    try:
                        active_proc.terminate()
                    except OSError:
                        pass
                return
            if stop_watchdog.wait(1.5) or active_proc.poll() is not None:
                return
            if not verify_tunnel_reachable(candidate_url, attempts=10, delay_s=2.5):
                print(f'Video tunnel candidate unreachable, retrying: {candidate_url}', flush=True)
                if active_proc.poll() is None:
                    try:
                        active_proc.terminate()
                    except OSError:
                        pass
                return
            if stop_watchdog.is_set() or active_proc.poll() is not None:
                return
            verified_state['url'] = candidate_url
            with lock:
                changed = candidate_url != tunnel_public_base
                tunnel_public_base = candidate_url
            if changed:
                tunnel_changed.set()
                print(f'Live HTTPS video tunnel verified & ready: {candidate_url}', flush=True)
            failures = 0
            while not stop_watchdog.is_set() and active_proc.poll() is None:
                if stop_watchdog.wait(15.0):
                    return
                if verify_tunnel_reachable(candidate_url, attempts=1):
                    failures = 0
                else:
                    failures += 1
                    print(f'Video tunnel health check failed ({failures}/3): {candidate_url}', flush=True)
                    if failures >= 3:
                        with lock:
                            if tunnel_public_base == candidate_url:
                                tunnel_public_base = ''
                                tunnel_changed.set()
                        try:
                            active_proc.terminate()
                        except OSError:
                            pass
                        return

        try:
            try:
                if cf_log.exists():
                    cf_log.unlink()
            except OSError:
                pass
            proc = subprocess.Popen(
                [
                    exe, 'tunnel', '--url', f'http://127.0.0.1:{PREVIEW_PORT}',
                    '--no-autoupdate', '--protocol', 'http2', '--logfile', str(cf_log),
                ],
                stdout=subprocess.DEVNULL,
                stderr=subprocess.DEVNULL,
                creationflags=flags,
            )
            tunnel_process = proc
            log_offset = 0
            candidate_url = ''
            candidate_at = 0.0
            registered = False
            verifier_started = False
            while proc.poll() is None:
                if cf_log.exists():
                    try:
                        with cf_log.open('r', encoding='utf-8', errors='replace') as fh:
                            fh.seek(log_offset)
                            chunk = fh.read()
                            log_offset = fh.tell()
                        for line in chunk.splitlines():
                            if not candidate_url:
                                found = extract_quick_tunnel_url(line)
                                if found:
                                    candidate_url = found
                                    candidate_at = time.monotonic()
                            if 'Registered tunnel connection' in line:
                                registered = True
                    except OSError:
                        pass
                if (
                    candidate_url
                    and not verifier_started
                    and (registered or (time.monotonic() - candidate_at >= 20.0))
                ):
                    verifier_started = True
                    print(f'Video tunnel candidate detected (registered={registered}): {candidate_url}', flush=True)
                    threading.Thread(
                        target=verify_and_watch,
                        args=(candidate_url, proc),
                        daemon=True,
                        name='tunnel-watchdog',
                    ).start()
                time.sleep(0.4)
        except OSError as error:
            print(f'Video tunnel unavailable: {error}', flush=True)
        finally:
            stop_watchdog.set()
            if proc is not None and proc.poll() is None:
                try:
                    proc.terminate()
                    proc.wait(timeout=3)
                except (OSError, subprocess.TimeoutExpired):
                    try:
                        proc.kill()
                    except OSError:
                        pass
            tunnel_process = None
            try:
                if cf_log.exists():
                    cf_log.unlink()
            except OSError:
                pass
            with lock:
                if tunnel_public_base:
                    tunnel_public_base = ''
                    tunnel_changed.set()
        time.sleep(4)


def set_scan_event(status, message, qr_code='', queue_number=None, patient_name=None,
                   service_type_label=None, slot_label=None):
    """Record the latest QR scan event for instant browser beep & queue display."""
    global scan_event, scan_event_id
    with lock:
        scan_event_id += 1
        scan_event = {
            'id': scan_event_id,
            'status': status,
            'qr_code': qr_code,
            'queue_number': queue_number,
            'patient_name': patient_name,
            'service_type_label': service_type_label,
            'slot_label': slot_label,
            'message': message,
            'at': round(time.time(), 3),
        }
        return scan_event


def enhance_live_frame(jpeg_bytes):
    """Validate and rapidly upscale/sharpen ESP32-CAM JPEG into crisp HD + lite frames."""
    if not jpeg_bytes or len(jpeg_bytes) < 400:
        return None, None, None
    if jpeg_bytes[:2] != b'\xff\xd8' or jpeg_bytes[-2:] != b'\xff\xd9' or b'\xff\xda' not in jpeg_bytes:
        return None, None, None
    try:
        img = cv2.imdecode(np.frombuffer(jpeg_bytes, dtype=np.uint8), cv2.IMREAD_COLOR)
        if img is None or img.shape[0] < 60 or img.shape[1] < 60:
            return None, None, None
        h, w = img.shape[:2]
        if w < 560:
            target_w = min(640, w * 2)
            target_h = max(1, int(h * (target_w / w)))
            upscaled = cv2.resize(img, (target_w, target_h), interpolation=cv2.INTER_LINEAR)
            blurred = cv2.GaussianBlur(upscaled, (0, 0), 0.9)
            hd_bgr = cv2.addWeighted(upscaled, 1.18, blurred, -0.18, 0)
        else:
            blurred = cv2.GaussianBlur(img, (0, 0), 0.8)
            hd_bgr = cv2.addWeighted(img, 1.12, blurred, -0.12, 0)
        hd_ok, hd_enc = cv2.imencode('.jpg', hd_bgr, [int(cv2.IMWRITE_JPEG_QUALITY), 80])
        if not hd_ok:
            return None, None, None
        lite_w = min(420, hd_bgr.shape[1])
        lite_h = max(1, int(hd_bgr.shape[0] * (lite_w / hd_bgr.shape[1])))
        lite_bgr = cv2.resize(hd_bgr, (lite_w, lite_h), interpolation=cv2.INTER_AREA)
        lite_ok, lite_enc = cv2.imencode('.jpg', lite_bgr, [int(cv2.IMWRITE_JPEG_QUALITY), 62])
        return hd_enc.tobytes(), (lite_enc.tobytes() if lite_ok else hd_enc.tobytes()), hd_bgr
    except (cv2.error, ValueError):
        return None, None, None


def publish_preview_frame(jpeg, source_kind='wifi', lite_jpeg=None, bgr=None, is_interpolated=False):
    """Publish a camera JPEG immediately to connected browser previews with zero main-loop lag."""
    global preview_frame, preview_frame_lite, preview_sequence, preview_is_interpolated
    global preview_at, preview_real_at, preview_bgr_prev, preview_bgr_curr
    global preview_fps, preview_source_kind, last_frame_global_at
    if not jpeg:
        return
    now_mono = time.monotonic()
    with preview_condition:
        preview_frame = jpeg
        preview_frame_lite = lite_jpeg or jpeg
        preview_sequence += 1
        preview_is_interpolated = bool(is_interpolated)
        preview_at = now_mono
        if not is_interpolated:
            preview_real_at = now_mono
            last_frame_global_at = now_mono
            preview_source_kind = source_kind
            if bgr is not None:
                preview_bgr_prev = preview_bgr_curr
                preview_bgr_curr = bgr
        preview_timestamps.append(now_mono)
        cutoff = now_mono - 1.5
        while preview_timestamps and preview_timestamps[0] < cutoff:
            preview_timestamps.popleft()
        if len(preview_timestamps) >= 2:
            span = max(0.05, preview_timestamps[-1] - preview_timestamps[0])
            preview_fps = round((len(preview_timestamps) - 1) / span, 1)
        preview_condition.notify_all()


def smooth_motion_worker():
    """Emit one subtle motion-blended fill frame between real captures for silky-smooth video."""
    last_filled_real_at = 0.0
    while True:
        time.sleep(0.025)
        with preview_condition:
            now_mono = time.monotonic()
            real_at = preview_real_at
            prev_bgr = preview_bgr_prev
            curr_bgr = preview_bgr_curr
            src_kind = preview_source_kind
            elapsed = now_mono - real_at
            should_fill = (
                prev_bgr is not None
                and curr_bgr is not None
                and prev_bgr.shape == curr_bgr.shape
                and real_at > 0
                and last_filled_real_at != real_at
                and 0.048 <= elapsed <= 0.25
            )
        if not should_fill:
            continue
        last_filled_real_at = real_at
        try:
            blended = cv2.addWeighted(prev_bgr, 0.35, curr_bgr, 0.65, 0)
            ok, enc = cv2.imencode('.jpg', blended, [int(cv2.IMWRITE_JPEG_QUALITY), 80])
            if not ok:
                continue
            with preview_condition:
                # Drop fill if a fresher real frame arrived while encoding.
                if preview_real_at != real_at:
                    continue
            publish_preview_frame(enc.tobytes(), source_kind=src_kind, is_interpolated=True)
        except (cv2.error, ValueError):
            pass


BLOSSOM_QR_PATTERN = re.compile(r'^BC-[A-Z0-9]{2,39}(?:-[A-Z0-9]{1,20})*$')


def is_blossom_clinic_qr(raw_value):
    """Return True strictly for genuine Blossom Clinic booking QR tokens (BC-...)."""
    if not isinstance(raw_value, str):
        return False
    candidate = raw_value.strip().upper()
    if not candidate or len(candidate) > 42:
        return False
    return bool(BLOSSOM_QR_PATTERN.fullmatch(candidate))


def decode_qr_fast(detector, frame, deep_scan=False):
    """Fast QR detector that skips heavy passes when no QR is in view to keep live video silky-smooth."""
    if frame is None or frame.size == 0:
        return '', None, None
    decoded, points, straight = detector.detectAndDecode(frame)
    if decoded:
        return decoded, points, straight
    gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY) if frame.ndim == 3 else frame
    # Quick locator check (<2ms): skip expensive CLAHE/blur/upscale when no QR pattern is present.
    if not deep_scan and hasattr(detector, 'detect'):
        found, _ = detector.detect(gray)
        if not found:
            return '', None, None
    clahe = cv2.createCLAHE(clipLimit=2.4, tileGridSize=(8, 8))
    enhanced = clahe.apply(gray)
    decoded, points, straight = detector.detectAndDecode(enhanced)
    if decoded:
        return decoded, points, straight
    blurred = cv2.GaussianBlur(enhanced, (0, 0), 1.2)
    sharpened = cv2.addWeighted(enhanced, 1.55, blurred, -0.55, 0)
    decoded, points, straight = detector.detectAndDecode(sharpened)
    if decoded:
        return decoded, points, straight
    height, width = gray.shape[:2]
    if height >= 120 and width >= 120:
        margin_y = int(height * 0.12)
        margin_x = int(width * 0.12)
        crop = sharpened[margin_y:height - margin_y, margin_x:width - margin_x]
        upscaled = cv2.resize(crop, None, fx=1.5, fy=1.5, interpolation=cv2.INTER_CUBIC)
        decoded, points, straight = detector.detectAndDecode(upscaled)
        if decoded:
            return decoded, points, straight
    return '', None, None


def is_clean_jpeg(jpeg_bytes):
    """Validate JPEG integrity without dropping valid frames of uniform walls or desks."""
    if not jpeg_bytes or len(jpeg_bytes) < 400:
        return False
    if jpeg_bytes[:2] != b'\xff\xd8' or jpeg_bytes[-2:] != b'\xff\xd9' or b'\xff\xda' not in jpeg_bytes:
        return False
    try:
        frame = cv2.imdecode(np.frombuffer(jpeg_bytes, dtype=np.uint8), cv2.IMREAD_COLOR)
        if frame is None or frame.shape[0] < 60 or frame.shape[1] < 60:
            return False
        return True
    except (cv2.error, ValueError):
        return False


def decode_qr_from_jpeg(detector, jpeg_bytes, deep_scan=False):
    """Decode JPEG bytes off the main loop so live video streaming never stalls."""
    if not jpeg_bytes:
        return '', None, None
    frame = cv2.imdecode(np.frombuffer(jpeg_bytes, dtype=np.uint8), cv2.IMREAD_COLOR)
    if frame is None:
        return '', None, None
    return decode_qr_fast(detector, frame, deep_scan=deep_scan)


WS_MAGIC_GUID = '258EAFA5-E914-47DA-95CA-C5AB0DC85B11'


def encode_ws_binary_frame(payload):
    """Encode a raw bytes payload as an unmasked RFC 6455 server-to-client binary frame."""
    length = len(payload)
    if length < 126:
        header = bytes((0x82, length))
    elif length <= 65535:
        header = b'\x82\x7e' + struct.pack('!H', length)
    else:
        header = b'\x82\x7f' + struct.pack('!Q', length)
    return header + payload


class ReusableThreadingHTTPServer(ThreadingHTTPServer):
    allow_reuse_address = True
    daemon_threads = True
    request_queue_size = 64

    def handle_error(self, request, client_address):
        exc_type, _, _ = sys.exc_info()
        if exc_type is not None and issubclass(
            exc_type, (ConnectionAbortedError, ConnectionResetError, BrokenPipeError, TimeoutError)
        ):
            return
        super().handle_error(request, client_address)


class PreviewHandler(BaseHTTPRequestHandler):
    protocol_version = 'HTTP/1.1'

    def setup(self):
        super().setup()
        try:
            self.connection.setsockopt(socket.IPPROTO_TCP, socket.TCP_NODELAY, 1)
            self.connection.settimeout(4.0)
        except OSError:
            pass

    def _write_chunk(self, data):
        if not data:
            return
        self.wfile.write(f'{len(data):x}\r\n'.encode('ascii') + data + b'\r\n')
        self.wfile.flush()

    def _serve_websocket_video(self):
        ws_key = self.headers.get('Sec-WebSocket-Key', '').strip()
        if not ws_key:
            self.send_error(400, 'Missing Sec-WebSocket-Key')
            return
        accept = base64.b64encode(
            hashlib.sha1((ws_key + WS_MAGIC_GUID).encode('ascii')).digest()
        ).decode('ascii')
        try:
            response = (
                'HTTP/1.1 101 Switching Protocols\r\n'
                'Upgrade: websocket\r\n'
                'Connection: Upgrade\r\n'
                f'Sec-WebSocket-Accept: {accept}\r\n'
                'Cache-Control: no-store\r\n'
                '\r\n'
            ).encode('ascii')
            self.connection.sendall(response)
        except OSError:
            return

        seen = 0
        last_sent_at = 0.0
        last_ping_at = time.monotonic()
        slow_mode = False
        try:
            with preview_condition:
                if preview_frame:
                    seen, initial_frame = preview_sequence, preview_frame
                else:
                    initial_frame = None
            if initial_frame:
                t_send = time.monotonic()
                self.connection.sendall(encode_ws_binary_frame(initial_frame))
                last_sent_at = time.monotonic()
                slow_mode = (last_sent_at - t_send) > 0.09
            while True:
                # Non-blockingly respond to client WebSocket Ping/Close control frames.
                try:
                    readable, _, _ = select.select([self.connection], [], [], 0)
                    if readable:
                        ctrl = self.connection.recv(256)
                        if not ctrl:
                            return
                        opcode = ctrl[0] & 0x0F
                        if opcode == 0x8:
                            try:
                                self.connection.sendall(b'\x88\x00')
                            except OSError:
                                pass
                            return
                        if opcode == 0x9:
                            self.connection.sendall(b'\x8a\x00')
                except OSError:
                    return

                with preview_condition:
                    preview_condition.wait_for(lambda: preview_sequence != seen, timeout=0.6)
                    now_mono = time.monotonic()
                    if preview_sequence == seen:
                        if now_mono - last_ping_at >= 10.0:
                            self.connection.sendall(b'\x89\x00')
                            last_ping_at = now_mono
                        if not preview_frame or now_mono - preview_at > 25:
                            return
                        if now_mono - last_sent_at < 2.0:
                            continue
                        frame = preview_frame_lite if (slow_mode and preview_frame_lite) else preview_frame
                    else:
                        if not preview_frame:
                            continue
                        if slow_mode and preview_is_interpolated:
                            seen = preview_sequence
                            continue
                        seen = preview_sequence
                        frame = preview_frame_lite if (slow_mode and preview_frame_lite) else preview_frame
                t_send = time.monotonic()
                self.connection.sendall(encode_ws_binary_frame(frame))
                last_sent_at = time.monotonic()
                write_s = last_sent_at - t_send
                if write_s > 0.09:
                    slow_mode = True
                elif write_s < 0.045:
                    slow_mode = False
                if last_sent_at - last_ping_at >= 10.0:
                    self.connection.sendall(b'\x89\x00')
                    last_ping_at = last_sent_at
        except (BrokenPipeError, ConnectionAbortedError, ConnectionResetError, OSError):
            pass

    def do_GET(self):
        global preview_frame, preview_sequence
        request = urlparse(self.path)
        supplied = parse_qs(request.query).get('key', [''])[0]
        if request.path not in ('/preview', '/ws-video', '/sync-status') or not CAMERA_KEY or not hmac.compare_digest(supplied, CAMERA_KEY):
            self.send_error(403)
            return
        if request.path == '/ws-video':
            self._serve_websocket_video()
            return
        if request.path == '/sync-status':
            with lock:
                current_event = dict(scan_event) if scan_event else None
            pending = outbox_instance.summary() if outbox_instance is not None else {
                'pending_scans': 0, 'pending_vitals': 0, 'total': 0
            }
            alive = bool(preview_frame) and (time.monotonic() - preview_at <= 15)
            body = json.dumps({
                'message': sync_message,
                'frame_sequence': preview_sequence,
                'measurement_step': measurement_step,
                'sensor': measurement_diagnostics,
                'preview_alive': alive,
                'preview_fps': preview_fps if alive else 0.0,
                'preview_source': preview_source_kind if alive else 'offline',
                'pending_sync': pending,
                'scan_event': current_event,
            }).encode()
            self.send_response(200)
            self.send_header('Content-Type', 'application/json')
            self.send_header('Content-Length', str(len(body)))
            self.send_header('Cache-Control', 'no-store')
            self.allow_origin()
            self.end_headers()
            try:
                self.wfile.write(body)
                self.wfile.flush()
            except (BrokenPipeError, ConnectionAbortedError, ConnectionResetError, OSError):
                pass
            return
        with preview_condition:
            available = bool(preview_frame) and time.monotonic() - preview_at <= 15
        if not available:
            try:
                self.send_error(503, 'Camera stream is starting')
            except (BrokenPipeError, ConnectionAbortedError, ConnectionResetError):
                pass
            return
        self.send_response(200)
        self.send_header('Content-Type', 'multipart/x-mixed-replace; boundary=frame')
        self.send_header('Transfer-Encoding', 'chunked')
        self.send_header('Connection', 'close')
        self.send_header('Cache-Control', 'no-store, no-cache, must-revalidate')
        self.send_header('X-Accel-Buffering', 'no')
        self.allow_origin()
        self.end_headers()
        seen = 0
        last_sent_at = 0.0
        slow_mode = False
        try:
            # Emit the latest valid HD frame immediately so the browser paints frame #1 in <20ms.
            with preview_condition:
                if preview_frame:
                    seen, initial_frame = preview_sequence, preview_frame
                else:
                    initial_frame = None
            if initial_frame:
                t_send = time.monotonic()
                part = (b'--frame\r\nContent-Type: image/jpeg\r\nContent-Length: ' +
                        str(len(initial_frame)).encode('ascii') + b'\r\n\r\n' + initial_frame + b'\r\n')
                self._write_chunk(part)
                last_sent_at = time.monotonic()
                slow_mode = (last_sent_at - t_send) > 0.09
            while True:
                with preview_condition:
                    preview_condition.wait_for(lambda: preview_sequence != seen, timeout=1.0)
                    now_mono = time.monotonic()
                    if preview_sequence == seen:
                        if not preview_frame or now_mono - preview_at > 25:
                            return
                        # Re-send the last good frame gently so brief ESP32-CAM hiccups
                        # never tear down the browser <img> stream and flicker black.
                        if now_mono - last_sent_at < 2.0:
                            continue
                        frame = preview_frame_lite if (slow_mode and preview_frame_lite) else preview_frame
                    else:
                        if not preview_frame:
                            continue
                        # Adaptive bitrate: drop interpolated fill frames on slow mobile links.
                        if slow_mode and preview_is_interpolated:
                            seen = preview_sequence
                            continue
                        seen = preview_sequence
                        frame = preview_frame_lite if (slow_mode and preview_frame_lite) else preview_frame
                t_send = time.monotonic()
                part = (b'--frame\r\nContent-Type: image/jpeg\r\nContent-Length: ' +
                        str(len(frame)).encode('ascii') + b'\r\n\r\n' + frame + b'\r\n')
                self._write_chunk(part)
                last_sent_at = time.monotonic()
                write_s = last_sent_at - t_send
                if write_s > 0.09:
                    slow_mode = True
                elif write_s < 0.045:
                    slow_mode = False
        except (BrokenPipeError, ConnectionResetError, OSError):
            pass

    def do_OPTIONS(self):
        self.send_response(204)
        self.allow_origin()
        self.send_header('Access-Control-Allow-Methods', 'GET, OPTIONS')
        self.send_header('Access-Control-Allow-Headers', '*')
        self.send_header('Access-Control-Max-Age', '600')
        self.end_headers()

    def allow_origin(self):
        origin = self.headers.get('Origin', '')
        parsed = urlparse(origin) if origin else None
        allowed = bool(origin and (
            origin in PREVIEW_ORIGINS
            or (parsed and parsed.scheme == 'https' and (parsed.hostname or '').endswith('.laravel.cloud'))
        ))
        if allowed:
            self.send_header('Access-Control-Allow-Origin', origin)
            self.send_header('Access-Control-Allow-Private-Network', 'true')
            self.send_header('Vary', 'Origin')

    def log_message(self, *_):
        pass


def preview_worker(server):
    server.serve_forever()


def play_tone_safe(kind='accepted'):
    """Play a short non-blocking confirmation or rejection beep on the reception PC."""
    try:
        import winsound
        if kind == 'scanning':
            winsound.Beep(1480, 70)
        elif kind == 'rejected':
            winsound.Beep(320, 130)
            winsound.Beep(220, 180)
        else:
            winsound.Beep(1046, 95)
            winsound.Beep(1568, 140)
    except (ImportError, RuntimeError, OSError):
        try:
            import winsound
            winsound.MessageBeep()
        except (ImportError, RuntimeError, OSError):
            pass


def play_check_in_sound():
    play_tone_safe('accepted')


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
    # Use bounded timeouts and retry once with Connection: close on transient SSL/EOF blips.
    req_timeout = (4, 25) if path in ('/station/status', '/station/heartbeat') else (4, 20)
    last_error = None
    for attempt in range(2):
        req_headers = HEADERS if attempt == 0 else {**HEADERS, 'Connection': 'close'}
        try:
            response = requests.request(method, API + path, headers=req_headers, timeout=req_timeout, **kwargs)
            last_error = None
            break
        except (requests.exceptions.SSLError, requests.ConnectionError) as error:
            last_error = error
            if attempt == 0:
                time.sleep(0.25)
                continue
            ensure_local_api()
            raise
    if last_error is not None:
        raise last_error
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
        baud_candidates = (460800, 921600, 115200) if details and details.vid == 0x0403 else (115200, 460800, 921600)
        initial_baud = baud_candidates[0]
        with serial.Serial(port, initial_baud, timeout=0.5, dsrdtr=False, rtscts=False) as device:
            # Expand Windows FTDI serial RX buffer (default 4 KB overflows mid-JPEG).
            if hasattr(device, 'set_buffer_size'):
                try:
                    device.set_buffer_size(rx_size=131072, tx_size=8192)
                except (OSError, serial.SerialException):
                    pass
            # USB programmer boards hold ESP32-CAM in reset when these lines remain asserted.
            device.dtr = False
            device.rts = False
            deadline = time.monotonic() + 55
            baud_idx = 0
            next_baud_at = time.monotonic() + 6
            ready = False
            while time.monotonic() < deadline:
                if time.monotonic() >= next_baud_at:
                    baud_idx = (baud_idx + 1) % len(baud_candidates)
                    device.baudrate = baud_candidates[baud_idx]
                    next_baud_at = time.monotonic() + 6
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
            usb_mode_acked = False
            if kind == 'camera':
                # Switch to low-latency rolling chunk reads so dropped serial bytes never stall video.
                device.timeout = 0.05
                cam_buf = SerialCameraBuffer()
                while True:
                    if port == camera_port and usb_video_requested.is_set():
                        if not usb_mode_acked:
                            device.write(b'BC-CAM-USB\n')
                        usb_video_requested.clear()
                    if port == camera_port and camera_reset_requested.is_set():
                        device.dtr = False
                        device.rts = True
                        time.sleep(0.15)
                        device.rts = False
                        usb_mode_acked = False
                        cam_buf = SerialCameraBuffer()
                        camera_reset_requested.clear()
                        camera_discovered.clear()
                        print(f'ESP32-CAM reset on {port}; waiting for Wi-Fi reconnect.', flush=True)
                    waiting = device.in_waiting
                    chunk = device.read(max(1, min(waiting, 16384))) if waiting else device.read(1)
                    if not chunk:
                        continue
                    last_line = time.monotonic()
                    for event_kind, payload in cam_buf.feed(chunk):
                        if event_kind == 'line':
                            line = payload
                            if any(token in line for token in (
                                'Configured hotspot', 'Wi-Fi', 'Camera init', 'Camera sensor',
                                'Native JPEG', 'Camera stream stalled', 'BC-CAM-READY',
                            )):
                                safe_line = line.encode('ascii', errors='replace').decode('ascii')
                                print(f'ESP32-CAM ({port}): {safe_line}', flush=True)
                            camera_ip = camera_ip_from_serial(line)
                            if camera_ip:
                                discovered_url = stream_url_with_ip(CAMERA_URL, camera_ip)
                                with lock:
                                    changed = discovered_url != camera_stream_url
                                    camera_stream_url = discovered_url
                                    camera_port = port
                                usb_mode_acked = False
                                camera_discovered.set()
                                if changed:
                                    print(f'ESP32-CAM Wi-Fi IP changed to {camera_ip}; reconnecting video.', flush=True)
                            elif line == 'BC-CAM-USB-ACTIVE':
                                if not usb_mode_acked:
                                    print('ESP32-CAM switched to USB-only video.', flush=True)
                                usb_mode_acked = True
                        elif event_kind == 'frame':
                            jpeg = payload
                            hd_jpeg, lite_jpeg, hd_bgr = enhance_live_frame(jpeg)
                            if hd_jpeg is not None:
                                usb_mode_acked = True
                                with lock:
                                    camera_port = port
                                    first_usb_frame = serial_camera_sequence == 0
                                    serial_camera_frame = jpeg
                                    serial_camera_at = time.monotonic()
                                    serial_camera_sequence += 1
                                    wifi_stale = time.monotonic() - wifi_frame[0] > 1.5
                                if wifi_stale:
                                    publish_preview_frame(hd_jpeg, source_kind='usb', lite_jpeg=lite_jpeg, bgr=hd_bgr)
                                if first_usb_frame:
                                    print('ESP32-CAM USB video frames received.', flush=True)
            else:
                while True:
                    line = device.readline().decode('utf-8', errors='replace').strip()
                    if not line:
                        if time.monotonic() - last_line > 10:
                            return
                        continue
                    last_line = time.monotonic()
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
        time.sleep(1.5)

def cloud_preview_relay_worker():
    """Upload lightweight raw binary JPEG frames concurrently, dropping stale frames for zero lag."""
    last_captured_seq = -1
    last_dispatch_at = 0.0
    relay_lock = threading.Lock()
    relay_state = {'latest': None, 'inflight': 0}
    thread_local = threading.local()
    relay_url = API + '/station/preview-frame'
    binary_headers = {
        'X-Clinic-Scanner-Key': TOKEN,
        'Accept': 'application/json',
        'Content-Type': 'image/jpeg',
    }

    def get_session():
        sess = getattr(thread_local, 'session', None)
        if sess is None:
            sess = requests.Session()
            sess.headers.update(binary_headers)
            thread_local.session = sess
        return sess

    def upload_worker():
        while True:
            with relay_lock:
                payload = relay_state['latest']
                if payload is None:
                    relay_state['inflight'] = max(0, relay_state['inflight'] - 1)
                    return
                relay_state['latest'] = None
            try:
                get_session().post(relay_url, data=payload, timeout=(2, 3))
            except (requests.RequestException, OSError):
                pass

    uploader_pool = ThreadPoolExecutor(max_workers=2, thread_name_prefix='cloud-relay')
    while True:
        with preview_condition:
            if preview_sequence == last_captured_seq:
                preview_condition.wait(timeout=0.25)
            seq = preview_sequence
            jpeg = preview_frame
            fresh = bool(jpeg) and (time.monotonic() - preview_at <= 5.0)
        if not fresh or seq == last_captured_seq:
            continue
        elapsed = time.monotonic() - last_dispatch_at
        with lock:
            tunnel_active = bool(tunnel_public_base)
        # When direct HTTPS live video tunnel is active, keep only a gentle 6s backup frame
        # so zero upload bandwidth or CPU competes with smooth live video streaming.
        min_gap = 6.0 if tunnel_active else 0.12
        if elapsed < min_gap:
            time.sleep(min(0.25, min_gap - elapsed))
            continue
        last_captured_seq = seq
        try:
            arr = np.frombuffer(jpeg, dtype=np.uint8)
            frame = cv2.imdecode(arr, cv2.IMREAD_COLOR)
            if frame is None:
                continue
            h, w = frame.shape[:2]
            if w > 400:
                new_h = max(1, int(h * (400.0 / w)))
                frame = cv2.resize(frame, (400, new_h), interpolation=cv2.INTER_AREA)
            ok, encoded = cv2.imencode('.jpg', frame, [int(cv2.IMWRITE_JPEG_QUALITY), 55])
            if not ok:
                continue
            raw_bytes = encoded.tobytes()
            if len(raw_bytes) > 65000:
                ok, encoded = cv2.imencode('.jpg', frame, [int(cv2.IMWRITE_JPEG_QUALITY), 42])
                if not ok:
                    continue
                raw_bytes = encoded.tobytes()
                if len(raw_bytes) > 65000:
                    continue
            last_dispatch_at = time.monotonic()
            with relay_lock:
                relay_state['latest'] = raw_bytes
                if relay_state['inflight'] < 2:
                    relay_state['inflight'] += 1
                    uploader_pool.submit(upload_worker)
        except (cv2.error, ValueError, OSError):
            pass


def wifi_camera_worker():
    global wifi_frame
    force_usb = setting('IOT_CAMERA_FORCE_USB', 'false').lower() == 'true'
    while True:
        if force_usb:
            time.sleep(1)
            continue
        with lock:
            url = camera_stream_url
        camera = None
        try:
            camera = MjpegStream(url)
            while True:
                jpeg = camera.read_frame()
                hd_jpeg, lite_jpeg, hd_bgr = enhance_live_frame(jpeg)
                if hd_jpeg is None:
                    continue
                with lock:
                    if url != camera_stream_url:
                        break
                    wifi_frame = (time.monotonic(), jpeg)
                publish_preview_frame(hd_jpeg, source_kind='wifi', lite_jpeg=lite_jpeg, bgr=hd_bgr)
        except (requests.RequestException, ConnectionError, StopIteration, OSError, ValueError):
            pass
        finally:
            if camera:
                camera.close()
        time.sleep(0.8)


def run():
    global preview_frame, preview_sequence, preview_at, sync_message, measurement_step, measurement_diagnostics, outbox_instance
    bridge_mutex = None
    bridge_lock_fh = None
    if os.name == 'nt':
        import ctypes
        import msvcrt
        from ctypes import wintypes
        lock_path = ROOT / '.runtime' / 'iot-bridge.lock'
        lock_path.parent.mkdir(parents=True, exist_ok=True)
        try:
            bridge_lock_fh = lock_path.open('a+b')
            bridge_lock_fh.seek(0)
            msvcrt.locking(bridge_lock_fh.fileno(), msvcrt.LK_NBLCK, 1)
        except OSError:
            if bridge_lock_fh is not None:
                bridge_lock_fh.close()
            print('Another Clinic IoT bridge instance holds iot-bridge.lock. Exiting duplicate.', flush=True)
            return
        kernel = ctypes.WinDLL('kernel32', use_last_error=True)
        kernel.CreateMutexW.argtypes = [wintypes.LPVOID, wintypes.BOOL, wintypes.LPCWSTR]
        kernel.CreateMutexW.restype = wintypes.HANDLE
        kernel.CloseHandle.argtypes = [wintypes.HANDLE]
        bridge_mutex = kernel.CreateMutexW(None, False, 'Local\\BlossomClinicIoTBridgeProcess')
        if bridge_mutex and ctypes.get_last_error() == 183:  # ERROR_ALREADY_EXISTS
            kernel.CloseHandle(bridge_mutex)
            bridge_lock_fh.close()
            print('Another Clinic IoT bridge instance is already running. Exiting duplicate.', flush=True)
            return
    try:
        if hasattr(sys.stdout, 'reconfigure'):
            sys.stdout.reconfigure(encoding='utf-8', errors='replace')
    except (OSError, ValueError):
        pass
    try:
        preview_server = ReusableThreadingHTTPServer(('127.0.0.1', PREVIEW_PORT), PreviewHandler)
    except OSError as error:
        print(f'Local camera preview already occupied: {error}', flush=True)
        return
    threading.Thread(target=serial_worker, daemon=True).start()
    threading.Thread(target=preview_worker, args=(preview_server,), daemon=True).start()
    threading.Thread(target=smooth_motion_worker, daemon=True).start()
    threading.Thread(target=tunnel_worker, daemon=True).start()
    ensure_local_api()
    # The .local hostname can stall OpenCV on Windows. Prefer the camera IP
    # announced over USB before opening the first stream.
    camera_discovered.wait(timeout=8)
    cv2.setNumThreads(1)
    detector = cv2.QRCodeDetector()
    outbox = Outbox(ROOT / '.runtime' / 'clinic-station-outbox.sqlite3')
    outbox_instance = outbox
    threading.Thread(target=wifi_camera_worker, daemon=True).start()
    threading.Thread(target=cloud_preview_relay_worker, daemon=True).start()
    last_wifi_at = 0.0
    last_usb_request = 0.0
    last_serial_sequence = 0
    last_frame_at = 0
    started_at = time.monotonic()
    last_usb_reset = started_at
    first_preview_sent = False
    last_decode_at = 0
    decode_cycle = 0
    last_qr_seen_at = 0
    last_decoded_code = ''
    last_queued_offline_qr = None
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
        if last_frame_global_at > last_frame_at:
            last_frame_at = last_frame_global_at
        if source_jpeg:
            last_frame_at = max(time.monotonic(), last_frame_global_at)
            if not first_preview_sent:
                print('First live camera frame is available.', flush=True)
                first_preview_sent = True
            if (decode_future is None and station.get('status') in ('ready', 'paused', 'done')
                    and now - last_decode_at >= 0.20):
                decode_cycle += 1
                deep_scan = (decode_cycle % 3 == 0)
                decode_future = qr_workers.submit(decode_qr_from_jpeg, detector, source_jpeg, deep_scan)
                last_decode_at = now
        if decode_future is not None and decode_future.done():
            try:
                decoded, _, _ = decode_future.result()
                # Strictly accept ONLY genuine Blossom Clinic booking QRs (BC-...).
                # Unrelated objects & third-party QR codes are silently ignored.
                if is_blossom_clinic_qr(decoded):
                    last_decoded_code = decoded.strip().upper()
                    last_qr_seen_at = now
            except cv2.error as error:
                print(f'QR decoder unavailable: {type(error).__name__}', flush=True)
            decode_future = None
        if usb_port and now - max(last_frame_at, started_at) > 25 and now - last_usb_request > 30:
            usb_video_requested.set()
            last_usb_request = now
        if (now - max(last_frame_at, started_at) > 35
                and now - last_usb_reset > 45):
            last_usb_reset = now
            reset_camera_usb()
        blossom_qr_visible = bool(now - last_qr_seen_at < 1)
        if scan_future is not None and scan_future.done():
            try:
                result = scan_future.result()
                station_changed_at = now
                outbox.acknowledge(scan_request[0])
                queue_num = str(result.get('queue_number') or '').strip()
                patient_name = result.get('patient_name') or 'Patient'
                service_label = result.get('service_type_label') or 'Visit'
                slot_label = result.get('slot_label') or ''
                if result.get('already_checked_in'):
                    sync_message = f'Already checked in · Queue {queue_num} ({patient_name}).'
                else:
                    sync_message = f'Check-in saved · Queue {queue_num} ({patient_name} · {service_label}).'
                set_scan_event(
                    'accepted',
                    sync_message,
                    qr_code=scan_request[2]['qr_code'],
                    queue_number=queue_num or None,
                    patient_name=patient_name,
                    service_type_label=service_label,
                    slot_label=slot_label,
                )
                print('Checked in queue ' + queue_num, flush=True)
                if result.get('sensor_active'):
                    station.update(status='measuring', camera_active=False, sensor_active=True,
                                   appointment_id=result['appointment_id'], qr_code=scan_request[2]['qr_code'])
                else:
                    station.update(status='scanned', camera_active=False, sensor_active=False,
                                   appointment_id=result['appointment_id'], qr_code=scan_request[2]['qr_code'])
                if not result.get('already_checked_in'):
                    threading.Thread(target=play_tone_safe, args=('accepted',), daemon=True).start()
            except (requests.RequestException, RuntimeError, ValueError) as error:
                if isinstance(error, ApiError) and error.rejected:
                    reject_detail = str(error).strip() or 'Check-in declined. Please book a new available slot.'
                    sync_message = reject_detail
                    set_scan_event(
                        'rejected',
                        reject_detail,
                        qr_code=scan_request[2]['qr_code'],
                    )
                    outbox.reject_scan(scan_request[2]['qr_code'])
                    threading.Thread(target=play_tone_safe, args=('rejected',), daemon=True).start()
                    print(f'QR check-in rejected ({error.status}): {reject_detail}', flush=True)
                else:
                    sync_message = 'Offline · QR saved locally. Will auto-sync to Supabase when internet returns.'
                    print('QR check-in saved locally. Waiting to reconnect.', flush=True)
                    next_scan_attempt = now + 4
            scan_future = None
        if blossom_qr_visible and last_decoded_code not in last_scan and not outbox.has('scan', last_decoded_code.upper()) and not station.get('sensor_active'):
            qr_upper = last_decoded_code.upper()
            last_scan[last_decoded_code] = now
            last_queued_offline_qr = qr_upper
            outbox.put('scan', '/check-in', {
                'captured_at': datetime.now(timezone.utc).isoformat(), 'qr_code': qr_upper, 'station_id': 1, 'auto_measure': False,
            })
            sync_message = 'QR detected · confirming booking and queue. You may lower the phone.'
            set_scan_event('scanning', sync_message, qr_code=qr_upper)
            threading.Thread(target=play_tone_safe, args=('scanning',), daemon=True).start()
        last_scan = {code: seen for code, seen in last_scan.items() if now - seen < 4}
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
                saved_qr = str(vitals_request[2].get('qr_code') or '').upper()
                if saved_qr:
                    last_scan = {code: seen for code, seen in last_scan.items() if code.upper() != saved_qr}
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
                    sync_message = 'Offline · Height/weight saved locally. Will auto-sync to Supabase when internet returns.'
                    print('Measurement saved locally. Waiting to reconnect.', flush=True)
                    next_vitals_attempt = now + 4
            vitals_future = None
        capture_qr = station.get('qr_code') if station.get('sensor_active') else None
        if not capture_qr and pending_scan:
            capture_qr = pending_scan[2]['qr_code']
        if not capture_qr and last_queued_offline_qr and outbox.has('scan', last_queued_offline_qr):
            capture_qr = last_queued_offline_qr
        gate.select(capture_qr)
        prototype_gate.select(capture_qr)
        if capture_qr and sensor_recent and reading and sensor_time != last_processed_sensor_at:
            last_processed_sensor_at = sensor_time
            prototype = bool(reading.get('prototype_mode'))
            stable = prototype_gate.feed(reading) if prototype else gate.feed(reading)
            if stable:
                endpoint = '/prototype-height' if prototype else '/vitals'
                live_weight_val = (
                    prototype_gate.live_object_weight_kg
                    if (prototype and prototype_gate.live_object_weight_kg is not None)
                    else reading.get('weight_kg')
                )
                outbox.put('vitals', endpoint, {
                    **stable, 'qr_code': capture_qr, 'station_id': 1,
                    'sensor_state': {
                        'sensor': True,
                        'height_prototype_mode': prototype,
                        'height_calibrated': bool(reading.get('height_calibrated')),
                        'weight_connected': bool(reading.get('weight_connected')),
                        'weight_calibrated': bool(reading.get('weight_calibrated')),
                        'live_height_cm': (prototype_gate.live_object_height_cm
                                           if prototype else reading.get('height_cm')),
                        'live_weight_kg': live_weight_val,
                    },
                })
        if station.get('status') == 'done':
            measurement_step = 'saved'
        elif station.get('sensor_active'):
            if not sensor_recent:
                measurement_step = 'waiting_sensor'
            elif reading and reading.get('prototype_mode'):
                need_weight = bool(reading.get('weight_connected') and reading.get('weight_calibrated'))
                measurement_step = ('clear_surface' if prototype_gate.baseline_distance_cm is None
                                    else 'place_object' if (prototype_gate.live_object_height_cm is None or (need_weight and prototype_gate.live_object_weight_kg is None))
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
            'weight_connected': bool(reading.get('weight_connected')) if reading else False,
            'weight_calibrated': bool(reading.get('weight_calibrated')) if reading else False,
            'weight_kg': reading.get('weight_kg') if reading else None,
            'weight_raw': reading.get('weight_raw') if reading else None,
            'baseline_weight_kg': prototype_gate.baseline_weight_kg,
            'object_weight_kg': prototype_gate.live_object_weight_kg,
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
        heartbeat_interval = 3 if (sensor_recent or station.get('sensor_active')) else 8
        force_tunnel_sync = tunnel_changed.is_set()
        if heartbeat_future is None and (force_tunnel_sync or now - last_heartbeat > heartbeat_interval):
            tunnel_changed.clear()
            with lock:
                active_tunnel = tunnel_public_base
            live_stream_url = f'{active_tunnel}/preview?key={CAMERA_KEY}' if (active_tunnel and CAMERA_KEY) else None
            heartbeat = {
                'camera': now - last_frame_at < 10,
                'sensor': sensor_recent,
                'qr_visible': blossom_qr_visible,
                'live_stream_url': live_stream_url,
            }
            if sensor_recent and reading:
                live_hb_weight = (
                    prototype_gate.live_object_weight_kg
                    if (reading.get('prototype_mode') and prototype_gate.live_object_weight_kg is not None)
                    else reading.get('weight_kg')
                )
                heartbeat.update({
                    'height_calibrated': bool(reading.get('height_calibrated')),
                    'height_prototype_mode': bool(reading.get('prototype_mode')),
                    'weight_connected': bool(reading.get('weight_connected')),
                    'weight_calibrated': bool(reading.get('weight_calibrated')),
                    'live_height_cm': (prototype_gate.live_object_height_cm
                                       if reading.get('prototype_mode') else reading.get('height_cm')),
                    'live_weight_kg': live_hb_weight,
                })
            heartbeat_future = api_workers.submit(api, 'POST', '/station/heartbeat', json=heartbeat)
            last_heartbeat = now
        if source_jpeg is None:
            time.sleep(0.02)


if __name__ == '__main__':
    try:
        run()
    except KeyboardInterrupt:
        print('Clinic IoT bridge stopped.', flush=True)
