# ESP32-CAM

- Firmware and camera pin map: `../platformio/esp32-cam/src/main.cpp`.
- Private Wi-Fi and stream key: `../platformio/esp32-cam/include/secrets.h` (ignored by Git).
- Video, USB fallback, and QR processing on the reception computer: `../clinic-session/bridge.py`, `mjpeg.py`, `serial_camera.py`, and `camera_discovery.py`.
- Start automatically at Windows login: `../clinic-session/enable-autostart.ps1`.
- Check connection: run `../clinic-session/.venv/Scripts/python.exe ../clinic-session/diagnose.py` from this folder.

The staff preview is local to the reception computer. On a public HTTPS site, staff must click **Show live camera** on that computer and allow local device access if the browser asks. Set `IOT_PREVIEW_ALLOWED_ORIGIN` on that computer to the exact public site origin. A clinic booking QR is validated by Laravel before a queue number is issued. The camera only observes; it never writes directly to Supabase.
