import unittest
from urllib.parse import parse_qs, urlparse

from camera_discovery import camera_ip_from_serial, stream_url_with_ip


class CameraDiscoveryTest(unittest.TestCase):
    def test_accepts_only_private_camera_ip_announcements(self):
        self.assertEqual(camera_ip_from_serial('ESP32-CAM IP: 192.168.1.23'), '192.168.1.23')
        self.assertIsNone(camera_ip_from_serial('BC-IOT-READY'))
        self.assertIsNone(camera_ip_from_serial('ESP32-CAM IP: 8.8.8.8'))
        self.assertIsNone(camera_ip_from_serial('ESP32-CAM IP: 0.0.0.0'))
        self.assertIsNone(camera_ip_from_serial('ESP32-CAM IP: invalid'))

    def test_ip_fallback_preserves_stream_key(self):
        url = stream_url_with_ip('http://blossom-cam.local:81/stream?key=sample-secret', '192.168.1.23')
        parsed = urlparse(url)
        self.assertEqual(parsed.hostname, '192.168.1.23')
        self.assertEqual(parsed.port, 81)
        self.assertEqual(parsed.path, '/stream')
        self.assertEqual(parse_qs(parsed.query)['key'], ['sample-secret'])