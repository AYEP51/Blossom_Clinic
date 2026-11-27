#pragma once

struct HeightReading {
    bool ready;
    float cm;
    float distanceCm;
};

void setupHeightSensor();
HeightReading readHeightSensor();
