#include <Arduino.h>
#include <math.h>
#include "sensors.h"

#if __has_include("secrets.h")
#include "secrets.h"
#endif
#ifndef HEIGHT_CALIBRATED
#define HEIGHT_CALIBRATED false
#endif
#ifndef WEIGHT_CALIBRATED
#define WEIGHT_CALIBRATED false
#endif
#ifndef HEIGHT_PROTOTYPE_MODE
#define HEIGHT_PROTOTYPE_MODE false
#endif

namespace {
unsigned long lastReport = 0;
}

void setup()
{
    Serial.begin(115200);
    delay(250);
    setupClinicSensors();
    Serial.println("BC-IOT-READY");
}

void loop()
{
    if (millis() - lastReport < 1000) return;
    lastReport = millis();
    const ClinicVitals vitals = readClinicVitals();
    String line = "{\"type\":\"vitals\",\"height_calibrated\":";
    line += HEIGHT_CALIBRATED ? "true" : "false";
    line += ",\"prototype_mode\":";
    line += HEIGHT_PROTOTYPE_MODE ? "true" : "false";
    line += ",\"weight_calibrated\":";
    line += WEIGHT_CALIBRATED ? "true" : "false";
    line += ",\"weight_connected\":";
    line += vitals.weightConnected ? "true" : "false";
    line += ",\"weight_kg\":";
    line += vitals.weightReady ? String(vitals.weightKg, 3) : "null";
    line += ",\"weight_raw\":";
    line += vitals.weightConnected ? String(vitals.weightRaw) : "null";
    line += ",\"height_cm\":";
    line += vitals.heightReady ? String(vitals.heightCm, 1) : "null";
    line += ",\"distance_cm\":";
    line += isfinite(vitals.distanceCm) ? String(vitals.distanceCm, 1) : "null";
    line += "}";
    Serial.println(line);
}
