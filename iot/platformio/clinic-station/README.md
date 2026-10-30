# Blossom Clinic PlatformIO station

This is the separate ESP32/PlatformIO area for the future clinic QR check-in camera/reader and height/weight sensors.

## Start here

1. Open `iot/platformio/clinic-station` as a PlatformIO project in VS Code.
2. Copy `include/secrets.h.example` to `include/secrets.h` and set the clinic Wi-Fi, the Laravel API URL, and a long random scanner token.
3. Put the same token in the Laravel `.env` as `CLINIC_SCANNER_TOKEN`, then run `php artisan config:clear` so Laravel reloads it.
4. Connect a QR reader/camera module that outputs the decoded QR text over UART. Its TX pin connects to ESP32 GPIO16 (RX2); connect ground and power as required by that module. The example reads 9600 baud and posts each newline-terminated code.
5. Open PlatformIO Serial Monitor at 115200 baud. Sensor readings are printed every five seconds; QR scan responses include the server's queue number and status.

The server endpoint is `POST /api/clinic/check-in`. It accepts `{"qr_code":"BC-..."}` with an `X-Clinic-Scanner-Key` header. A paid booking in `awaiting_scan` receives the next queue number on its appointment date. Repeated scans return the already assigned number.

## Sensor modules

The sensor implementation is isolated in `src/sensors.cpp` and `src/sensors.h`:

- Weight: load cell plus HX711 amplifier on GPIO32 (DOUT) and GPIO33 (SCK).
- Height: VL53L0X time-of-flight sensor over I2C on GPIO21 (SDA) and GPIO22 (SCL). Mount it facing down at a measured height above the floor; the code subtracts head distance from `HEIGHT_SENSOR_MOUNT_CM`.

Set the calibration factor and mounting height in your private `include/secrets.h` after installing the components. Keep the scale empty during startup tare. The sample reports readings over Serial; it does not add these measurements to a patient record.

The QR camera model and sensor hardware have not been selected yet, so this project uses a UART QR decoder interface and keeps the web check-in API independent of a particular camera. For a deployed clinic station, serve the API over HTTPS and keep the scanner key private.
