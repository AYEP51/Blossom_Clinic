"""Safe local IoT status check: prints no passwords, tokens, or camera URLs."""

from pathlib import Path
from urllib.parse import urlparse
import socket
import time
import hashlib

import requests
from serial.tools import list_ports


ROOT = Path(__file__).resolve().parents[2]


def setting(name):
    for line in (ROOT / '.env').read_text(encoding='utf-8').splitlines():
        if line.startswith(name + '='):
            return line.split('=', 1)[1].strip().strip('"')
    return ''


def main():
    print('USB ports:', ', '.join(port.device for port in list_ports.comports() if port.vid) or 'none')
    for label, port in [('website', 8000), ('preview bridge', int(setting('IOT_PREVIEW_PORT') or 8765))]:
        with socket.socket() as connection:
            connection.settimeout(2)
            reachable = connection.connect_ex(('127.0.0.1', port)) == 0
        print(label + ':', 'reachable' if reachable else 'offline')
    api_base = setting('CLINIC_API_BASE')
    scanner_token = setting('CLINIC_SCANNER_TOKEN')
    if api_base and scanner_token and urlparse(api_base).hostname in ('127.0.0.1', 'localhost'):
        started = time.monotonic()
        try:
            status = requests.get(api_base.rstrip('/') + '/station/status',
                                  headers={'X-Clinic-Scanner-Key': scanner_token}, timeout=8).status_code
            print('clinic IoT API: HTTP', status, 'in', round(time.monotonic() - started, 1), 'seconds')
        except requests.RequestException:
            print('clinic IoT API: timeout or unavailable')
    preview = setting('IOT_CAMERA_PREVIEW_URL')
    if not preview:
        print('preview video: not configured')
        return
    try:
        with requests.get(preview, stream=True, timeout=(3, 12),
                          headers={'Origin': setting('APP_URL')}) as response:
            if response.status_code != 200:
                print('preview video: unavailable, HTTP', response.status_code)
                return
            print('preview pixel check:', 'allowed' if response.headers.get('Access-Control-Allow-Origin') == setting('APP_URL') else 'blocked')
            started = time.monotonic()
            data = b''
            frames = []
            for chunk in response.iter_content(4096):
                data += chunk
                while True:
                    start = data.find(b'\xff\xd8')
                    if start < 0:
                        break
                    end_marker = data.find(b'\xff\xd9', start + 2)
                    if end_marker < 0:
                        break
                    end = end_marker + 2
                    frames.append(hashlib.sha256(data[start:end]).digest())
                    data = data[end:]
                    if len(frames) >= 3:
                        print('preview video: 3 JPEG frames received in', round(time.monotonic() - started, 1), 'seconds;', len(set(frames)), 'different frames')
                        return
                if len(data) > 250000:
                    data = data[-250000:]
                if time.monotonic() - started > 12:
                    break
            print('preview video: connected,', len(frames), 'complete JPEG frames in 12 seconds')
    except requests.RequestException:
        print('preview video: connection failed')


if __name__ == '__main__':
    main()
