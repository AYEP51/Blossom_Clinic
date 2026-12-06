"""Reception-only settings; do not distribute Laravel database credentials."""
import os
from pathlib import Path
from urllib.parse import urlparse

ROOT = Path(__file__).resolve().parents[2]

def setting(name, default='', root=ROOT):
    if os.environ.get(name):
        return os.environ[name]
    for path in (root / '.env.iot', root / '.env'):
        if not path.is_file():
            continue
        for line in path.read_text(encoding='utf-8-sig').splitlines():
            if line.startswith(name + '='):
                return line.split('=', 1)[1].strip().strip('"').strip("'")
    return default

def validate_api_url(url):
    parsed = urlparse(url)
    if parsed.username or parsed.password or parsed.query or parsed.fragment:
        raise ValueError('Clinic API URL must not contain credentials, a query or a fragment.')
    if parsed.scheme == 'https' and parsed.hostname:
        return url.rstrip('/')
    if parsed.scheme == 'http' and parsed.hostname in ('127.0.0.1', 'localhost', '::1'):
        return url.rstrip('/')
    raise ValueError('The deployed clinic API requires HTTPS; HTTP is allowed only on this computer.')
