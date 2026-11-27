#pragma once

struct ClinicVitals {
    bool weightConnected;
    bool weightReady;
    float weightKg;
    bool heightReady;
    float heightCm;
    float distanceCm;
};

void setupClinicSensors();
ClinicVitals readClinicVitals();
