# HC-SR04 height prototype

- Firmware: `../platformio/clinic-station/src/height_sensor.cpp` and `.h`.
- Stable empty-surface and object readings: `../clinic-session/prototype_height.py`.
- Adult-range prototype mapping: `../../app/Support/PrototypeHeight.php`.
- Saving with `height_source=prototype_scaled`: `../../app/Http/Controllers/ClinicActivityController.php`.

After staff activates a scanned booking, leave the surface empty for four stable readings. Place the object below the sensor without moving the mount. The bridge calculates object height as empty distance minus object distance, then maps it to a labelled demo estimate. Unplugging and reconnecting the sensor clears the old reference and requires a fresh empty-surface reading. These demo values are not physical patient height measurements.
