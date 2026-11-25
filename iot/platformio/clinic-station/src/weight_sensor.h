#pragma once

struct WeightReading {
    bool connected;
    bool ready;
    float kg;
};

void setupWeightSensor();
WeightReading readWeightSensor();
