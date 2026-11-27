import unittest

from mjpeg import MjpegStream


class MjpegStreamTest(unittest.TestCase):
    def test_frames_split_across_chunks(self):
        stream = MjpegStream.__new__(MjpegStream)
        stream.buffer = bytearray()
        stream.chunks = iter((b'--frame\r\n\xff\xd8a', b'bc\xff\xd9\r\n--frame\xff', b'\xd8xyz\xff\xd9'))
        self.assertEqual(stream.read_frame(), b'\xff\xd8abc\xff\xd9')
        self.assertEqual(stream.read_frame(), b'\xff\xd8xyz\xff\xd9')


if __name__ == '__main__':
    unittest.main()
