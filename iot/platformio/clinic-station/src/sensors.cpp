#include <Arduino.h>
#include <HX711.h>
#include <algorithm>
#include <math.h>

#include "sensors.h"
#if __has_include("secrets.h")
#include "secrets.h"
#endif

#ifndef WEIGHT_CALIBRATION_FACTOR
#define WEIGHT_CALIBRATION_FACTOR 1.0f
#endif
#ifndef HEIGHT_SENSOR_MOUNT_CM
#define HEIGHT_SENSOR_MOUNT_CM 220.0f
#endif
#ifndef HEIGHT_PROTOTYPE_MODE
#define HEIGHT_PROTOTYPE_MODE false
#endif

namespace {
constexpr int LOAD_CELL_DOUT_PIN = 32;
constexpr int LOAD_CELL_SCK_PIN = 33;
constexpr int ULTRASONIC_TRIG_PIN = 26;
constexpr int ULTRASONIC_ECHO_PIN = 27;
HX711 loadCell;
bool loadCellReady = false;

float headDistanceCm()
{
    float samples[5];
    int count = 0;
    for (int i = 0; i < 5; ++i) {
        digitalWrite(ULTRASONIC_TRIG_PIN, LOW);
        delayMicroseconds(3);
        digitalWrite(ULTRASONIC_TRIG_PIN, HIGH);
        delayMicroseconds(10);
        digitalWrite(ULTRASONIC_TRIG_PIN, LOW);
        const unsigned long echoUs = pulseIn(ULTRASONIC_ECHO_PIN, HIGH, 30000);
        const float distance = echoUs * 0.0343f / 2.0f;
        if (echoUs > 0 && distance >= 2.0f && distance <= 400.0f) samples[count++] = distance;
        delay(12);
    }
    if (count < 3) return NAN;
    std::sort(samples, samples + count);
    return samples[count / 2];
}
}

void setupClinicSensors()
{
    pinMode(ULTRASONIC_TRIG_PIN, OUTPUT);
    pinMode(ULTRASONIC_ECHO_PIN, INPUT);
    digitalWrite(ULTRASONIC_TRIG_PIN, LOW);
    loadCell.begin(LOAD_CELL_DOUT_PIN, LOAD_CELL_SCK_PIN);
    loadCellReady = loadCell.is_ready();
    if (loadCellReady) {
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        loadCell.tare(10); // The platform must be empty during startup.
    }
}

ClinicVitals readClinicVitals()
{
    ClinicVitals vitals = {false, false, 0.0f, false, 0.0f};
    if (!loadCellReady && loadCell.is_ready()) {
        loadCellReady = true;
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        loadCell.tare(10);
    }
    if (loadCellReady && loadCell.is_ready()) {
        vitals.weightConnected = true;
        const float weight = loadCell.get_units(3);
        if (isfinite(weight) && weight >= -3.0f && weight <= 350.0f) {
            vitals.weightReady = true;
            vitals.weightKg = weight < 0.0f ? 0.0f : weight;
        }
    }
    const float distance = headDistanceCm();
    if (isfinite(distance)) {
        const float height = HEIGHT_SENSOR_MOUNT_CM - distance;
        if (height >= (HEIGHT_PROTOTYPE_MODE ? 2.0f : 50.0f) && height <= 230.0f) {
            vitals.heightReady = true;
            vitals.heightCm = height;
        }
    }
    return vitals;
}
