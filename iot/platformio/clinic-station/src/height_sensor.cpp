#include <Arduino.h>
#include <algorithm>
#include <math.h>
#include "height_sensor.h"

#if __has_include("secrets.h")
#include "secrets.h"
#endif
#ifndef HEIGHT_SENSOR_MOUNT_CM
#define HEIGHT_SENSOR_MOUNT_CM 40.0f
#endif
#ifndef HEIGHT_PROTOTYPE_MODE
#define HEIGHT_PROTOTYPE_MODE false
#endif

namespace {
constexpr int TRIG_PIN = 26;
constexpr int ECHO_PIN = 27;

float distanceCm()
{
    float samples[5];
    int count = 0;
    for (int i = 0; i < 5; ++i) {
        digitalWrite(TRIG_PIN, LOW);
        delayMicroseconds(3);
        digitalWrite(TRIG_PIN, HIGH);
        delayMicroseconds(10);
        digitalWrite(TRIG_PIN, LOW);
        const unsigned long echoUs = pulseIn(ECHO_PIN, HIGH, 30000);
        const float distance = echoUs * 0.0343f / 2.0f;
        if (echoUs > 0 && distance >= 2.0f && distance <= 400.0f) samples[count++] = distance;
        delay(12);
    }
    if (count < 3) return NAN;
    std::sort(samples, samples + count);
    return samples[count / 2];
}
}

void setupHeightSensor()
{
    pinMode(TRIG_PIN, OUTPUT);
    pinMode(ECHO_PIN, INPUT);
    digitalWrite(TRIG_PIN, LOW);
}

HeightReading readHeightSensor()
{
    const float distance = distanceCm();
    if (!isfinite(distance)) return {false, 0.0f, NAN};
    const float height = HEIGHT_SENSOR_MOUNT_CM - distance;
    const float minimum = HEIGHT_PROTOTYPE_MODE ? 2.0f : 50.0f;
    if (height < minimum || height > 230.0f) return {false, 0.0f, distance};
    return {true, height, distance};
}
