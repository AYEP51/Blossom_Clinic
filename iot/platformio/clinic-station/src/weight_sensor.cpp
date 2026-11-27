#include <Arduino.h>
#include <HX711.h>
#include <math.h>
#include "weight_sensor.h"

#if __has_include("secrets.h")
#include "secrets.h"
#endif
#ifndef WEIGHT_CALIBRATION_FACTOR
#define WEIGHT_CALIBRATION_FACTOR 1.0f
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
    loadCellReady = loadCell.is_ready();
    if (loadCellReady) {
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        loadCell.tare(10); // Keep the platform empty during startup.
    }
}

WeightReading readWeightSensor()
{
    if (!WEIGHT_SENSOR_INSTALLED) return {false, false, 0.0f};
    if (!loadCellReady && loadCell.is_ready()) {
        loadCellReady = true;
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        loadCell.tare(10);
    }
    if (!loadCellReady || !loadCell.is_ready()) return {false, false, 0.0f};
    const float weight = loadCell.get_units(3);
    if (!isfinite(weight) || weight < -3.0f || weight > 350.0f) return {true, false, 0.0f};
    return {true, true, weight < 0.0f ? 0.0f : weight};
}
