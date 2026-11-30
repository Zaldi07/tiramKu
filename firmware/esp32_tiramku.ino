/*
 * ============================================================================
 * TiramKu v3.1 — Firmware ESP32 Plug-and-Play (Multi-Tenant SaaS IoT)
 * ============================================================================
 * Pin Hardware Terkunci:
 *   - Sensor DHT22       : GPIO 4
 *   - Relay Pengabut/Mist: GPIO 26 (Active HIGH; ubah LOW jika relay active-low)
 *   - Relay Kipas        : GPIO 27 (Active HIGH; ubah LOW jika relay active-low)
 *
 * Library Arduino IDE yang dibutuhkan:
 *   - DHT sensor library (by Adafruit)
 *   - WiFi & HTTPClient (bawaan ESP32 Board Package)
 * ============================================================================
 */

#include <WiFi.h>
#include <HTTPClient.h>
#include "DHT.h"

// 1. Konfigurasi WiFi Lokal
const char* WIFI_SSID     = "NAMA_WIFI_ANDA";
const char* WIFI_PASSWORD = "PASSWORD_WIFI_ANDA";

// 2. Endpoint Server Laragon (ganti IP dengan IPv4 PC Laragon Anda)
const char* SERVER_URL    = "http://192.168.1.10/tiramKu/api/iot_telemetry.php";

// 3. Identitas Perangkat (sesuaikan hasil Provisioning Admin di TiramKu)
const char* SERIAL_NUMBER = "ESP32-TIRAM-01";
const char* API_KEY       = "tk_live_98a7b6c5d4e3f2a10987654321fedcba";

// 4. Definisi Pin Hardware (Plug-and-Play Lock)
#define PIN_DHT     4
#define DHT_TYPE    DHT22
#define PIN_MIST    26
#define PIN_KIPAS   27

// Ubah ke LOW jika modul relay Anda bertipe Active-Low
#define RELAY_ON    HIGH
#define RELAY_OFF   LOW

DHT dht(PIN_DHT, DHT_TYPE);
unsigned long lastSendMs = 0;
const unsigned long SEND_INTERVAL_MS = 3000; // Kirim tiap 3 detik

void connectWiFi() {
  if (WiFi.status() == WL_CONNECTED) return;
  Serial.print("[WiFi] Menghubungkan ke ");
  Serial.println(WIFI_SSID);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  int retry = 0;
  while (WiFi.status() != WL_CONNECTED && retry < 20) {
    delay(500);
    Serial.print(".");
    retry++;
  }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("\n[WiFi] Terhubung! IP: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("\n[WiFi] Gagal terhubung, akan mencoba ulang...");
  }
}

void setup() {
  Serial.begin(115200);
  pinMode(PIN_MIST, OUTPUT);
  pinMode(PIN_KIPAS, OUTPUT);
  digitalWrite(PIN_MIST, RELAY_OFF);
  digitalWrite(PIN_KIPAS, RELAY_OFF);

  dht.begin();
  connectWiFi();
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    connectWiFi();
    delay(1000);
    return;
  }

  unsigned long now = millis();
  if (now - lastSendMs < SEND_INTERVAL_MS) return;
  lastSendMs = now;

  float kelembapan = dht.readHumidity();
  float suhu       = dht.readTemperature();

  if (isnan(kelembapan) || isnan(suhu)) {
    Serial.println("[DHT22] Gagal membaca sensor! Periksa kabel GPIO 4.");
    return;
  }

  HTTPClient http;
  http.begin(SERVER_URL);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  http.setTimeout(4000);

  String payload = "serial_number=" + String(SERIAL_NUMBER)
                 + "&api_key="      + String(API_KEY)
                 + "&suhu="         + String(suhu, 1)
                 + "&kelembapan="   + String(kelembapan, 1);

  int httpCode = http.POST(payload);
  if (httpCode == 200) {
    String resp = http.getString();
    resp.trim();
    Serial.printf("[OK] Suhu: %.1fC | Lembap: %.1f%% | Respon Relay: %s\n", suhu, kelembapan, resp.c_str());

    // Parse respons teks polos "mist,kipas" (contoh: "1,0")
    int commaIdx = resp.indexOf(',');
    if (commaIdx > 0) {
      int mistState  = resp.substring(0, commaIdx).toInt();
      int kipasState = resp.substring(commaIdx + 1).toInt();
      digitalWrite(PIN_MIST,  mistState  == 1 ? RELAY_ON : RELAY_OFF);
      digitalWrite(PIN_KIPAS, kipasState == 1 ? RELAY_ON : RELAY_OFF);
    }
  } else {
    Serial.printf("[ERR] HTTP %d -> %s\n", httpCode, http.errorToString(httpCode).c_str());
  }

  http.end();
}
