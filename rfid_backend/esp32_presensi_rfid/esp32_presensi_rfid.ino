/*
 * =====================================================================
 * FIRMWARE ESP32 PRESENSI RFID MULTI-LOKASI & ANTI-IDLE-HANG (v3.2)
 * Yayasan Pondok Pesantren Al Muttaqin Kota Madiun
 * =====================================================================
 * Perbaikan Kritis v3.2 (Fix Kartu Tidak Terbaca di v3.1 + Update OTA WiFi):
 * 1. FIX BUG FATAL RST_PIN FLOATING PADA MFRC522::PCD_Init():
 *    - Di library MFRC522.cpp, PCD_Init() mengubah RST_PIN menjadi INPUT untuk
 *      mengecek apakah pin bernilai LOW. Pada v3.1, RST_PIN sempat didorong HIGH
 *      sebelum PCD_Init(), sehingga PCD_Init() melewati blok hard-reset dan
 *      meninggalkan GPIO 4 (RST) sebagai INPUT mengambang (floating) -> chip RC522
 *      masuk mode PowerDown/Reset walau LED merah menyala & WiFi normal!
 *    - Di v3.2, setiap inisialisasi/reset menarik RST_PIN LOW tepat sebelum
 *      PCD_Init() lalu MENGUNCI ULANG RST_PIN & SS_PIN sebagai OUTPUT HIGH
 *      secara eksplisit sesudahnya.
 * 2. FIX FALSE-POSITIVE RESET LOOP PADA CHIP CLONE RC522 & SPI CORE 3.x:
 *    - Tidak lagi mengecek raw `ModeReg != 0x3D` (bit reserved berbeda di chip
 *      clone FM17522/RC522) dan tidak lagi memanggil `SPI.end()`/`SPI.begin()`
 *      berulang yang berisiko memutus periman SPI di ESP32 Core 3.x.
 *    - Menggunakan baseline register hasil boot agar hanya memicu reset jika
 *      antena RF benar-benar mati, chip masuk PowerDown, atau SPI mati (0x00/0xFF).
 * 3. DUKUNGAN UPDATE FIRMWARE LEWAT WIFI (ArduinoOTA):
 *    - Setelah flash v3.2 sekali ini, update firmware berikutnya cukup lewat WiFi
 *      (Arduino IDE -> Tools -> Port -> Network Ports) TANPA cabut/colok USB lagi!
 * 4. Mempertahankan seluruh keunggulan v3.0 & v3.1:
 *    - Zero-Wait Continuous Tap, TCP_NODELAY, non-blocking buzzer, anti-zombie
 *      MQTT/WiFi + auto-reboot 60s offline, & preventive RC522 refresh 3 menit.
 *
 * Pin Hardware:
 * - RC522 SDA(SS): GPIO 5  | SCK: GPIO 18 | MOSI: GPIO 23 | MISO: GPIO 19 | RST: GPIO 4
 * - LCD 16x2 I2C : SDA: GPIO 21 | SCL: GPIO 22 (Alamat I2C: 0x27)
 * - Buzzer Aktif : GPIO 25
 */

#include <WiFi.h>
#include <ArduinoOTA.h>
#include <PubSubClient.h>
#include <SPI.h>
#include <MFRC522.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include <ArduinoJson.h>
#include <esp_task_wdt.h>
#include <esp_system.h>

// ================= KONFIGURASI PERANGKAT =======================
// Masukkan Device ID yang didaftarkan di Menu Pengaturan Sesi Web.
// JIKA DIKOSONGKAN (""), otomatis memakai Serial Chip MAC unik ESP32.
const char* DEVICE_ID = "utara masjid";

// ================= KONFIGURASI WIFI & VPS MQTT =================
const char* WIFI_SSID     = "MASJID LT 1";
const char* WIFI_PASSWORD = "1Sampai8";

const char* MQTT_SERVER   = "202.155.17.96";
const int   MQTT_PORT     = 1883;

const char* TOPIC_TAP       = "presensi/santri/tap";
const char* TOPIC_HEARTBEAT = "presensi/santri/heartbeat";

// ================= KONFIGURASI PIN & TIMING ====================
#define SS_PIN      5
#define RST_PIN     4
#define SCK_PIN     18
#define MISO_PIN    19
#define MOSI_PIN    23
#define BUZZER_PIN  25

#define WDT_TIMEOUT_SECONDS         15
#define RESULT_DISPLAY_MS           2500UL   // Durasi nama tampil di LCD bila tidak ada siswa berikutnya
#define SAME_CARD_COOLDOWN_MS       2500UL   // Cooldown hanya untuk KARTU YANG SAMA (kartu lain langsung bisa tap!)
#define PREEMPT_INFLIGHT_MS         200UL    // Kartu berbeda boleh mendahului tap in-flight setelah 200ms
#define PROCESSING_HINT_DELAY_MS    450UL    // Tampilkan "MEMPROSES..." hanya jika server > 450ms
#define RESPONSE_TIMEOUT_MS         2500UL   // Batas tunggu respon server
#define SESSION_SYNC_GRACE_MS       2000UL   // Masa tunggu sinkron sesi awal saat baru konek MQTT

// Timing Anti-Idle-Hang (v3.1)
#define RFID_POLL_INTERVAL_MS       40UL     // Scan kartu tiap 40ms (25x/detik: instan tapi bebas stress SPI)
#define RFID_HEALTH_CHECK_MS        10000UL  // Cek 5 register kritis RC522 setiap 10 detik saat idle
#define RFID_PREVENTIVE_REINIT_MS   180000UL // Soft re-init preventif RC522 tiap 3 menit saat idle tanpa tap
#define RFID_MAX_READ_FAILS         5        // Reset penuh RC522 jika 5x baca parsial gagal berturut-turut
#define MQTT_INBOUND_STALE_MS       180000UL // Paksa reconnect MQTT bila > 3 menit nol pesan masuk (anti-zombie TCP)
#define MAX_OFFLINE_BEFORE_REBOOT   60000UL  // Auto-restart bersih bila WiFi/MQTT gagal pulih > 60 detik
#define MIN_FREE_HEAP_BYTES         24576U   // Auto-restart saat idle bila free heap < 24KB
#define PREVENTIVE_REBOOT_MS        86400000UL // Auto-reboot preventif 24 jam sekali saat benar-benar idle

MFRC522 rfid(SS_PIN, RST_PIN);
LiquidCrystal_I2C lcd(0x27, 16, 2);
WiFiClient espClient;
PubSubClient mqttClient(espClient);

// Identitas Perangkat
String activeDeviceId     = "";
String normalizedDeviceId = "";
String mqttBrokerClientId = "";

// Status Sesi Presensi
bool hasActiveSesi        = false;
bool receivedSessionMsg   = false;
unsigned long sessionSyncDeadlineMs = 0;
String currentKategori    = "";
String currentSesiName    = "";
volatile bool pendingLcdRefresh = false;

// Cache LCD untuk update bebas flicker & cepat
String lastRenderedLine0 = "";
String lastRenderedLine1 = "";

// Status Tap Kartu & Continuous Tap
bool waitingResponse       = false;
bool processingHintShown   = false;
unsigned long tapSentAtMs  = 0;
uint32_t currentTapSeq     = 0;
uint32_t lastDisplayedSeq  = 0;

String lastTappedUid       = "";
unsigned long lastTapAtMs  = 0;

bool showingResult         = false;
unsigned long lcdResetAtMs = 0;
volatile bool pendingDisplayResult = false;
String respNama   = "";
String respStatus = "";
uint32_t pendingRespSeq = 0;

// Timer & Diagnostik Stabilitas (v3.2)
unsigned long lastHeartbeatMs       = 0;
unsigned long lastRfidPollMs        = 0;
unsigned long lastRfidCheckMs       = 0;
unsigned long lastRfidReinitMs      = 0;
unsigned long lastMqttInboundMs     = 0;
unsigned long offlineSinceMs        = 0;
uint8_t consecutiveReadFailCount    = 0;
uint32_t rfidRecoveryCount          = 0;
bool wdtInitialized                 = false;
bool otaInitialized                 = false;

// Baseline register RC522 (adaptif untuk chip original NXP maupun clone FM17522)
byte rc522LastVer                   = 0x00;
byte rc522LastTxCtrl                = 0x00;
bool rc522BaselineTxAsk             = false;
bool rc522BaselineMode              = false;
bool rc522BaselineTMode             = false;

// ================= NON-BLOCKING BUZZER STATE MACHINE ===========
struct BeepStep {
    bool high;
    uint16_t durationMs;
};

BeepStep buzzerQueue[6];
uint8_t buzzerCount = 0;
uint8_t buzzerIdx = 0;
unsigned long buzzerStepEndMs = 0;
bool buzzerActive = false;

void startBuzzerPattern(const BeepStep* steps, uint8_t count) {
    if (count == 0 || count > 6) return;
    for (uint8_t i = 0; i < count; i++) {
        buzzerQueue[i] = steps[i];
    }
    buzzerCount = count;
    buzzerIdx = 0;
    buzzerActive = true;
    digitalWrite(BUZZER_PIN, buzzerQueue[0].high ? HIGH : LOW);
    buzzerStepEndMs = millis() + buzzerQueue[0].durationMs;
}

void updateBuzzer() {
    if (!buzzerActive) return;
    if ((long)(millis() - buzzerStepEndMs) < 0) return;

    buzzerIdx++;
    if (buzzerIdx >= buzzerCount) {
        digitalWrite(BUZZER_PIN, LOW);
        buzzerActive = false;
        return;
    }
    digitalWrite(BUZZER_PIN, buzzerQueue[buzzerIdx].high ? HIGH : LOW);
    buzzerStepEndMs = millis() + buzzerQueue[buzzerIdx].durationMs;
}

void beepTapAsync() {
    static const BeepStep seq[] = { {true, 45}, {false, 10} };
    startBuzzerPattern(seq, 2);
}

void beepSuccessAsync() {
    static const BeepStep seq[] = { {true, 55}, {false, 45}, {true, 55}, {false, 10} };
    startBuzzerPattern(seq, 4);
}

void beepDuplicateAsync() {
    static const BeepStep seq[] = { {true, 90}, {false, 60}, {true, 90}, {false, 10} };
    startBuzzerPattern(seq, 4);
}

void beepWarningAsync() {
    static const BeepStep seq[] = { {true, 220}, {false, 10} };
    startBuzzerPattern(seq, 2);
}

void safeWdtReset() {
    if (wdtInitialized) {
        esp_task_wdt_reset();
    }
}

// ================= HELPER NORMALISASI DEVICE ID ================
String normalizeDeviceId(String s) {
    s.trim();
    s.toLowerCase();
    String out = "";
    bool prevUnderscore = false;
    for (unsigned int i = 0; i < s.length(); i++) {
        char c = s.charAt(i);
        if (c == ' ' || c == '-' || c == '_') {
            if (!prevUnderscore) {
                out += '_';
                prevUnderscore = true;
            }
        } else {
            out += c;
            prevUnderscore = false;
        }
    }
    return out;
}

bool isForThisDevice(const String& targetDevice) {
    if (targetDevice.length() == 0) return true;
    return normalizeDeviceId(targetDevice) == normalizedDeviceId;
}

// ================= FUNGSI BACA SERIAL HARDWARE ESP32 ===========
String readHardwareSerial() {
    uint64_t chipid = ESP.getEfuseMac();
    char serialBuf[24];
    snprintf(serialBuf, sizeof(serialBuf), "ESP32-%04X%08X",
             (uint16_t)(chipid >> 32), (uint32_t)chipid);
    return String(serialBuf);
}

// ================= HELPER LCD 16X2 CEPAT & BEBAS FLICKER =======
void printCenter(String teks, int baris, bool forceWrite = false) {
    teks.trim();
    if (teks.length() > 16) {
        teks = teks.substring(0, 16);
    }

    char lineBuf[17];
    memset(lineBuf, ' ', 16);
    lineBuf[16] = '\0';

    int len = teks.length();
    int offset = (16 - len) / 2;
    if (offset < 0) offset = 0;
    for (int i = 0; i < len && (offset + i) < 16; i++) {
        lineBuf[offset + i] = teks.charAt(i);
    }

    String formatted = String(lineBuf);
    if (!forceWrite) {
        if (baris == 0 && formatted == lastRenderedLine0) return;
        if (baris == 1 && formatted == lastRenderedLine1) return;
    }

    lcd.setCursor(0, baris);
    lcd.print(lineBuf);

    if (baris == 0) {
        lastRenderedLine0 = formatted;
    } else {
        lastRenderedLine1 = formatted;
    }
}

// ================= TAMPILAN STANDBY / SESI AKTIF ===============
void showStandbyScreen(bool forceWrite = false) {
    if (!hasActiveSesi) {
        if (!receivedSessionMsg && (long)(millis() - sessionSyncDeadlineMs) < 0) {
            printCenter("SINKRON SESI...", 0, forceWrite);
            printCenter(activeDeviceId, 1, forceWrite);
        } else {
            printCenter("TIDAK ADA SESI", 0, forceWrite);
            printCenter("", 1, forceWrite);
        }
    } else {
        String kat = currentKategori;
        String ses = currentSesiName;
        kat.trim();
        ses.trim();

        printCenter(kat, 0, forceWrite);
        if (kat.equalsIgnoreCase(ses) || ses.length() == 0) {
            printCenter("", 1, forceWrite);
        } else {
            printCenter(ses, 1, forceWrite);
        }
    }
    showingResult = false;
    waitingResponse = false;
    processingHintShown = false;
}

// ================= INISIALISASI, HEALTH CHECK & RECOVERY RC522 ==
void initRC522() {
    pinMode(SS_PIN, OUTPUT);
    digitalWrite(SS_PIN, HIGH);

    // WAJIB tarik RST_PIN LOW tepat sebelum rfid.PCD_Init()!
    // Di dalam library MFRC522.cpp, PCD_Init() memanggil pinMode(RST_PIN, INPUT) lalu digitalRead(RST_PIN):
    // - Jika RST sempat HIGH -> PCD_Init() melewati hard-reset & meninggalkan RST sebagai INPUT mengambang (RC522 mati/PowerDown!).
    // - Jika RST LOW -> PCD_Init() langsung memindahkannya ke OUTPUT LOW -> HIGH + delay 50ms dengan aman.
    pinMode(RST_PIN, OUTPUT);
    digitalWrite(RST_PIN, LOW);
    delay(20);

    rfid.PCD_Init();

    // PENGAMAN WAJIB: Kunci ulang RST_PIN & SS_PIN sebagai OUTPUT HIGH eksplisit
    // agar pin RST TIDAK PERNAH bisa tertinggal dalam kondisi INPUT mengambang.
    pinMode(RST_PIN, OUTPUT);
    digitalWrite(RST_PIN, HIGH);
    pinMode(SS_PIN, OUTPUT);
    digitalWrite(SS_PIN, HIGH);
    delay(10);

    rfid.PCD_AntennaOn();
    delay(5);
}

void captureRC522Baseline() {
    byte ver   = rfid.PCD_ReadRegister(MFRC522::VersionReg);
    byte txCtl = rfid.PCD_ReadRegister(MFRC522::TxControlReg);
    byte txAsk = rfid.PCD_ReadRegister(MFRC522::TxASKReg);
    byte mode  = rfid.PCD_ReadRegister(MFRC522::ModeReg);
    byte tMode = rfid.PCD_ReadRegister(MFRC522::TModeReg);
    byte cmd   = rfid.PCD_ReadRegister(MFRC522::CommandReg);

    rc522LastVer       = ver;
    rc522LastTxCtrl    = txCtl;
    rc522BaselineTxAsk = ((txAsk & 0x40) == 0x40);
    rc522BaselineMode  = ((mode & 0x23) == 0x21);
    rc522BaselineTMode = ((tMode & 0x80) == 0x80);

    Serial.printf("[RC522] Status: Ver=0x%02X TxCtrl=0x%02X TxASK=0x%02X Mode=0x%02X TMode=0x%02X Cmd=0x%02X\n",
                  ver, txCtl, txAsk, mode, tMode, cmd);
}

void fullResetRC522(const char* reason) {
    rfidRecoveryCount++;
    Serial.print("[RC522] Hard Reset Recovery (#");
    Serial.print(rfidRecoveryCount);
    Serial.print(") alasan: ");
    Serial.println(reason);

    // Jangan memanggil SPI.end() pada ESP32 Core 3.x (periman) agar bus SPI tetap stabil;
    // cukup hard-reset pin RST + PCD_Init() + kunci OUTPUT HIGH + nyalakan Antena RF.
    initRC522();
    captureRC522Baseline();

    consecutiveReadFailCount = 0;
    lastRfidReinitMs = millis();
}

void softRefreshRC522() {
    // Refresh preventif penuh via initRC522() agar RST tetap terkunci OUTPUT HIGH & PLL/Antena segar
    initRC522();
    captureRC522Baseline();
    lastRfidReinitMs = millis();
    Serial.println("[RC522] Preventive refresh selesai (anti-idle-hang).");
}

void checkAndRecoverRC522() {
    // Pastikan RST_PIN tidak pernah floating sebelum membaca register
    pinMode(RST_PIN, OUTPUT);
    digitalWrite(RST_PIN, HIGH);

    byte ver   = rfid.PCD_ReadRegister(MFRC522::VersionReg);
    byte txCtl = rfid.PCD_ReadRegister(MFRC522::TxControlReg);
    byte txAsk = rfid.PCD_ReadRegister(MFRC522::TxASKReg);
    byte mode  = rfid.PCD_ReadRegister(MFRC522::ModeReg);
    byte tMode = rfid.PCD_ReadRegister(MFRC522::TModeReg);
    byte cmd   = rfid.PCD_ReadRegister(MFRC522::CommandReg);

    rc522LastVer    = ver;
    rc522LastTxCtrl = txCtl;

    bool spiDead       = (ver == 0x00 || ver == 0xFF);
    bool antennaOff    = ((txCtl & 0x03) != 0x03);
    bool isPowerDown   = ((cmd & 0x10) != 0);
    // Hanya cek register tambahan jika chip mendukungnya pada baseline boot (anti false-positive chip clone!)
    bool askLost       = (rc522BaselineTxAsk && (txAsk & 0x40) != 0x40);
    bool modeCorrupted = (rc522BaselineMode  && (mode & 0x23) != 0x21);
    bool tModeLost     = (rc522BaselineTMode && (tMode & 0x80) != 0x80);

    if (spiDead || antennaOff || isPowerDown || askLost || modeCorrupted || tModeLost) {
        char reasonBuf[112];
        snprintf(reasonBuf, sizeof(reasonBuf),
                 "ver=0x%02X tx=0x%02X ask=0x%02X mode=0x%02X tmode=0x%02X cmd=0x%02X",
                 ver, txCtl, txAsk, mode, tMode, cmd);
        fullResetRC522(reasonBuf);
    }
}

// ================= OTA UPDATE LEWAT WIFI (ArduinoOTA) ==========
void setupOTA() {
    if (otaInitialized || WiFi.status() != WL_CONNECTED) return;

    String otaHost = "rfid-" + normalizedDeviceId;
    otaHost.replace("_", "-");
    ArduinoOTA.setHostname(otaHost.c_str());

    ArduinoOTA.onStart([]() {
        digitalWrite(BUZZER_PIN, LOW);
        buzzerActive = false;
        if (wdtInitialized) {
            esp_task_wdt_delete(NULL);
            wdtInitialized = false;
        }
        printCenter("UPDATE OTA...", 0, true);
        printCenter("JANGAN MATIKAN", 1, true);
        Serial.println("[OTA] Memulai update firmware via WiFi...");
    });

    ArduinoOTA.onProgress([](unsigned int progress, unsigned int total) {
        static int lastPct = -1;
        if (total == 0) return;
        int pct = (int)((progress * 100UL) / total);
        if (pct / 10 != lastPct / 10 || pct == 100) {
            lastPct = pct;
            printCenter("OTA: " + String(pct) + "%", 1, false);
        }
    });

    ArduinoOTA.onEnd([]() {
        printCenter("OTA SELESAI!", 0, true);
        printCenter("RESTARTING...", 1, true);
        Serial.println("\n[OTA] Selesai! Restarting ESP32...");
    });

    ArduinoOTA.onError([](ota_error_t error) {
        Serial.printf("[OTA] Error[%u]\n", error);
        if (!wdtInitialized) {
            esp_task_wdt_add(NULL);
            wdtInitialized = true;
        }
        printCenter("OTA GAGAL", 0, true);
        printCenter("COBA LAGI", 1, true);
        showingResult = true;
        lcdResetAtMs = millis() + 2000;
    });

    ArduinoOTA.begin();
    otaInitialized = true;
    Serial.println("[OTA] Siap! Hostname: " + otaHost + " | IP: " + WiFi.localIP().toString());
}

// ================= KIRIM HEARTBEAT / REQUEST SESI ==============
bool publishHeartbeat(const char* eventName) {
    if (!mqttClient.connected()) return false;

    char verStr[8];
    char txStr[8];
    snprintf(verStr, sizeof(verStr), "0x%02X", rc522LastVer);
    snprintf(txStr, sizeof(txStr), "0x%02X", rc522LastTxCtrl);

    StaticJsonDocument<320> doc;
    doc["serial"]       = activeDeviceId;
    doc["device_id"]    = activeDeviceId;
    doc["ip"]           = WiFi.localIP().toString();
    doc["event"]        = eventName;
    doc["fw"]           = "3.2";
    doc["uptime_s"]     = (unsigned long)(millis() / 1000UL);
    doc["rfid_recover"] = rfidRecoveryCount;
    doc["rfid_ver"]     = verStr;
    doc["rfid_tx"]      = txStr;

    char buffer[320];
    serializeJson(doc, buffer, sizeof(buffer));
    bool ok = mqttClient.publish(TOPIC_HEARTBEAT, buffer);
    if (!ok) {
        Serial.println("[MQTT] Heartbeat gagal terkirim! Memutus socket agar reconnect bersih.");
        mqttClient.disconnect();
        espClient.stop();
    }
    return ok;
}

// ================= CALLBACK MQTT DARI DAEMON VPS ================
// Ringan & cepat: TIDAK ada perintah I2C LCD di sini
void mqttCallback(char* topic, byte* payload, unsigned int length) {
    lastMqttInboundMs = millis();
    if (length == 0) return;

    StaticJsonDocument<512> doc;
    DeserializationError err = deserializeJson(doc, payload, length);
    if (err) return;

    String topStr = String(topic);

    // 1. UPDATE SESI AKTIF
    if (topStr.indexOf("sesi") >= 0 || topStr.indexOf("display") >= 0) {
        String targetDevice = doc["device_id"] | "";
        if (targetDevice.length() == 0) {
            targetDevice = doc["serial"] | "";
        }
        // Cocokkan secara toleran (spasi/underscore/huruf besar-kecil)
        if (targetDevice.length() > 0 && !isForThisDevice(targetDevice)) {
            return;
        }

        bool adaSesi = doc["ada_sesi"] | false;
        String statusStr = doc["status"] | "";
        if (statusStr.equalsIgnoreCase("aktif")) {
            adaSesi = true;
        }

        String nextKategori = "";
        String nextSesiName = "";
        if (adaSesi) {
            nextKategori = doc["kategori"] | "Presensi";
            const char* nSesi = doc["nama_sesi"] | doc["sesi"] | "";
            if (strlen(nSesi) > 0) {
                nextSesiName = String(nSesi);
            } else {
                nextSesiName = nextKategori;
            }
        }

        bool firstSync = !receivedSessionMsg;
        receivedSessionMsg = true;

        bool changed = firstSync ||
                       (hasActiveSesi != adaSesi) ||
                       (currentKategori != nextKategori) ||
                       (currentSesiName != nextSesiName);

        if (changed) {
            hasActiveSesi   = adaSesi;
            currentKategori = nextKategori;
            currentSesiName = nextSesiName;
            pendingLcdRefresh = true;
        }
        return;
    }

    // 2. RESPON HASIL TAP KARTU
    if (topStr.indexOf("response") >= 0) {
        String targetDevice = doc["device_id"] | "";
        if (targetDevice.length() > 0 && !isForThisDevice(targetDevice)) {
            return;
        }

        uint32_t respSeq = doc["tap_seq"] | 0;
        // Abaikan respon lama jika siswa berikutnya sudah men-tap kartu baru
        if (respSeq > 0 && respSeq != currentTapSeq) {
            return;
        }
        // Abaikan duplikat respon untuk tap yang sama (langsung di callback)
        if (respSeq > 0 && (respSeq == lastDisplayedSeq || respSeq == pendingRespSeq)) {
            return;
        }

        waitingResponse = false;
        processingHintShown = false;
        pendingRespSeq = respSeq;
        lastDisplayedSeq = respSeq;
        respNama = doc["nama"] | "Santri";
        respStatus = doc["status"] | "BERHASIL ABSEN";
        pendingDisplayResult = true;
        return;
    }
}

// ================= KONEKSI WIFI & MQTT (ANTI-HANG) =============
void checkOfflineRebootGuard() {
    unsigned long nowMs = millis();
    if (offlineSinceMs == 0) {
        offlineSinceMs = nowMs;
        return;
    }
    if ((unsigned long)(nowMs - offlineSinceMs) >= MAX_OFFLINE_BEFORE_REBOOT) {
        Serial.println("[RECOVERY] Offline > 60 detik. Me-restart ESP32 otomatis...");
        printCenter("RESTART ALAT...", 0, true);
        printCenter("PULIHKAN SINYAL", 1, true);
        delay(600);
        ESP.restart();
    }
}

bool connectWiFi(bool showLcd = true) {
    if (WiFi.status() == WL_CONNECTED) {
        return true;
    }

    if (showLcd) {
        printCenter("MENGHUBUNGKAN", 0);
        printCenter("WIFI...", 1);
    }

    WiFi.persistent(false);
    WiFi.mode(WIFI_STA);
    WiFi.setAutoReconnect(true);
    WiFi.setSleep(false); // Matikan power-saving WiFi agar koneksi tidak di-drop AP & latensi minimal
    WiFi.disconnect(false);
    delay(50);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    int retry = 0;
    while (WiFi.status() != WL_CONNECTED && retry < 40) { // Maks 10 detik per siklus
        safeWdtReset();
        updateBuzzer();
        delay(250);
        Serial.print(".");
        retry++;
    }

    if (WiFi.status() == WL_CONNECTED) {
        espClient.setNoDelay(true);
        Serial.println("\nWiFi Terhubung! IP: " + WiFi.localIP().toString());
        return true;
    }

    Serial.println("\n[WIFI] Belum terhubung dalam 10 detik, akan dicoba ulang.");
    checkOfflineRebootGuard();
    return false;
}

bool reconnectMQTT(bool initialBoot = false) {
    if (mqttClient.connected()) {
        offlineSinceMs = 0;
        return true;
    }

    if (offlineSinceMs == 0) {
        offlineSinceMs = millis();
    }

    int attempts = 0;
    while (!mqttClient.connected()) {
        safeWdtReset();
        updateBuzzer();

        if (WiFi.status() != WL_CONNECTED) {
            if (!connectWiFi(true)) {
                if (!initialBoot) {
                    return false;
                }
                continue;
            }
        }

        // Tampilkan indikator menyambung di LCD bila putus > 5 detik agar tidak menipu operator
        if (!initialBoot && (unsigned long)(millis() - offlineSinceMs) >= 5000UL) {
            printCenter("MENYAMBUNG", 0);
            printCenter("KE SERVER...", 1);
        }

        // Pastikan socket TCP lama benar-benar ditutup sebelum membuka koneksi baru
        espClient.stop();
        espClient.setNoDelay(true);

        Serial.print("Menghubungkan MQTT ke " + String(MQTT_SERVER) + " [" + mqttBrokerClientId + "] (Device: " + activeDeviceId + ")... ");
        if (mqttClient.connect(mqttBrokerClientId.c_str())) {
            Serial.println("Terhubung!");
            espClient.setNoDelay(true);
            offlineSinceMs = 0;
            lastMqttInboundMs = millis();

            // 1. Topik respon tap kartu (1 topik bersih sesuai activeDeviceId agar tidak duplikat)
            String topicResp = "presensi/devices/" + activeDeviceId + "/response";
            mqttClient.subscribe(topicResp.c_str(), 0);

            // 2. Topik sesi aktif perangkat (raw & normalized agar kebal beda spasi/underscore)
            String topicSesi = "presensi/devices/" + activeDeviceId + "/sesi";
            mqttClient.subscribe(topicSesi.c_str(), 0);
            if (!activeDeviceId.equalsIgnoreCase(normalizedDeviceId)) {
                String topicSesiNorm = "presensi/devices/" + normalizedDeviceId + "/sesi";
                mqttClient.subscribe(topicSesiNorm.c_str(), 0);
            }

            // 3. Fallback topik status sesi bersama
            mqttClient.subscribe("presensi/santri/status_sesi", 0);
            mqttClient.subscribe("presensi/sesi_aktif", 0);

            sessionSyncDeadlineMs = millis() + SESSION_SYNC_GRACE_MS;
            lastHeartbeatMs = millis();

            publishHeartbeat(initialBoot ? "boot" : "reconnect");
            showStandbyScreen(true);
            return true;
        } else {
            Serial.print("Gagal, rc=");
            Serial.println(mqttClient.state());
            checkOfflineRebootGuard();
            attempts++;

            for (int i = 0; i < 10; i++) {
                safeWdtReset();
                updateBuzzer();
                delay(200);
            }

            // Saat runtime normal, kembalikan kontrol ke loop setelah 2 percobaan agar tidak freeze permanen
            if (!initialBoot && attempts >= 2) {
                return false;
            }
        }
    }
    return mqttClient.connected();
}

// ================= SETUP UTAMA =================================
void setup() {
    Serial.begin(115200);
    pinMode(BUZZER_PIN, OUTPUT);
    digitalWrite(BUZZER_PIN, LOW);

    // Inisialisasi eksplisit pin SS & RST RC522 agar tidak floating
    pinMode(SS_PIN, OUTPUT);
    digitalWrite(SS_PIN, HIGH);
    pinMode(RST_PIN, OUTPUT);
    digitalWrite(RST_PIN, HIGH);

    String hwSerial = readHardwareSerial();
    if (String(DEVICE_ID).length() > 0) {
        activeDeviceId = String(DEVICE_ID);
    } else {
        activeDeviceId = hwSerial;
    }
    activeDeviceId.trim();
    normalizedDeviceId = normalizeDeviceId(activeDeviceId);

    mqttBrokerClientId = normalizedDeviceId + "-" + hwSerial.substring(hwSerial.length() - 6);

    Serial.println("=========================================");
    Serial.println("FIRMWARE         : ESP32 PRESENSI v3.2 (Anti-Idle-Hang + OTA)");
    Serial.println("DEVICE ID SISTEM : " + activeDeviceId);
    Serial.println("DEVICE ID NORM   : " + normalizedDeviceId);
    Serial.println("MQTT CLIENT ID   : " + mqttBrokerClientId);
    Serial.print  ("RESET REASON     : ");
    Serial.println((int)esp_reset_reason());
    Serial.println("=========================================");

    // Inisialisasi I2C standar 100kHz (stabil di semua modul LCD PCF8574) dengan proteksi timeout
    Wire.begin(21, 22);
    Wire.setTimeOut(1000);

    lcd.init();
    lcd.backlight();
    lcd.clear();

    printCenter("ALAT AKTIF:", 0, true);
    printCenter(activeDeviceId, 1, true);
    digitalWrite(BUZZER_PIN, HIGH);
    delay(55);
    digitalWrite(BUZZER_PIN, LOW);
    delay(800);

    // Inisialisasi SPI & Modul RFID RC522 (pin RST terkunci OUTPUT HIGH setelah PCD_Init!)
    SPI.begin();
    initRC522();
    captureRC522Baseline();
    if (rc522LastVer == 0x00 || rc522LastVer == 0xFF) {
        fullResetRC522("boot ver invalid");
    }
    if (rc522LastVer == 0x00 || rc522LastVer == 0xFF) {
        char errLine[17];
        snprintf(errLine, sizeof(errLine), "CEK SPI (0x%02X)", rc522LastVer);
        printCenter("RFID ERROR!", 0, true);
        printCenter(String(errLine), 1, true);
        delay(1500);
    }
    lastRfidCheckMs  = millis();
    lastRfidReinitMs = millis();

    // Inisialisasi Watchdog Timer sebelum koneksi jaringan
    #if ESP_ARDUINO_VERSION >= ESP_ARDUINO_VERSION_VAL(3, 0, 0)
        esp_task_wdt_config_t wdt_config = {
            .timeout_ms = WDT_TIMEOUT_SECONDS * 1000,
            .idle_core_mask = 0,
            .trigger_panic = true
        };
        esp_task_wdt_init(&wdt_config);
        esp_task_wdt_add(NULL);
    #else
        esp_task_wdt_init(WDT_TIMEOUT_SECONDS, true);
        esp_task_wdt_add(NULL);
    #endif
    wdtInitialized = true;

    // Inisialisasi WiFi, OTA WiFi, & MQTT
    offlineSinceMs = millis();
    connectWiFi(true);
    setupOTA();
    mqttClient.setBufferSize(512);
    mqttClient.setSocketTimeout(2);
    mqttClient.setKeepAlive(25);
    mqttClient.setServer(MQTT_SERVER, MQTT_PORT);
    mqttClient.setCallback(mqttCallback);
    reconnectMQTT(true);

    lastMqttInboundMs = millis();
    Serial.println("Sistem Siap! Mode Fast Continuous Tap, Anti-Idle-Hang & OTA v3.2 Aktif.");
}

// ================= LOOP UTAMA ==================================
void loop() {
    safeWdtReset();
    updateBuzzer();

    unsigned long nowMs = millis();

    // Jaga koneksi WiFi & MQTT tetap prima (dengan proteksi auto-restart bila offline > 60 detik)
    if (WiFi.status() != WL_CONNECTED) {
        if (!connectWiFi(true)) {
            delay(50);
            return;
        }
    }
    if (!otaInitialized) {
        setupOTA();
    }
    ArduinoOTA.handle();

    if (!mqttClient.connected()) {
        if (!reconnectMQTT(false)) {
            delay(50);
            return;
        }
    }
    mqttClient.loop();

    // Deteksi Koneksi MQTT "Zombie" (Half-Open TCP setelah idle lama di router):
    // Daemon VPS mengirim keepalive sesi tiap 30s & membalas heartbeat; jika > 3 menit nol pesan masuk -> putus paksa!
    if ((unsigned long)(nowMs - lastMqttInboundMs) >= MQTT_INBOUND_STALE_MS) {
        Serial.println("[MQTT] Tidak ada paket masuk > 3 menit (kemungkinan zombie TCP). Reconnect paksa...");
        lastMqttInboundMs = nowMs;
        mqttClient.disconnect();
        espClient.stop();
        reconnectMQTT(false);
        return;
    }

    // 1. Tampilkan Hasil Tap Kartu (segera tanpa memblokir siswa berikutnya!)
    if (pendingDisplayResult) {
        pendingDisplayResult = false;
        printCenter(respNama, 0);
        printCenter(respStatus, 1);

        if (respStatus.equalsIgnoreCase("BERHASIL ABSEN") ||
            respStatus.equalsIgnoreCase("HADIR MASUK") ||
            respStatus.equalsIgnoreCase("HADIR PULANG")) {
            beepSuccessAsync();
        } else if (respStatus.equalsIgnoreCase("SUDAH ABSEN")) {
            beepDuplicateAsync();
        } else {
            beepWarningAsync();
        }

        showingResult = true;
        lcdResetAtMs = nowMs + RESULT_DISPLAY_MS;
    }

    // 2. Tampilkan layar "MEMPROSES..." HANYA jika server belum membalas > 450ms
    if (waitingResponse && !processingHintShown && (unsigned long)(nowMs - tapSentAtMs) >= PROCESSING_HINT_DELAY_MS) {
        processingHintShown = true;
        printCenter("MEMPROSES...", 0);
        printCenter("MOHON TUNGGU", 1);
    }

    // 3. Refresh Layar Standby jika Sesi Berubah atau masa grace sinkron awal selesai
    if (!showingResult && !waitingResponse) {
        if (pendingLcdRefresh) {
            pendingLcdRefresh = false;
            showStandbyScreen();
        } else if (!receivedSessionMsg && !hasActiveSesi && (long)(nowMs - sessionSyncDeadlineMs) >= 0) {
            receivedSessionMsg = true; // Tampilkan status akhir jika belum ada balasan
            showStandbyScreen();
        }
    }

    // 4. Timeout Proteksi Tap (2,5 detik)
    if (waitingResponse && (unsigned long)(nowMs - tapSentAtMs) >= RESPONSE_TIMEOUT_MS) {
        waitingResponse = false;
        processingHintShown = false;
        beepWarningAsync();
        printCenter("SERVER TIMEOUT", 0);
        printCenter("COBA LAGI", 1);
        showingResult = true;
        lcdResetAtMs = nowMs + 1500;
    }

    // 5. Kembalikan LCD ke standby bila durasi tampilan hasil sudah habis & tidak ada tap baru
    if (showingResult && !waitingResponse && (long)(nowMs - lcdResetAtMs) >= 0) {
        showStandbyScreen();
    }

    // 6. Heartbeat & Auto-Sync Sesi:
    //    - Setiap 15 detik bila belum ada sesi aktif (agar cepat pulih otomatis)
    //    - Setiap 45 detik bila sesi sudah aktif (menjaga NAT router & MQTT selalu hidup)
    unsigned long hbInterval = hasActiveSesi ? 45000UL : 15000UL;
    if ((unsigned long)(nowMs - lastHeartbeatMs) >= hbInterval) {
        lastHeartbeatMs = nowMs;
        publishHeartbeat(hasActiveSesi ? "ping" : "sync_sesi");
    }

    // 7. Pemeliharaan Kesehatan Modul RFID RC522 saat Idle:
    //    a) Deep check 5 register kritis setiap 10 detik
    //    b) Preventive soft re-init setiap 3 menit tanpa tap (mencegah hang PLL/AFE RC522!)
    //    c) Proteksi heap / auto-reboot terjadwal 24 jam saat benar-benar idle
    if (!waitingResponse && !showingResult) {
        if ((unsigned long)(nowMs - lastRfidCheckMs) >= RFID_HEALTH_CHECK_MS) {
            lastRfidCheckMs = nowMs;
            checkAndRecoverRC522();
        }

        if ((unsigned long)(nowMs - lastRfidReinitMs) >= RFID_PREVENTIVE_REINIT_MS &&
            (lastTapAtMs == 0 || (unsigned long)(nowMs - lastTapAtMs) >= 10000UL)) {
            softRefreshRC522();
        }

        bool longIdle = (lastTapAtMs == 0 || (unsigned long)(nowMs - lastTapAtMs) >= 60000UL);
        if (longIdle && !buzzerActive) {
            if (ESP.getFreeHeap() < MIN_FREE_HEAP_BYTES) {
                Serial.println("[HEALTH] Free heap rendah saat idle. Restart bersih...");
                ESP.restart();
            }
            if (nowMs >= PREVENTIVE_REBOOT_MS) {
                Serial.println("[HEALTH] Auto-reboot preventif 24 jam saat idle...");
                ESP.restart();
            }
        }
    }

    // 8. DETEKSI TAP KARTU RFID SECARA KONTINU (Polling teratur tiap 40ms -> 25 scan/detik)
    //    Catatan: `showingResult` sengaja TIDAK memblokir pembacaan kartu!
    if ((unsigned long)(nowMs - lastRfidPollMs) < RFID_POLL_INTERVAL_MS) {
        delay(1); // Beri jeda 1ms agar FreeRTOS & task WiFi tidak starved
        return;
    }
    lastRfidPollMs = nowMs;

    if (!rfid.PICC_IsNewCardPresent()) {
        return;
    }

    if (!rfid.PICC_ReadCardSerial()) {
        // Baca parsial gagal: hentikan crypto & hitung kegagalan beruntun untuk auto-recovery
        rfid.PCD_StopCrypto1();
        consecutiveReadFailCount++;
        if (consecutiveReadFailCount >= RFID_MAX_READ_FAILS) {
            fullResetRC522("gagal ReadCardSerial 5x berturut-turut");
        }
        return;
    }
    consecutiveReadFailCount = 0;

    // Baca UID format HEX 8-digit
    String uidHex = "";
    uidHex.reserve(16);
    for (byte i = 0; i < rfid.uid.size; i++) {
        if (rfid.uid.uidByte[i] < 0x10) uidHex += "0";
        uidHex += String(rfid.uid.uidByte[i], HEX);
    }
    uidHex.toUpperCase();

    // Hentikan komunikasi kartu segera agar pembaca siap untuk kartu berikutnya
    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();

    // Proteksi Anti-Double-Tap KHUSUS UNTUK KARTU YANG SAMA (kartu siswa lain tetap langsung masuk!)
    if (uidHex == lastTappedUid && (unsigned long)(nowMs - lastTapAtMs) < SAME_CARD_COOLDOWN_MS) {
        return;
    }

    // Jika tap kartu lain masih in-flight < 200ms, tunggu sekejap agar tidak tabrakan
    if (waitingResponse && (unsigned long)(nowMs - tapSentAtMs) < PREEMPT_INFLIGHT_MS) {
        return;
    }

    // Hitung Format Desimal 32-bit (normal & byte-reversed)
    uint32_t uidDec32 = 0;
    uint32_t uidDec32Rev = 0;
    String uidHexRev = "";
    if (rfid.uid.size >= 4) {
        uidDec32 = ((uint32_t)rfid.uid.uidByte[0] << 24) |
                   ((uint32_t)rfid.uid.uidByte[1] << 16) |
                   ((uint32_t)rfid.uid.uidByte[2] << 8)  |
                   ((uint32_t)rfid.uid.uidByte[3]);

        uidDec32Rev = ((uint32_t)rfid.uid.uidByte[3] << 24) |
                      ((uint32_t)rfid.uid.uidByte[2] << 16) |
                      ((uint32_t)rfid.uid.uidByte[1] << 8)  |
                      ((uint32_t)rfid.uid.uidByte[0]);

        uidHexRev.reserve(16);
        for (int i = (int)rfid.uid.size - 1; i >= 0; i--) {
            if (rfid.uid.uidByte[i] < 0x10) uidHexRev += "0";
            uidHexRev += String(rfid.uid.uidByte[i], HEX);
        }
        uidHexRev.toUpperCase();
    }

    char dec32Padded[16];
    snprintf(dec32Padded, sizeof(dec32Padded), "%010lu", (unsigned long)uidDec32);
    char dec32RevPadded[16];
    snprintf(dec32RevPadded, sizeof(dec32RevPadded), "%010lu", (unsigned long)uidDec32Rev);

    currentTapSeq++;
    lastTappedUid       = uidHex;
    lastTapAtMs         = nowMs;
    waitingResponse     = true;
    processingHintShown = false;
    showingResult       = false;
    tapSentAtMs         = nowMs;

    // KIRIM PAYLOAD MQTT TERLEBIH DAHULU (latensi minimum!)
    StaticJsonDocument<384> doc;
    doc["device_id"]        = activeDeviceId;
    doc["serial"]           = activeDeviceId;
    doc["tap_seq"]          = currentTapSeq;
    doc["uid"]              = uidHex;
    doc["rfid_uid"]         = String(uidDec32);
    doc["rfid_uid_pad"]     = String(dec32Padded);
    doc["uid_rev"]          = uidHexRev;
    doc["rfid_uid_rev"]     = String(uidDec32Rev);
    doc["rfid_uid_rev_pad"] = String(dec32RevPadded);
    doc["ip"]               = WiFi.localIP().toString();

    char payload[384];
    serializeJson(doc, payload, sizeof(payload));
    bool published = mqttClient.publish(TOPIC_TAP, payload);

    // Jika socket ternyata baru saja putus diam-diam, reconnect instan & coba kirim ulang 1x
    if (!published) {
        Serial.println("[MQTT] Gagal publish tap! Mencoba reconnect & kirim ulang...");
        mqttClient.disconnect();
        espClient.stop();
        if (reconnectMQTT(false)) {
            published = mqttClient.publish(TOPIC_TAP, payload);
            if (published) {
                // Pulihkan state menunggu respon karena reconnectMQTT memanggil showStandbyScreen
                waitingResponse     = true;
                processingHintShown = false;
                showingResult       = false;
                tapSentAtMs         = millis();
            }
        }
    }

    if (!published) {
        waitingResponse = false;
        processingHintShown = false;
        beepWarningAsync();
        printCenter("KONEKSI PUTUS", 0);
        printCenter("COBA TAP LAGI", 1);
        showingResult = true;
        lcdResetAtMs = millis() + 2000;
        return;
    }

    // Buzzer tap non-blocking (0ms delay!)
    beepTapAsync();

    Serial.println("[TAP #" + String(currentTapSeq) + "] HEX:" + uidHex + " | DEC:" + String(uidDec32) + " | Dev:" + activeDeviceId);
}
