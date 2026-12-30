#pragma once

struct ClinicVitals {
    bool weightConnected;
    bool weightReady;
    float weightKg;
    long weightRaw;
    bool heightReady;
    float heightCm;
    float distanceCm;
};

void setupClinicSensors();
ClinicVitals readClinicVitals();
