#pragma once

struct ClinicVitals {
    bool weightReady;
    float weightKg;
    bool heightReady;
    float heightCm;
};

void setupClinicSensors();
ClinicVitals readClinicVitals();
