#include <Arduino.h>
#include <Wire.h>
#include <HX711.h>
#include <Adafruit_VL53L0X.h>

#include "sensors.h"

#ifndef WEIGHT_CALIBRATION_FACTOR
#define WEIGHT_CALIBRATION_FACTOR 1.0f
#endif

#ifndef HEIGHT_SENSOR_MOUNT_CM
#define HEIGHT_SENSOR_MOUNT_CM 220.0f
#endif

namespace {
constexpr int LOAD_CELL_DOUT_PIN = 32;
constexpr int LOAD_CELL_SCK_PIN = 33;
constexpr int I2C_SDA_PIN = 21;
constexpr int I2C_SCL_PIN = 22;

HX711 loadCell;
Adafruit_VL53L0X heightSensor;
bool loadCellReady = false;
bool heightSensorReady = false;
}

void setupClinicSensors()
{
    Wire.begin(I2C_SDA_PIN, I2C_SCL_PIN);

    loadCell.begin(LOAD_CELL_DOUT_PIN, LOAD_CELL_SCK_PIN);
    loadCellReady = loadCell.is_ready();
    if (loadCellReady) {
        loadCell.set_scale(WEIGHT_CALIBRATION_FACTOR);
        // Start with the scale empty. Replace this example factor after calibration.
        loadCell.tare(10);
    }

    heightSensorReady = heightSensor.begin(0x29, false, &Wire);
}

ClinicVitals readClinicVitals()
{
    ClinicVitals vitals = {false, 0.0f, false, 0.0f};

    if (loadCellReady && loadCell.is_ready()) {
        const float measuredWeight = loadCell.get_units(5);
        if (isfinite(measuredWeight) && measuredWeight >= 0.0f && measuredWeight <= 350.0f) {
            vitals.weightReady = true;
            vitals.weightKg = measuredWeight;
        }
    }

    if (heightSensorReady) {
        VL53L0X_RangingMeasurementData_t measurement;
        heightSensor.rangingTest(&measurement, false);

        if (measurement.RangeStatus != 4 && measurement.RangeMilliMeter > 0) {
            const float measuredHeadDistanceCm = measurement.RangeMilliMeter / 10.0f;
            const float measuredHeightCm = HEIGHT_SENSOR_MOUNT_CM - measuredHeadDistanceCm;
            if (measuredHeightCm >= 50.0f && measuredHeightCm <= 230.0f) {
                vitals.heightReady = true;
                vitals.heightCm = measuredHeightCm;
            }
        }
    }

    return vitals;
}
