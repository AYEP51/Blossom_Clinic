import io
import unittest

from serial_camera import SerialCameraBuffer, read_jpeg_frame


class SerialCameraTest(unittest.TestCase):
    def test_reads_bounded_jpeg_frame_from_usb(self):
        jpeg = b'\xff\xd8test\xff\xd9'
        self.assertEqual(read_jpeg_frame(io.BytesIO(jpeg), f'BC-CAM-JPEG:{len(jpeg)}'), jpeg)

    def test_rejects_unbounded_and_invalid_frames(self):
        self.assertIsNone(read_jpeg_frame(io.BytesIO(b''), 'BC-CAM-JPEG:100001'))
        self.assertIsNone(read_jpeg_frame(io.BytesIO(b'bad!'), 'BC-CAM-JPEG:4'))
        self.assertIsNone(read_jpeg_frame(io.BytesIO(b''), 'BC-CAM-JPEG:broken'))

    def test_rolling_buffer_resyncs_immediately_after_dropped_byte(self):
        buf = SerialCameraBuffer()
        good_jpeg = b'\xff\xd8goodframe\xff\xd9'
        # Simulated truncated frame (claims 50 bytes, drops mid-stream), immediately followed by a valid header + frame + text line.
        stream = (
            b'ESP32-CAM IP: 172.20.10.3\n'
            b'BC-CAM-JPEG:50\n\xff\xd8partial'
            + f'BC-CAM-JPEG:{len(good_jpeg)}\n'.encode('ascii')
            + good_jpeg
            + b'\nBC-CAM-USB-ACTIVE\n'
        )
        events = []
        for i in range(0, len(stream), 7):
            events.extend(buf.feed(stream[i:i + 7]))
        self.assertIn(('line', 'ESP32-CAM IP: 172.20.10.3'), events)
        self.assertIn(('frame', good_jpeg), events)
        self.assertIn(('line', 'BC-CAM-USB-ACTIVE'), events)


if __name__ == '__main__':
    unittest.main()
