import unittest

from mjpeg import MjpegStream


class MjpegStreamTest(unittest.TestCase):
    def test_frames_split_across_chunks(self):
        stream = MjpegStream.__new__(MjpegStream)
        stream.buffer = bytearray()
        stream.chunks = iter((b'--frame\r\n\xff\xd8a', b'bc\xff\xd9\r\n--frame\xff', b'\xd8xyz\xff\xd9'))
        self.assertEqual(stream.read_frame(), b'\xff\xd8abc\xff\xd9')
        self.assertEqual(stream.read_frame(), b'\xff\xd8xyz\xff\xd9')

    def test_content_length_preserves_embedded_eoi_bytes(self):
        payload = b'\xff\xd8head\xff\xd9tail\xff\xd9'
        raw = (
            b'--frame\r\nContent-Type: image/jpeg\r\nContent-Length: '
            + str(len(payload)).encode('ascii')
            + b'\r\n\r\n'
            + payload
            + b'\r\n'
        )
        stream = MjpegStream.__new__(MjpegStream)
        stream.buffer = bytearray()
        stream.chunks = iter((raw[:25], raw[25:]))
        self.assertEqual(stream.read_frame(), payload)


if __name__ == '__main__':
    unittest.main()
