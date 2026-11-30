<?php
// Endpoint khusus ESP32 (POST setiap 3 detik, balas teks polos "mist,kipas")
require_once __DIR__ . '/../config/database.php';

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'ERR_METHOD';
    exit;
}

$input        = get_request_data();
$serialNumber = trim($input['serial_number'] ?? '');
$apiKey       = trim($input['api_key'] ?? '');
$suhuRaw      = $input['suhu'] ?? null;
$lembapRaw    = $input['kelembapan'] ?? null;

if ($serialNumber === '' || $apiKey === '' || !is_numeric($suhuRaw) || !is_numeric($lembapRaw)) {
    http_response_code(400);
    echo 'ERR_PARAMS';
    exit;
}

$suhu       = round((float) $suhuRaw, 1);
$kelembapan = round((float) $lembapRaw, 1);
$ipAddress  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Cek kecocokan serial_number dan api_key perangkat
$sqlDev = "
    SELECT
        p.id_perangkat,
        p.id_ruang,
        r.nama_ruang,
        k.mode_sistem,
        k.suhu_min,
        k.suhu_max,
        k.lembab_min,
        k.lembab_max
    FROM perangkat_iot p
    INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
    LEFT JOIN konfigurasi_iklim k ON k.id_ruang = r.id_ruang
    WHERE p.serial_number = ?
      AND p.api_key = ?
    LIMIT 1
";
$stmt = $conn->prepare($sqlDev);
$stmt->bind_param('ss', $serialNumber, $apiKey);
$stmt->execute();
$device = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$device) {
    http_response_code(401);
    echo 'ERR_AUTH';
    exit;
}

$idPerangkat = (int) $device['id_perangkat'];

// Update status perangkat jadi online & catat waktu ping terbaru
$stmtPing = $conn->prepare("UPDATE perangkat_iot SET status_koneksi = 'online', ip_address = ?, ping_terakhir = NOW() WHERE id_perangkat = ?");
$stmtPing->bind_param('si', $ipAddress, $idPerangkat);
$stmtPing->execute();
$stmtPing->close();

// Simpan log sensor tiap 60 detik sekali supaya database tidak cepat penuh
$sqlLast = "
    SELECT TIMESTAMPDIFF(SECOND, waktu_catat, NOW()) AS selisih_detik
    FROM log_sensor
    WHERE id_perangkat = ?
    ORDER BY id_log DESC
    LIMIT 1
";
$stmtLast = $conn->prepare($sqlLast);
$stmtLast->bind_param('i', $idPerangkat);
$stmtLast->execute();
$lastRow = $stmtLast->get_result()->fetch_assoc();
$stmtLast->close();

if (!$lastRow || (int) $lastRow['selisih_detik'] >= 60) {
    $stmtIns = $conn->prepare("INSERT INTO log_sensor (id_perangkat, suhu, kelembapan) VALUES (?, ?, ?)");
    $stmtIns->bind_param('idd', $idPerangkat, $suhu, $kelembapan);
    $stmtIns->execute();
    $stmtIns->close();
}

// Ambil status aktuator mist & kipas saat ini
$stmtAct = $conn->prepare("SELECT id_aktuator, jenis, status FROM aktuator WHERE id_perangkat = ?");
$stmtAct->bind_param('i', $idPerangkat);
$stmtAct->execute();
$resAct = $stmtAct->get_result();
$actuators = [];
while ($row = $resAct->fetch_assoc()) {
    $actuators[$row['jenis']] = $row;
}
$stmtAct->close();

$modeSistem = $device['mode_sistem'] ?? 'otomatis';
$suhuMin    = (float) ($device['suhu_min'] ?? 24.0);
$suhuMax    = (float) ($device['suhu_max'] ?? 28.0);
$lembabMin  = (float) ($device['lembab_min'] ?? 80.0);
$lembabMax  = (float) ($device['lembab_max'] ?? 90.0);

// Buat notifikasi peringatan dengan jeda anti-spam 5 menit (300 detik)
function create_alert_if_needed(mysqli $conn, int $idPerangkat, string $jenis, string $pesan): void
{
    $sqlChk = "
        SELECT id_notifikasi
        FROM notifikasi_peringatan
        WHERE id_perangkat = ?
          AND jenis_peringatan = ?
          AND TIMESTAMPDIFF(SECOND, waktu_notif, NOW()) < 300
        LIMIT 1
    ";
    $stmtChk = $conn->prepare($sqlChk);
    $stmtChk->bind_param('is', $idPerangkat, $jenis);
    $stmtChk->execute();
    $exists = $stmtChk->get_result()->num_rows > 0;
    $stmtChk->close();

    if (!$exists) {
        $stmtN = $conn->prepare("INSERT INTO notifikasi_peringatan (id_perangkat, jenis_peringatan, pesan, status_baca) VALUES (?, ?, ?, 'belum')");
        $stmtN->bind_param('iss', $idPerangkat, $jenis, $pesan);
        $stmtN->execute();
        $stmtN->close();
    }
}

// Evaluasi otomasi jika mode sistem diset otomatis
if ($modeSistem === 'otomatis') {
    $targetMist  = ($kelembapan < $lembabMin || $suhu > $suhuMax) ? 'ON' : 'OFF';
    $targetKipas = ($suhu > $suhuMax || $kelembapan > $lembabMax) ? 'ON' : 'OFF';

    foreach (['mist' => $targetMist, 'kipas' => $targetKipas] as $jenis => $newStatus) {
        if (isset($actuators[$jenis]) && $actuators[$jenis]['status'] !== $newStatus) {
            $idAct = (int) $actuators[$jenis]['id_aktuator'];

            $stmtUpd = $conn->prepare("UPDATE aktuator SET status = ? WHERE id_aktuator = ?");
            $stmtUpd->bind_param('si', $newStatus, $idAct);
            $stmtUpd->execute();
            $stmtUpd->close();

            $stmtLog = $conn->prepare("INSERT INTO log_aktivitas_aktuator (id_aktuator, id_user, aksi, pemicu) VALUES (?, NULL, ?, 'otomatis')");
            $stmtLog->bind_param('is', $idAct, $newStatus);
            $stmtLog->execute();
            $stmtLog->close();

            $actuators[$jenis]['status'] = $newStatus;
        }
    }

    $namaRuang = $device['nama_ruang'];
    if ($suhu > $suhuMax) {
        create_alert_if_needed($conn, $idPerangkat, 'suhu_tinggi', "Suhu {$namaRuang} mencapai {$suhu}°C (di atas batas {$suhuMax}°C). Pengabut & kipas diaktifkan otomatis.");
    } elseif ($suhu < $suhuMin) {
        create_alert_if_needed($conn, $idPerangkat, 'suhu_rendah', "Suhu {$namaRuang} turun ke {$suhu}°C (di bawah batas {$suhuMin}°C).");
    }

    if ($kelembapan < $lembabMin) {
        create_alert_if_needed($conn, $idPerangkat, 'lembab_rendah', "Kelembapan {$namaRuang} turun ke {$kelembapan}% (di bawah batas {$lembabMin}%). Pengabut diaktifkan otomatis.");
    } elseif ($kelembapan > $lembabMax) {
        create_alert_if_needed($conn, $idPerangkat, 'lembab_tinggi', "Kelembapan {$namaRuang} naik ke {$kelembapan}% (di atas batas {$lembabMax}%). Kipas sirkulasi diaktifkan otomatis.");
    }
}

$mistBit  = (isset($actuators['mist']) && $actuators['mist']['status'] === 'ON') ? 1 : 0;
$kipasBit = (isset($actuators['kipas']) && $actuators['kipas']['status'] === 'ON') ? 1 : 0;

echo "{$mistBit},{$kipasBit}";
