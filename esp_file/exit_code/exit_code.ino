#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>

const char* ssid = "dave";
const char* password = "ssp12345";

String entryServer = "http://192.168.137.1/supermarket/entry.php";
String validateServer  = "http://192.168.137.1/supermarket/validate_exit.php";
String queueServer     = "http://192.168.137.1/supermarket/esp_poll_exit.php";
String queueComplete   = "http://192.168.137.1/supermarket/esp_complete_exit.php";
int pendingQueueId = 0;
bool exitWaiting = false;

#define MODE_PIN D0   // LOW = ENTRY, HIGH = EXIT

void setup() {
  Serial.begin(115200);

  pinMode(MODE_PIN, INPUT_PULLUP);

  WiFi.begin(ssid, password);

  Serial.print("Connecting WiFi");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }

  Serial.println("\nWiFi Connected!");
}

/* ===== SEND REQUEST ===== */
void sendRequest(String url, String payload = "") {

  WiFiClient client;
  HTTPClient http;

  http.begin(client, url);

  if (payload == "") {
    int code = http.GET();
    String res = http.getString();
    Serial.println(res);
  } else {
    http.addHeader("Content-Type", "application/json");
    int code = http.POST(payload);
    String res = http.getString();
    Serial.println(res);
  }

  http.end();
}

/* ===== ENTRY UID (RFID SIMULATION) ===== */
String getEntryUID() {
  return "509E6E30";   // replace with RFID later
}

/* ===== EXIT TXN (SIMULATED INPUT FROM SERIAL) ===== */
String getExitTXN() {

  if (Serial.available()) {
    String txn = Serial.readStringUntil('\n');
    txn.trim();
    return txn;
  }

  return "";
}

String getJsonValue(String json, String key) {
  String needle = String("\"") + key + "\"";
  int idx = json.indexOf(needle);
  if (idx < 0) return "";
  int colon = json.indexOf(':', idx);
  if (colon < 0) return "";
  int quoteStart = json.indexOf('"', colon + 1);
  if (quoteStart < 0) return "";
  int quoteEnd = json.indexOf('"', quoteStart + 1);
  if (quoteEnd < 0) return "";
  return json.substring(quoteStart + 1, quoteEnd);
}

String pollExitQueue() {
  WiFiClient client;
  HTTPClient http;

  http.begin(client, queueServer);
  int code = http.GET();
  String res = http.getString();
  http.end();

  if (code != 200) {
    return "";
  }

  String status = getJsonValue(res, "status");
  if (status != "pending") {
    return "";
  }

  String queueId = getJsonValue(res, "id");
  if (queueId != "") {
    pendingQueueId = queueId.toInt();
  }

  return getJsonValue(res, "txn");
}

void reportQueueResult(int queueId, const String &status) {
  WiFiClient client;
  HTTPClient http;
  http.begin(client, queueComplete);
  http.addHeader("Content-Type", "application/json");
  String payload = "{\"id\":" + String(queueId) + ",\"status\":\"" + status + "\"}";
  http.POST(payload);
  http.end();
}

void loop() {

  int mode = digitalRead(MODE_PIN);

  if (mode == LOW) {

    // ================= ENTRY =================
    Serial.println("\nENTRY MODE");
    exitWaiting = false;

    String uid = getEntryUID();
    String url = entryServer + "?uid=" + uid;

    sendRequest(url);
  }

  else {

    // ================= EXIT =================
    Serial.println("\nEXIT MODE");

    String txn = pollExitQueue();

    if (txn != "") {

      Serial.println("TXN RECEIVED FROM MOBILE: " + txn);
      exitWaiting = false;

      String payload = "{\"txn\":\"" + txn + "\"}";

      sendRequest(validateServer, payload);

      if (pendingQueueId > 0) {
        reportQueueResult(pendingQueueId, "processed");
        pendingQueueId = 0;
      }

    } else if (!exitWaiting) {
      Serial.println("No mobile scan yet; polling queue...");
      exitWaiting = true;
    }
  }

  delay(10);
}