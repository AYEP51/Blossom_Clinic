"""Extract the clinic camera LAN address without exposing its stream key."""
import ipaddress
from urllib.parse import urlparse


def camera_ip_from_serial(line):
    prefix = 'ESP32-CAM IP:'
    if not line.startswith(prefix):
        return None
    try:
        address = ipaddress.ip_address(line[len(prefix):].strip())
    except ValueError:
        return None
    return str(address) if address.version == 4 and address.is_private and not address.is_unspecified and not address.is_loopback else None


def stream_url_with_ip(configured_url, ip):
    parsed = urlparse(configured_url)
    return parsed._replace(netloc=f'{ip}:{parsed.port or 81}').geturl()