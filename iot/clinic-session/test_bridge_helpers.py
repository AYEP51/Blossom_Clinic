import os
import unittest
from unittest.mock import patch

import numpy as np

os.environ.setdefault('CLINIC_SCANNER_TOKEN', 'unit-test-token')

import bridge


class BridgeHelpersTest(unittest.TestCase):
    def test_expand_preview_origins_adds_localhost_and_loopback_pairs(self):
        origins = bridge.expand_preview_origins('http://127.0.0.1:8000/', 'https://blossom.example/')
        self.assertIn('http://127.0.0.1:8000', origins)
        self.assertIn('http://localhost:8000', origins)
        self.assertIn('https://blossom.example', origins)

        reverse = bridge.expand_preview_origins('http://localhost:8001')
        self.assertIn('http://localhost:8001', reverse)
        self.assertIn('http://127.0.0.1:8001', reverse)
        self.assertEqual(bridge.expand_preview_origins('https://blossom.laravel.cloud/'), {'https://blossom.laravel.cloud'})

    def test_preview_handler_allows_private_network_access_for_https_origin(self):
        headers_sent = []
        handler = object.__new__(bridge.PreviewHandler)
        handler.headers = {'Origin': 'https://blossom.laravel.cloud'}
        handler.send_header = lambda k, v: headers_sent.append((k, v))
        with patch.object(bridge, 'PREVIEW_ORIGINS', {'https://blossom.laravel.cloud'}):
            handler.allow_origin()
        self.assertIn(('Access-Control-Allow-Origin', 'https://blossom.laravel.cloud'), headers_sent)
        self.assertIn(('Access-Control-Allow-Private-Network', 'true'), headers_sent)

    def test_set_scan_event_increments_id_and_preserves_queue_metadata(self):
        first = bridge.set_scan_event('scanning', 'QR detected', qr_code='BC-101')
        second = bridge.set_scan_event(
            'accepted',
            'Check-in saved',
            qr_code='BC-101',
            queue_number='A001',
            patient_name='Aisyah',
            service_type_label='Outpatient',
            slot_label='10:00 AM - 12:00 PM',
        )
        self.assertGreater(second['id'], first['id'])
        self.assertEqual(second['queue_number'], 'A001')
        self.assertEqual(second['patient_name'], 'Aisyah')
        self.assertEqual(second['service_type_label'], 'Outpatient')

    def test_decode_qr_fast_falls_back_to_contrast_enhanced_pass(self):
        frame = np.full((240, 240, 3), 128, dtype=np.uint8)

        class FakeDetector:
            def __init__(self):
                self.calls = 0

            def detectAndDecode(self, img):
                self.calls += 1
                if self.calls == 2:
                    return 'BC-FAST-01', None, None
                return '', None, None

        detector = FakeDetector()
        decoded, _, _ = bridge.decode_qr_fast(detector, frame)
        self.assertEqual(decoded, 'BC-FAST-01')
        self.assertEqual(detector.calls, 2)

    def test_decode_qr_fast_handles_empty_frame(self):
        class FakeDetector:
            def detectAndDecode(self, img):
                raise AssertionError('Should not call detector on empty frame')

        decoded, _, _ = bridge.decode_qr_fast(FakeDetector(), np.array([]))
        self.assertEqual(decoded, '')

    def test_publish_preview_frame_updates_sequence_and_source(self):
        before = bridge.preview_sequence
        bridge.publish_preview_frame(b'\xff\xd8fakejpeg\xff\xd9', source_kind='usb')
        self.assertGreater(bridge.preview_sequence, before)
        self.assertEqual(bridge.preview_source_kind, 'usb')
        self.assertEqual(bridge.preview_frame, b'\xff\xd8fakejpeg\xff\xd9')

    def test_decode_qr_from_jpeg_handles_invalid_bytes_safely(self):
        class FakeDetector:
            def detectAndDecode(self, img):
                return '', None, None

        decoded, _, _ = bridge.decode_qr_from_jpeg(FakeDetector(), b'not-a-jpeg')
        self.assertEqual(decoded, '')

    def test_is_blossom_clinic_qr_accepts_only_blossom_codes(self):
        self.assertTrue(bridge.is_blossom_clinic_qr('BC-8F2K9A1P2B3C4D5E6F7G8H9J'))
        self.assertTrue(bridge.is_blossom_clinic_qr('BC-101'))
        self.assertTrue(bridge.is_blossom_clinic_qr('  bc-fast-01  '))
        self.assertFalse(bridge.is_blossom_clinic_qr('https://example.com/qr?id=BC-123'))
        self.assertFalse(bridge.is_blossom_clinic_qr('00020101021126580014A000000677010111'))
        self.assertFalse(bridge.is_blossom_clinic_qr('WIFI:T:WPA;S:Clinic;;'))
        self.assertFalse(bridge.is_blossom_clinic_qr('HELLO WORLD'))
        self.assertFalse(bridge.is_blossom_clinic_qr('BC-BAD URL'))
        self.assertFalse(bridge.is_blossom_clinic_qr(''))
        self.assertFalse(bridge.is_blossom_clinic_qr(None))

    def test_decode_qr_fast_skips_heavy_passes_when_no_qr_present(self):
        frame = np.full((240, 240, 3), 128, dtype=np.uint8)

        class FastSkipDetector:
            def __init__(self):
                self.decode_calls = 0
                self.detect_calls = 0

            def detectAndDecode(self, img):
                self.decode_calls += 1
                return '', None, None

            def detect(self, gray):
                self.detect_calls += 1
                return False, None

        detector = FastSkipDetector()
        decoded, _, _ = bridge.decode_qr_fast(detector, frame, deep_scan=False)
        self.assertEqual(decoded, '')
        self.assertEqual(detector.decode_calls, 1)
        self.assertEqual(detector.detect_calls, 1)

    def test_is_clean_jpeg_rejects_corrupt_or_truncated_bytes(self):
        import cv2
        self.assertFalse(bridge.is_clean_jpeg(b''))
        self.assertFalse(bridge.is_clean_jpeg(b'\xff\xd8short\xff\xd9'))
        # Valid non-flat JPEG should pass cleanly.
        img = np.zeros((120, 160, 3), dtype=np.uint8)
        rng = np.random.default_rng(7)
        img[:] = rng.integers(0, 255, size=img.shape, dtype=np.uint8)
        ok, encoded = cv2.imencode('.jpg', img, [cv2.IMWRITE_JPEG_QUALITY, 75])
        self.assertTrue(ok)
        self.assertTrue(bridge.is_clean_jpeg(encoded.tobytes()))
        # Uniform scene JPEG (e.g. blank wall/desk) must still be accepted so video never freezes.
        uniform = np.full((120, 160, 3), 128, dtype=np.uint8)
        ok2, enc_uniform = cv2.imencode('.jpg', uniform, [cv2.IMWRITE_JPEG_QUALITY, 75])
        self.assertTrue(ok2)
        self.assertTrue(bridge.is_clean_jpeg(enc_uniform.tobytes()))
        # Missing EOI marker must be rejected.
        self.assertFalse(bridge.is_clean_jpeg(encoded.tobytes()[:-2]))

    def test_enhance_live_frame_upscales_qvga_to_crisp_hd_and_rejects_corrupt(self):
        import cv2
        img = np.zeros((240, 320, 3), dtype=np.uint8)
        cv2.rectangle(img, (40, 40), (200, 180), (220, 220, 220), -1)
        ok, enc = cv2.imencode('.jpg', img, [cv2.IMWRITE_JPEG_QUALITY, 42])
        self.assertTrue(ok)
        hd_jpeg, lite_jpeg, hd_bgr = bridge.enhance_live_frame(enc.tobytes())
        self.assertIsNotNone(hd_jpeg)
        self.assertIsNotNone(lite_jpeg)
        self.assertEqual(hd_bgr.shape[:2], (480, 640))
        decoded = cv2.imdecode(np.frombuffer(hd_jpeg, dtype=np.uint8), cv2.IMREAD_COLOR)
        self.assertEqual(decoded.shape[:2], (480, 640))
        # Corrupted / truncated bytes must be dropped cleanly.
        self.assertEqual(bridge.enhance_live_frame(b'\xff\xd8bad'), (None, None, None))

    def test_encode_ws_binary_frame_supports_all_rfc6455_lengths(self):
        import struct
        small = b'A' * 10
        f_small = bridge.encode_ws_binary_frame(small)
        self.assertEqual(f_small[0], 0x82)
        self.assertEqual(f_small[1], 10)
        self.assertEqual(f_small[2:], small)

        medium = b'B' * 300
        f_med = bridge.encode_ws_binary_frame(medium)
        self.assertEqual(f_med[0:2], b'\x82\x7e')
        self.assertEqual(struct.unpack('!H', f_med[2:4])[0], 300)
        self.assertEqual(f_med[4:], medium)

        large = b'C' * 70000
        f_large = bridge.encode_ws_binary_frame(large)
        self.assertEqual(f_large[0:2], b'\x82\x7f')
        self.assertEqual(struct.unpack('!Q', f_large[2:10])[0], 70000)
        self.assertEqual(f_large[10:], large)


if __name__ == '__main__':
    unittest.main()
