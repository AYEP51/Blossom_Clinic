"""Read bounded JPEG frames from the camera's USB serial fallback."""
import time

FRAME_PREFIX = 'BC-CAM-JPEG:'
MAX_FRAME_BYTES = 100_000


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
    deadline = time.monotonic() + 3
    while len(frame) < length and time.monotonic() < deadline:
        chunk = device.read(length - len(frame))
        if chunk:
            frame.extend(chunk)
    return bytes(frame) if len(frame) == length and frame[:2] == b'\xff\xd8' and frame[-2:] == b'\xff\xd9' else None
