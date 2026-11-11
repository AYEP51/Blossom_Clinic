# Sensor ESP32 (USB)

Open this folder in PlatformIO. The ESP32 DevKit reads HC-SR04 on GPIO26 (TRIG) and GPIO27 (ECHO), and the future HX711 on GPIO32 (DOUT) and GPIO33 (SCK). Use the pins marked D26/D27 on the sensor shield, and match V and G to the sensor voltage and ground. **The HC-SR04 ECHO output is 5 V; reduce it to 3.3 V before connecting to the ESP32.**

Copy `include/secrets.h.example` to `include/secrets.h`. The example uses `HEIGHT_PROTOTYPE_MODE true` and a 40 cm sensor-to-surface distance for small objects. Set the actual measured distance in `HEIGHT_SENSOR_MOUNT_CM`; check an object against a ruler before setting `HEIGHT_CALIBRATED true`. Prototype height is displayed on the staff station only. For actual patient readings, set `HEIGHT_PROTOTYPE_MODE false`, mount the sensor at the real measured floor-to-sensor height, and calibrate again. Leave `WEIGHT_CALIBRATED false` until HX711 and a load cell are installed and calibrated with known weights. The default weight factor is a placeholder and must not be used for patient records.

When HX711 arrives, boot with the platform empty so tare completes. With `WEIGHT_CALIBRATION_FACTOR 1.0f`, place a known test mass and read the raw `weight_kg` number on Serial Monitor. Divide that number by the known mass in kilograms and use the result as the calibration factor (the sign may be negative). Reflash, check at several known masses, then set `WEIGHT_CALIBRATED true`.

Flash once using PlatformIO Upload, then connect the ESP32 by USB to the reception PC. The clinic bridge automatically finds its serial port and reconnects after unplugging. It prints one JSON vitals reading each second at 115200 baud. USB powers and carries data; this sensor board needs no Wi-Fi.
