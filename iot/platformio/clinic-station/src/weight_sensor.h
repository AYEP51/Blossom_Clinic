#pragma once

struct WeightReading {
    bool connected;
    bool ready;
    float kg;
    long raw;
};

void setupWeightSensor();
WeightReading readWeightSensor();
