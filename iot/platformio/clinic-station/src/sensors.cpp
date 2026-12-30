#include "sensors.h"
#include "height_sensor.h"
#include "weight_sensor.h"

void setupClinicSensors()
{
    setupHeightSensor();
    setupWeightSensor();
}

ClinicVitals readClinicVitals()
{
    const HeightReading height = readHeightSensor();
    const WeightReading weight = readWeightSensor();
    return {weight.connected, weight.ready, weight.kg, weight.raw, height.ready, height.cm, height.distanceCm};
}
