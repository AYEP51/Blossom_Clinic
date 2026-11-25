#pragma once

struct HeightReading {
    bool ready;
    float cm;
};

void setupHeightSensor();
HeightReading readHeightSensor();
