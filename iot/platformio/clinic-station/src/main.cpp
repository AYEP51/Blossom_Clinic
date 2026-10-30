#include <Arduino.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include <ctype.h>

#include "sensors.h"

#if __has_include("secrets.h")
#include "secrets.h"
#else
#define WIFI_SSID ""
#define WIFI_PASSWORD ""
#define CLINIC_API_URL ""
#define CLINIC_SCANNER_TOKEN ""
#endif

namespace {
constexpr int QR_READER_RX_PIN = 16; // ESP32 RX2: connect the QR reader's TX pin here.
constexpr int QR_READER_TX_PIN = 17; // Optional reader RX connection for two-way modules.
constexpr unsigned long SENSOR_REPORT_INTERVAL_MS = 5000;

HardwareSerial qrReader(2);
String qrLine;
unsigned long lastSensorReport = 0;

bool isBookingToken(const String& value)
{
    if (value.length() == 0 || value.length() > 42) return false;

    for (size_t index = 0; index < value.length(); index++) {
        const char character = value[index];
        if (!isalnum(static_cast<unsigned char>(character)) && character != '-') return false;
    }
    return true;
}

void submitClinicCheckIn(const String& qrCode)
{
    if (!isBookingToken(qrCode)) {
        Serial.println("QR ignored: expected a Blossom booking code.");
        return;
    }

    if (WiFi.status() != WL_CONNECTED || String(CLINIC_API_URL).length() == 0 || String(CLINIC_SCANNER_TOKEN).length() == 0) {
        Serial.println("Check-in unavailable: configure Wi-Fi, API URL, and scanner token in include/secrets.h.");
        return;
    }

    HTTPClient http;
    if (!http.begin(CLINIC_API_URL)) {
        Serial.println("Could not open the clinic check-in API connection.");
        return;
    }

    http.addHeader("Content-Type", "application/json");
    http.addHeader("Accept", "application/json");
    http.addHeader("X-Clinic-Scanner-Key", CLINIC_SCANNER_TOKEN);
    const String payload = String("{\"qr_code\":\"") + qrCode + "\"}";
    const int responseCode = http.POST(payload);
    Serial.printf("Clinic check-in response (%d): %s\n", responseCode, http.getString().c_str());
    http.end();
}

void readQrReader()
{
    while (qrReader.available()) {
        const char character = static_cast<char>(qrReader.read());
        if (character == '\n' || character == '\r') {
            qrLine.trim();
            if (qrLine.length() > 0) submitClinicCheckIn(qrLine);
            qrLine = "";
        } else if (qrLine.length() < 48) {
            qrLine += character;
        } else {
            qrLine = "";
        }
    }
}

void reportSensors()
{
    const ClinicVitals vitals = readClinicVitals();
    Serial.print("Sensors | weight: ");
    if (vitals.weightReady) Serial.printf("%.1f kg", vitals.weightKg);
    else Serial.print("not ready");

    Serial.print(" | height: ");
    if (vitals.heightReady) Serial.printf("%.1f cm", vitals.heightCm);
    else Serial.print("not ready");
    Serial.println();
}
}

void setup()
{
    Serial.begin(115200);
    delay(250);

    qrReader.begin(9600, SERIAL_8N1, QR_READER_RX_PIN, QR_READER_TX_PIN);
    setupClinicSensors();

    if (String(WIFI_SSID).length() == 0) {
        Serial.println("Wi-Fi is not configured. Copy include/secrets.h.example to include/secrets.h and edit it.");
    } else {
        WiFi.mode(WIFI_STA);
        WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
        Serial.print("Connecting to clinic Wi-Fi");
        const unsigned long timeout = millis() + 20000;
        while (WiFi.status() != WL_CONNECTED && millis() < timeout) {
            delay(500);
            Serial.print('.');
        }
        Serial.println(WiFi.status() == WL_CONNECTED ? " connected" : " not connected");
    }

    Serial.println("Clinic station ready. Scan a booking QR or open PlatformIO Serial Monitor for sensor readings.");
}

void loop()
{
    readQrReader();

    if (millis() - lastSensorReport >= SENSOR_REPORT_INTERVAL_MS) {
        lastSensorReport = millis();
        reportSensors();
    }
}
