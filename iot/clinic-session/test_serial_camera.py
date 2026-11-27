import io
import unittest

from serial_camera import read_jpeg_frame


class SerialCameraTest(unittest.TestCase):
    def test_reads_bounded_jpeg_frame_from_usb(self):
        jpeg = b'\xff\xd8test\xff\xd9'
        self.assertEqual(read_jpeg_frame(io.BytesIO(jpeg), f'BC-CAM-JPEG:{len(jpeg)}'), jpeg)

    def test_rejects_unbounded_and_invalid_frames(self):
        self.assertIsNone(read_jpeg_frame(io.BytesIO(b''), 'BC-CAM-JPEG:100001'))
        self.assertIsNone(read_jpeg_frame(io.BytesIO(b'bad!'), 'BC-CAM-JPEG:4'))
        self.assertIsNone(read_jpeg_frame(io.BytesIO(b''), 'BC-CAM-JPEG:broken'))


if __name__ == '__main__':
    unittest.main()
