"""Read bounded JPEG frames from the ESP32-CAM multipart HTTP stream."""

import requests


MAX_FRAME_BYTES = 350_000


class MjpegStream:
    def __init__(self, url):
        self.session = requests.Session()
        # The camera is on the clinic LAN; a system HTTP proxy must not
        # intercept its private IP stream.
        self.session.trust_env = False
        self.response = self.session.get(url, stream=True, timeout=(3, 5))
        self.response.raise_for_status()
        self.chunks = self.response.iter_content(chunk_size=2048)
        self.buffer = bytearray()

    def read_frame(self):
        while True:
            start = self.buffer.find(b'\xff\xd8')
            if start > 0:
                del self.buffer[:start]
            if start >= 0:
                end = self.buffer.find(b'\xff\xd9', 2)
                if end >= 0:
                    frame = bytes(self.buffer[:end + 2])
                    del self.buffer[:end + 2]
                    if len(frame) <= MAX_FRAME_BYTES:
                        return frame
                if len(self.buffer) > MAX_FRAME_BYTES:
                    self.buffer.clear()
            elif len(self.buffer) > 4096:
                del self.buffer[:-2]
            chunk = next(self.chunks)
            if not chunk:
                raise ConnectionError('Camera stream ended')
            self.buffer.extend(chunk)

    def close(self):
        self.response.close()
        self.session.close()
