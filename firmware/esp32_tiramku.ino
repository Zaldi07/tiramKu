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
#include <Preferences.h>
#include "DHT.h"

// Nilai default (otomatis tertimpa jika sudah diisi lewat Web Serial / USB)
const char* DEFAULT_SSID     = "NAMA_WIFI_ANDA";
const char* DEFAULT_PASSWORD = "PASSWORD_WIFI_ANDA";
const char* DEFAULT_URL      = "http://192.168.1.10/tiramKu/api/iot_telemetry.php";
const char* DEFAULT_SN       = "ESP32-TIRAM-01";
const char* DEFAULT_API_KEY  = "tk_live_98a7b6c5d4e3f2a10987654321fedcba";

// Variabel aktif yang dimuat dari memori permanen NVS (Preferences)
Preferences prefs;
String cfgSsid;
String cfgPass;
String cfgUrl;
String cfgSn;
String cfgApiKey;
String serialBuf = "";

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

void loadConfig() {
  prefs.begin("tiramku", true);
  cfgSsid   = prefs.getString("ssid", DEFAULT_SSID);
  cfgPass   = prefs.getString("pass", DEFAULT_PASSWORD);
  cfgUrl    = prefs.getString("url",  DEFAULT_URL);
  cfgSn     = prefs.getString("sn",   DEFAULT_SN);
  cfgApiKey = prefs.getString("key",  DEFAULT_API_KEY);
  prefs.end();

  Serial.println("\n[CFG] Konfigurasi dimuat:");
  Serial.println("  SN   : " + cfgSn);
  Serial.println("  SSID : " + cfgSsid);
  Serial.println("  URL  : " + cfgUrl);
}

void saveConfig() {
  prefs.begin("tiramku", false);
  prefs.putString("ssid", cfgSsid);
  prefs.putString("pass", cfgPass);
  prefs.putString("url",  cfgUrl);
  prefs.putString("sn",   cfgSn);
  prefs.putString("key",  cfgApiKey);
  prefs.end();
}

void processSerialCommand(String cmd) {
  cmd.trim();
  if (cmd.length() == 0) return;

  if (cmd == "PING_CFG") {
    Serial.println("PONG_TIRAMKU");
  } else if (cmd.startsWith("SET_SSID=")) {
    cfgSsid = cmd.substring(9);
    Serial.println("OK_SSID");
  } else if (cmd.startsWith("SET_PASS=")) {
    cfgPass = cmd.substring(9);
    Serial.println("OK_PASS");
  } else if (cmd.startsWith("SET_URL=")) {
    cfgUrl = cmd.substring(8);
    Serial.println("OK_URL");
  } else if (cmd.startsWith("SET_SN=")) {
    cfgSn = cmd.substring(7);
    Serial.println("OK_SN");
  } else if (cmd.startsWith("SET_KEY=")) {
    cfgApiKey = cmd.substring(8);
    Serial.println("OK_KEY");
  } else if (cmd == "SAVE_CFG") {
    saveConfig();
    Serial.println("OK_SAVED");
    Serial.flush();
    delay(500);
    ESP.restart();
  }
}

void handleSerialProvisioning() {
  while (Serial.available()) {
    char c = (char) Serial.read();
    if (c == '\n') {
      processSerialCommand(serialBuf);
      serialBuf = "";
    } else if (c != '\r') {
      serialBuf += c;
    }
  }
}

void connectWiFi() {
  if (WiFi.status() == WL_CONNECTED) return;
  if (cfgSsid.length() == 0 || cfgSsid == "NAMA_WIFI_ANDA") {
    Serial.println("[WiFi] SSID belum diatur. Colok USB & kirim config dari dashboard TiramKu.");
    return;
  }
  Serial.print("[WiFi] Menghubungkan ke ");
  Serial.println(cfgSsid);
  WiFi.begin(cfgSsid.c_str(), cfgPass.c_str());
  int retry = 0;
  while (WiFi.status() != WL_CONNECTED && retry < 20) {
    handleSerialProvisioning(); // Tetap dengarkan USB saat mencoba WiFi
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

  loadConfig();
  dht.begin();
  connectWiFi();
}

void loop() {
  handleSerialProvisioning();

  if (WiFi.status() != WL_CONNECTED) {
    static unsigned long lastRetryMs = 0;
    if (millis() - lastRetryMs >= 5000) {
      lastRetryMs = millis();
      connectWiFi();
    }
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
  http.begin(cfgUrl);
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  http.setTimeout(4000);

  String payload = "serial_number=" + cfgSn
                 + "&api_key="      + cfgApiKey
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
