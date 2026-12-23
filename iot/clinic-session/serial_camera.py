"""Read bounded JPEG frames and text lines from the camera's USB serial fallback."""
import time

FRAME_PREFIX = 'BC-CAM-JPEG:'
MAX_FRAME_BYTES = 100_000
MAX_BUFFER_BYTES = 262_144


def read_jpeg_frame(device, header):
    if not header.startswith(FRAME_PREFIX):
        return None
    try:
        length = int(header[len(FRAME_PREFIX):])
    except ValueError:
        return None
    if not 4 <= length <= MAX_FRAME_BYTES:
        return None
    frame = bytearray()
    deadline = time.monotonic() + 1.2
    while len(frame) < length and time.monotonic() < deadline:
        chunk = device.read(length - len(frame))
        if chunk:
            frame.extend(chunk)
    return bytes(frame) if len(frame) == length and frame[:2] == b'\xff\xd8' and frame[-2:] == b'\xff\xd9' else None


class SerialCameraBuffer:
    """Non-stalling rolling byte buffer for ESP32-CAM USB serial streams.

    Recovers immediately after dropped serial bytes without blocking for seconds
    or swallowing the next frame's header.
    """

    def __init__(self, max_bytes=MAX_BUFFER_BYTES):
        self.buf = bytearray()
        self.max_bytes = max_bytes

    def feed(self, chunk):
        if not chunk:
            return []
        self.buf.extend(chunk)
        if len(self.buf) > self.max_bytes:
            del self.buf[:-self.max_bytes]
        return self._drain()

    def _drain(self):
        events = []
        prefix_bytes = FRAME_PREFIX.encode('ascii')
        while self.buf:
            header_idx = self.buf.find(prefix_bytes)
            nl_idx = self.buf.find(b'\n')

            # Emit plain text lines that appear before any JPEG frame header.
            if nl_idx != -1 and (header_idx == -1 or nl_idx < header_idx):
                raw_line = bytes(self.buf[:nl_idx])
                del self.buf[:nl_idx + 1]
                text = raw_line.decode('utf-8', errors='replace').strip()
                if text:
                    events.append(('line', text))
                continue

            if header_idx == -1:
                # Discard noisy binary bytes outside lines/frames to keep memory bounded.
                if len(self.buf) > 4096:
                    del self.buf[:-64]
                break

            # Discard stray bytes before the next frame header.
            if header_idx > 0:
                del self.buf[:header_idx]

            # Wait until the header line finishes.
            header_end = self.buf.find(b'\n')
            if header_end == -1:
                if len(self.buf) > 64:
                    del self.buf[:len(prefix_bytes)]
                    continue
                break

            header_text = bytes(self.buf[:header_end]).decode('ascii', errors='ignore').strip()
            try:
                expected_len = int(header_text[len(FRAME_PREFIX):])
            except ValueError:
                del self.buf[:header_end + 1]
                continue

            if not 4 <= expected_len <= MAX_FRAME_BYTES:
                del self.buf[:header_end + 1]
                continue

            payload_start = header_end + 1
            payload_end = payload_start + expected_len

            # Resync immediately if a new frame header starts before expected_len bytes arrived
            # (happens when a serial byte drops mid-frame).
            next_hdr = self.buf.find(prefix_bytes, payload_start)
            if next_hdr != -1 and next_hdr < payload_end:
                del self.buf[:next_hdr]
                continue

            if len(self.buf) < payload_end:
                break

            candidate = bytes(self.buf[payload_start:payload_end])
            if candidate[:2] == b'\xff\xd8' and candidate[-2:] == b'\xff\xd9':
                del self.buf[:payload_end]
                events.append(('frame', candidate))
            else:
                # Corrupted frame (dropped byte) — search forward for the next valid SOI/EOI or header.
                resync = self.buf.find(prefix_bytes, payload_start)
                if resync != -1:
                    del self.buf[:resync]
                else:
                    del self.buf[:payload_start]
        return events
