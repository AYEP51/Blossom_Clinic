# ESP32-CAM stream

This PlatformIO project uses the AI Thinker ESP32-CAM pin map. The RHYX M21-45 label does not identify the sensor chip with certainty. Firmware first tries native JPEG and falls back to RGB565 with software JPEG encoding when supported by the installed camera driver.

Copy `include/secrets.h.example` to `include/secrets.h` if a private file was not already prepared. Set Wi-Fi credentials and a stream key of at least 16 characters. Set `IOT_CAMERA_STREAM_URL` in Laravel `.env` to `http://blossom-cam.local:81/stream?key=YOUR_KEY` (or use the IP printed on Serial Monitor). Both devices must be on the same clinic network. Keep this stream on a private network because HTTP does not encrypt video.

Flash once using PlatformIO Upload. After that, USB supplies power and the camera reconnects to Wi-Fi; the reception bridge reconnects to its stream. If the module is not an AI Thinker pin-compatible board, adjust the pins in `src/main.cpp` to its actual schematic.
