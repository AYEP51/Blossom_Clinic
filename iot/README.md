# Blossom Clinic · dedicated IoT session

All device code is here:

| Area | Purpose |
| --- | --- |
| `platformio/esp32-cam` | RHYX M21-45 / AI Thinker style camera firmware and Wi-Fi MJPEG stream |
| `platformio/clinic-station` | ESP32 DevKit HC-SR04 and future HX711/load cell firmware, USB serial |
| `clinic-session` | Reception PC bridge: reconnects devices, scans QR, waits for stable readings, sends them to Laravel |

## Clinic flow

1. Admin creates, edits or deletes staff logins at **Admin → Staff & IoT**. Staff can choose a cartoon avatar or upload a photo from their profile.
2. Patient books and receives a unique QR. The bridge finds the ESP32-CAM Wi-Fi stream and arms scanning automatically when the station is ready. Staff can also start or pause it from **Staff IoT Station**.
3. The dashboard dims its preview while there is no Blossom Clinic QR in view. The camera sensor must keep reading frames to detect a QR. The bridge accepts a `BC-...` code only after Laravel finds its exact active token in `patient_qr_codes` and checks the booking date and patient. Unrelated payment QR codes do not check anyone in. Laravel assigns the next FCFS queue number and displays it in the patient, doctor, admin and staff interfaces.
4. Staff checks the patient name and selects **Activate sensors**. The patient steps away, then stands still under HC-SR04. After height calibration, stable height is saved. When HX711 is installed and calibrated, stable weight and BMI are saved too.
5. In real-patient mode, doctor, admin and patient see saved values. In object prototype mode, only the staff station displays live height; it is not stored as a patient's clinical height or BMI. Staff resets the station for the next patient; the bridge arms scanning again.

## One-time setup

1. Flash both PlatformIO projects. See each project's README. Use two USB connections: one powers/programs the ESP32-CAM, one powers and carries serial readings from the sensor ESP32. The camera video travels over clinic Wi-Fi, not the USB cable.
2. In `platformio/esp32-cam/include/secrets.h`, set clinic Wi-Fi SSID/password. The private stream key was generated locally and matches `IOT_CAMERA_STREAM_URL` in the ignored project `.env` file. Do not commit either secret file.
3. After uploading the ESP32-CAM firmware, close PlatformIO Serial Monitor before starting the bridge; only one program can use its COM port. The firmware prints `ESP32-CAM IP: ...` every five seconds. The bridge reads that USB message and uses the camera IP automatically when `blossom-cam.local` cannot resolve. If the USB programmer is unavailable, read the IP in Serial Monitor, close Monitor, replace only the hostname in `IOT_CAMERA_STREAM_URL`, keep its `?key=...` value, and restart the bridge. The bridge serves the staff preview locally at `IOT_CAMERA_PREVIEW_URL` on the same reception PC.
4. Install PC bridge packages: `python -m pip install -r iot/clinic-session/requirements.txt`.
5. Press **Ctrl+Shift+B** in the main Blossom Clinic VS Code workspace. The default task starts the local camera bridge automatically, then starts the Laravel website with PHP 8.3. The bridge reconnects when USB or the camera stream returns. For a manual launch, choose Terminal → Run Task → **Start Clinic Camera Bridge**. If Windows has several serial devices, set `IOT_SENSOR_PORT=COMx` in `.env`.
   After a successful supervised test, run `iot/clinic-session/enable-autostart.ps1` once to start the bridge at Windows login. `disable-autostart.ps1` reverses it. Background logs go to `iot/clinic-session/logs/bridge.log`.
6. If Laravel runs on another computer, set `CLINIC_API_BASE` to its reachable `/api/clinic` URL. The bridge uses `CLINIC_SCANNER_TOKEN` from the private `.env`.

The bridge must be running for automatic check-in and measurement. Staff should open the dashboard on the reception PC because its live MJPEG preview server listens on 127.0.0.1 only. The USB cable supplies power and announces the camera IP; moving video travels over the shared 2.4 GHz Wi-Fi hotspot. A USB cable alone cannot provide the camera video feed. Do a supervised test with a booking QR and a ruler before using the station with patients. Do not use an uncalibrated sensor for clinical decisions.

## Current equipment

For the low-mounted prototype, copy `platformio/clinic-station/include/secrets.h.example` to `secrets.h`, mount HC-SR04 about 40 cm above a flat surface, and measure small objects. Confirm the actual mount height with a ruler; then set `HEIGHT_CALIBRATED true`. Keep `HEIGHT_PROTOTYPE_MODE true` until you build a full-height patient station. Prototype readings stay on staff's live panel. The HX711/load cell code is ready, but weight and BMI remain unavailable until that hardware is fitted and calibrated. RHYX M21-45 is a module label; check the camera sensor and board variant if initialization fails. The firmware uses the AI Thinker pin map and software JPEG encoding for non-JPEG sensors.

The connected RHYX M21-45 reports a GC2145 sensor, which cannot produce JPEG frames in hardware. Its QVGA live stream reached roughly 7–8 frames per second over the iPhone hotspot after tuning. The bridge decodes booking QR from that same video and serves the staff page continuously. A 25–30 fps camera view would require a JPEG-capable camera module such as a compatible OV2640 or a USB webcam; changing the VS Code extension alone cannot remove the GC2145 encoding limit.
