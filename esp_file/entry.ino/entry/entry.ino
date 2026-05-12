#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>
#include <SPI.h>
#include <MFRC522.h>

#define SS_PIN D4
#define RST_PIN D3

MFRC522 rfid(SS_PIN, RST_PIN);

// WiFi
const char* ssid = "dave";
const char* password = "ssp12345";

// Servers
const char* entryServer = "http://192.168.137.1/supermarket/entry.php";
const char* validateServer = "http://192.168.137.1/supermarket/validate_exit.php";

unsigned long lastScan = 0;
const unsigned long scanInterval = 3000;

void setup() {
  Serial.begin(115200);
  delay(100);

  SPI.begin();
  rfid.PCD_Init();

  WiFi.begin(ssid, password);
  Serial.print("Connecting WiFi");

  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }

  Serial.println("\nWiFi Connected!");
  Serial.println("IP: " + WiFi.localIP().toString());

  Serial.println("\n--- SYSTEM READY ---");
  Serial.println("Scan RFID → ENTRY");
  Serial.println("Send Serial → EXIT (QR)");
  Serial.println("Format: V:12345 or Q:{\"txn\":\"12345\"}");
}

void loop() {

  // ===== EXIT MODE (QR via Serial) =====
  if (Serial.available()) {
    String line = Serial.readStringUntil('\n');
    line.trim();

    if (line.startsWith("V:")) {
      validateQrTxn(line.substring(2));
    } 
    else if (line.startsWith("Q:")) {
      String txn = extractTxnFromJson(line.substring(2));
      if (txn != "") validateQrTxn(txn);
      else Serial.println("Invalid JSON format");
    } 
    else {
      Serial.println("Unknown command");
    }
  }

  // ===== ENTRY MODE (RFID) =====
  if (millis() - lastScan < scanInterval) return;

  if (!rfid.PICC_IsNewCardPresent()) return;
  if (!rfid.PICC_ReadCardSerial()) return;

  String uid = getUID();
  Serial.println("\nRFID Detected: " + uid);

  sendEntry(uid);

  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();

  lastScan = millis();
}

// ================= FUNCTIONS =================

String getUID() {
  String uid = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uid += "0";
    uid += String(rfid.uid.uidByte[i], HEX);
  }
  uid.toUpperCase();
  return uid;
}

// -------- ENTRY --------
void sendEntry(String uid) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi not connected");
    return;
  }

  WiFiClient client;
  HTTPClient http;

  String url = String(entryServer) + "?uid=" + uid;

  Serial.println("ENTRY → " + url);

  http.begin(client, url);
  int code = http.GET();

  if (code > 0) {
    Serial.println("Response: " + http.getString());
  } else {
    Serial.println("Error: " + http.errorToString(code));
  }

  http.end();
}

// -------- EXIT --------
void validateQrTxn(String txn) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi not connected");
    return;
  }

  WiFiClient client;
  HTTPClient http;

  http.begin(client, validateServer);
  http.addHeader("Content-Type", "application/json");

  String body = "{\"txn\":\"" + txn + "\"}";
  Serial.println("EXIT → " + body);

  int code = http.POST(body);

  if (code > 0) {
    Serial.println("Response: " + http.getString());
  } else {
    Serial.println("Error: " + http.errorToString(code));
  }

  http.end();
}

// -------- JSON PARSER --------
String extractTxnFromJson(String json) {
  int i = json.indexOf("\"txn\"");
  if (i < 0) return "";

  int c = json.indexOf(':', i);
  int q1 = json.indexOf('"', c + 1);
  int q2 = json.indexOf('"', q1 + 1);

  if (q1 < 0 || q2 < 0) return "";

  return json.substring(q1 + 1, q2);
}