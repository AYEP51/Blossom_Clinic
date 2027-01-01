#include <Arduino.h>
#include <HX711.h>
#include <math.h>
#include "weight_sensor.h"

#if __has_include("secrets.h")
#include "secrets.h"
#endif
#ifndef WEIGHT_CALIBRATION_FACTOR
#define WEIGHT_CALIBRATION_FACTOR 105000.0f
#endif
#ifndef WEIGHT_SENSOR_INSTALLED
#define WEIGHT_SENSOR_INSTALLED false
#endif

namespace {
constexpr int DOUT_PIN = 32;
constexpr int SCK_PIN = 33;
HX711 loadCell;
bool loadCellReady = false;
}

void setupWeightSensor()
{
    if (!WEIGHT_SENSOR_INSTALLED) return;
    loadCell.begin(DOUT_PIN, SCK_PIN);
    loadCellReady = loadCell.wait_ready_timeout(500);
    if (loadCellReady) {
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        loadCell.tare(10); // Keep the platform empty during startup.
    }
}

WeightReading readWeightSensor()
{
    if (!WEIGHT_SENSOR_INSTALLED) return {false, false, 0.0f, 0};
    if (!loadCellReady && loadCell.wait_ready_timeout(200)) {
        loadCellReady = true;
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        loadCell.tare(10);
    }
    if (!loadCellReady || !loadCell.wait_ready_timeout(250)) return {false, false, 0.0f, 0};
    const long raw = (long) lround(loadCell.get_value(5));
    const float weight = (float) raw / WEIGHT_CALIBRATION_FACTOR;
    if (!isfinite(weight) || fabsf(weight) > 350.0f) return {true, false, 0.0f, raw};
    const float magnitude = fabsf(weight);
    return {true, true, magnitude < 0.002f ? 0.0f : magnitude, raw};
}
