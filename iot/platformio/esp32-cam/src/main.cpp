#include <Arduino.h>
#include <WiFi.h>
#include <ESPmDNS.h>
#include <esp_camera.h>
#include <img_converters.h>
#include <esp_http_server.h>
#include <string.h>

#if __has_include("secrets.h")
#include "secrets.h"
#else
#define WIFI_SSID ""
#define WIFI_PASSWORD ""
#define CAMERA_STREAM_KEY ""
#endif

namespace {
httpd_handle_t server = nullptr;
volatile bool streamActive = false;
volatile unsigned long lastStreamProgress = 0;
unsigned long lastSerialFrame = 0;
bool forceUsb = false;

void sendSerialFrame() {
    if ((!forceUsb && WiFi.status() == WL_CONNECTED) || millis() - lastSerialFrame < 40) return;
    lastSerialFrame = millis();
    camera_fb_t *frame = esp_camera_fb_get();
    if (!frame) return;
    uint8_t *jpeg = nullptr;
    size_t jpegLength = 0;
    const bool nativeJpeg = frame->format == PIXFORMAT_JPEG;
    if (nativeJpeg) {
        jpeg = frame->buf;
        jpegLength = frame->len;
    } else if (!frame2jpg(frame, 28, &jpeg, &jpegLength)) {
        esp_camera_fb_return(frame);
        return;
    }
    if (jpegLength > 0 && jpegLength <= 100000) {
        Serial.printf("BC-CAM-JPEG:%u\n", (unsigned) jpegLength);
        Serial.write(jpeg, jpegLength);
        Serial.write('\n');
        Serial.flush();
    }
    if (!nativeJpeg) free(jpeg);
    esp_camera_fb_return(frame);
}

// AI Thinker-compatible ESP32-CAM pin map; this board has a GC2145 sensor.
void configurePins(camera_config_t &camera) {
    camera.pin_pwdn = 32; camera.pin_reset = -1; camera.pin_xclk = 0;
    camera.pin_sccb_sda = 26; camera.pin_sccb_scl = 27;
    camera.pin_d7 = 35; camera.pin_d6 = 34; camera.pin_d5 = 39; camera.pin_d4 = 36;
    camera.pin_d3 = 21; camera.pin_d2 = 19; camera.pin_d1 = 18; camera.pin_d0 = 5;
    camera.pin_vsync = 25; camera.pin_href = 23; camera.pin_pclk = 22;
    camera.xclk_freq_hz = 20000000;
    camera.ledc_timer = LEDC_TIMER_0; camera.ledc_channel = LEDC_CHANNEL_0;
    camera.pixel_format = PIXFORMAT_JPEG;
    camera.frame_size = psramFound() ? FRAMESIZE_VGA : FRAMESIZE_QVGA;
    camera.jpeg_quality = 12;
    // Two JPEG buffers allow capture to continue while the previous frame is sent.
    camera.fb_count = psramFound() ? 2 : 1;
    camera.grab_mode = psramFound() ? CAMERA_GRAB_LATEST : CAMERA_GRAB_WHEN_EMPTY;
    camera.fb_location = psramFound() ? CAMERA_FB_IN_PSRAM : CAMERA_FB_IN_DRAM;
}

bool authorized(httpd_req_t *request) {
    if (strlen(CAMERA_STREAM_KEY) < 16) return false;
    char query[160] = {};
    char value[100] = {};
    if (httpd_req_get_url_query_str(request, query, sizeof(query)) != ESP_OK) return false;
    return httpd_query_key_value(query, "key", value, sizeof(value)) == ESP_OK
        && strcmp(value, CAMERA_STREAM_KEY) == 0;
}

esp_err_t streamHandler(httpd_req_t *request) {
    if (!authorized(request)) return httpd_resp_send_err(request, HTTPD_403_FORBIDDEN, "Camera key required");
    streamActive = true;
    lastStreamProgress = millis();
    httpd_resp_set_type(request, "multipart/x-mixed-replace;boundary=frame");
    httpd_resp_set_hdr(request, "Cache-Control", "no-store");
    while (WiFi.status() == WL_CONNECTED) {
        camera_fb_t *frame = esp_camera_fb_get();
        if (!frame) break;
        uint8_t *jpeg = nullptr;
        size_t jpegLength = 0;
        const bool nativeJpeg = frame->format == PIXFORMAT_JPEG;
        if (nativeJpeg) {
            jpeg = frame->buf;
            jpegLength = frame->len;
        } else if (!frame2jpg(frame, 74, &jpeg, &jpegLength)) {
            esp_camera_fb_return(frame);
            break;
        }
        char header[96];
        const int size = snprintf(header, sizeof(header), "--frame\r\nContent-Type: image/jpeg\r\nContent-Length: %u\r\n\r\n", (unsigned) jpegLength);
        esp_err_t result = httpd_resp_send_chunk(request, header, size);
        if (result == ESP_OK) result = httpd_resp_send_chunk(request, (const char *) jpeg, jpegLength);
        if (!nativeJpeg) free(jpeg);
        esp_camera_fb_return(frame);
        if (result == ESP_OK) result = httpd_resp_send_chunk(request, "\r\n", 2);
        if (result != ESP_OK) break;
        lastStreamProgress = millis();
        taskYIELD();
    }
    streamActive = false;
    return ESP_OK;
}

void startServer() {
    httpd_config_t config = HTTPD_DEFAULT_CONFIG();
    config.server_port = 81;
    config.max_open_sockets = 5;
    config.send_wait_timeout = 2;
    config.stack_size = 8192;
    config.core_id = 1;
    if (httpd_start(&server, &config) != ESP_OK) {
        Serial.println("Camera HTTP server failed to start.");
        return;
    }
    httpd_uri_t route = {};
    route.uri = "/stream";
    route.method = HTTP_GET;
    route.handler = streamHandler;
    httpd_register_uri_handler(server, &route);
}
}

void setup() {
    Serial.begin(460800);
    camera_config_t camera = {};
    configurePins(camera);
    if (esp_camera_init(&camera) != ESP_OK) {
        esp_camera_deinit();
        Serial.println("Native JPEG unavailable; trying RGB565 software JPEG mode.");
        camera.pixel_format = PIXFORMAT_RGB565;
        // Software JPEG on an ESP32 is too slow at VGA for a live staff view.
        camera.frame_size = FRAMESIZE_QVGA;
        camera.fb_count = psramFound() ? 2 : 1;
        camera.grab_mode = psramFound() ? CAMERA_GRAB_LATEST : CAMERA_GRAB_WHEN_EMPTY;
        if (esp_camera_init(&camera) != ESP_OK) {
            Serial.println("Camera init failed. Check sensor, AI Thinker pin map and power.");
            delay(5000);
            ESP.restart();
        }
    }
    if (sensor_t *sensor = esp_camera_sensor_get()) {
        Serial.printf("Camera sensor PID: 0x%04X\n", sensor->id.PID);
        sensor->set_whitebal(sensor, 1);
        sensor->set_awb_gain(sensor, 1);
        sensor->set_exposure_ctrl(sensor, 1);
        sensor->set_aec2(sensor, 1);
        sensor->set_gain_ctrl(sensor, 1);
        sensor->set_bpc(sensor, 1);
        sensor->set_wpc(sensor, 1);
        sensor->set_lenc(sensor, 1);
        sensor->set_denoise(sensor, 1);
    }
    Serial.println("BC-CAM-READY");
    if (strlen(WIFI_SSID) == 0 || strlen(CAMERA_STREAM_KEY) < 16) {
        Serial.println("Set Wi-Fi and a camera stream key in include/secrets.h.");
        return;
    }
    WiFi.mode(WIFI_STA);
    WiFi.setSleep(false);
    WiFi.setTxPower(WIFI_POWER_15dBm);
    WiFi.setMinSecurity(WIFI_AUTH_WPA_PSK);
    const int nearby = WiFi.scanNetworks(false, true);
    bool hotspotVisible = false;
    for (int i = 0; i < nearby; ++i) {
        if (WiFi.SSID(i) == String(WIFI_SSID)) {
            hotspotVisible = true;
            Serial.printf("Configured hotspot visible on channel %d, auth mode %d.\n", (int)WiFi.channel(i), (int)WiFi.encryptionType(i));
            break;
        }
    }
    if (!hotspotVisible) Serial.println("Configured hotspot not visible to 2.4 GHz camera.");
    WiFi.scanDelete();
    WiFi.setAutoReconnect(true);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    const unsigned long wifiStart = millis();
    while (WiFi.status() != WL_CONNECTED && millis() - wifiStart < 20000) { delay(500); Serial.print('.'); }
    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("\nWi-Fi connection timed out. Check the 2.4 GHz SSID and password.");
        return;
    }
    WiFi.setSleep(false);
    Serial.printf("\nESP32-CAM IP: %s\n", WiFi.localIP().toString().c_str());
    if (MDNS.begin("blossom-cam")) MDNS.addService("http", "tcp", 81);
    startServer();
}

void loop() {
    static unsigned long lastIpAnnouncement = 0;
    static unsigned long lastWifiAttempt = 0;
    if (Serial.available()) {
        String command = Serial.readStringUntil('\n');
        command.trim();
        if (command == "BC-CAM-USB") {
            forceUsb = true;
            WiFi.disconnect(false, false);
            Serial.println("BC-CAM-USB-ACTIVE");
        } else if (command == "BC-CAM-WIFI") {
            forceUsb = false;
            if (strlen(WIFI_SSID) > 0) WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
            Serial.println("BC-CAM-WIFI-ACTIVE");
        }
    }
    // The HTTP stream task can hold a dead socket after a hotspot interruption.
    // Restart the camera so the PC bridge can reconnect without staff intervention.
    if (streamActive && millis() - lastStreamProgress > 15000) {
        Serial.println("Camera stream stalled; restarting for reconnection.");
        ESP.restart();
    }
    if (!forceUsb && WiFi.status() == WL_CONNECTED && millis() - lastIpAnnouncement >= 5000) {
        Serial.printf("ESP32-CAM IP: %s\n", WiFi.localIP().toString().c_str());
        lastIpAnnouncement = millis();
    }
    if (!forceUsb && strlen(WIFI_SSID) > 0 && WiFi.status() != WL_CONNECTED
            && millis() - lastWifiAttempt >= 45000) {
        WiFi.reconnect();
        lastWifiAttempt = millis();
    }
    if (!forceUsb && WiFi.status() == WL_CONNECTED && server == nullptr) startServer();
    sendSerialFrame();
    delay(WiFi.status() == WL_CONNECTED ? 500 : 25);
}
