"""Read intact JPEG frames from the ESP32-CAM multipart HTTP stream."""

import re
import requests


MAX_FRAME_BYTES = 350_000
CONTENT_LENGTH_RE = re.compile(rb'Content-Length:\s*(\d+)', re.IGNORECASE)


class MjpegStream:
    def __init__(self, url):
        self.session = requests.Session()
        # The camera is on the clinic LAN; a system HTTP proxy must not
        # intercept its private IP stream.
        self.session.trust_env = False
        self.response = self.session.get(url, stream=True, timeout=(4, 6))
        self.response.raise_for_status()
        self.chunks = self.response.iter_content(chunk_size=16384)
        self.buffer = bytearray()

    def _try_extract_frame(self):
        # Prefer exact Content-Length framing so embedded 0xFF 0xD9 bytes inside
        # entropy data never slice a live frame in half ("pecah / corrupt JPEG").
        header_end = self.buffer.find(b'\r\n\r\n')
        if header_end >= 0:
            header_block = bytes(self.buffer[:header_end])
            match = CONTENT_LENGTH_RE.search(header_block)
            if match:
                expected_len = int(match.group(1))
                payload_start = header_end + 4
                if not 4 <= expected_len <= MAX_FRAME_BYTES:
                    del self.buffer[:payload_start]
                    return False, None
                payload_end = payload_start + expected_len
                if len(self.buffer) < payload_end:
                    return False, b''  # Need more bytes for this exact frame.
                frame = bytes(self.buffer[payload_start:payload_end])
                del self.buffer[:payload_end]
                if frame[:2] == b'\xff\xd8' and frame[-2:] == b'\xff\xd9':
                    return True, frame
                return False, None

        # Fallback scanner for streams without Content-Length headers.
        start = self.buffer.find(b'\xff\xd8')
        if start > 0:
            # Keep any pending Content-Length header intact if one is still arriving.
            cl_pos = self.buffer.find(b'Content-Length:')
            if cl_pos == -1 or cl_pos > start:
                del self.buffer[:start]
                start = 0
        if start >= 0 and (header_end == -1 or start < header_end):
            end = self.buffer.find(b'\xff\xd9', start + 2)
            if end >= 0:
                frame = bytes(self.buffer[start:end + 2])
                del self.buffer[:end + 2]
                if len(frame) <= MAX_FRAME_BYTES:
                    return True, frame
            if len(self.buffer) > MAX_FRAME_BYTES:
                self.buffer.clear()
        elif len(self.buffer) > MAX_FRAME_BYTES:
            del self.buffer[:-4096]
        return False, None

    def read_frame(self):
        while True:
            found, result = self._try_extract_frame()
            if found:
                return result
            if result == b'' or len(self.buffer) == 0 or self.buffer.find(b'\r\n\r\n') == -1:
                chunk = next(self.chunks)
                if not chunk:
                    raise ConnectionError('Camera stream ended')
                self.buffer.extend(chunk)
            else:
                # Try one more scan if we discarded a bad segment; read if still incomplete.
                found2, result2 = self._try_extract_frame()
                if found2:
                    return result2
                chunk = next(self.chunks)
                if not chunk:
                    raise ConnectionError('Camera stream ended')
                self.buffer.extend(chunk)

    def close(self):
        self.response.close()
        self.session.close()
