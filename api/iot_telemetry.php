<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'ERR_METHOD';
    exit;
}

$input        = get_request_data();
$serialNumber = $conn->real_escape_string(trim($input['serial_number'] ?? ''));
$apiKey       = $conn->real_escape_string(trim($input['api_key'] ?? ''));
$suhuRaw      = $input['suhu'] ?? null;
$lembapRaw    = $input['kelembapan'] ?? null;

if ($serialNumber === '' || $apiKey === '' || !is_numeric($suhuRaw) || !is_numeric($lembapRaw)) {
    http_response_code(400);
    echo 'ERR_PARAMS';
    exit;
}

$suhu       = round((float) $suhuRaw, 1);
$kelembapan = round((float) $lembapRaw, 1);
$ipAddress  = $conn->real_escape_string($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

$device = $conn->query("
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
    WHERE p.serial_number = '$serialNumber'
      AND p.api_key = '$apiKey'
    LIMIT 1
")->fetch_assoc();

if (!$device) {
    http_response_code(401);
    echo 'ERR_AUTH';
    exit;
}

$idPerangkat = (int) $device['id_perangkat'];

$conn->query("
    UPDATE perangkat_iot
    SET status_koneksi = 'online', ip_address = '$ipAddress', ping_terakhir = NOW()
    WHERE id_perangkat = $idPerangkat
");

// Simpan baris baru tiap 60 detik; jika < 60 detik perbarui baris terbaru agar angka real-time tetap ter-update
$lastRow = $conn->query("
    SELECT id_log, TIMESTAMPDIFF(SECOND, waktu_catat, NOW()) AS selisih_detik
    FROM log_sensor
    WHERE id_perangkat = $idPerangkat
    ORDER BY id_log DESC
    LIMIT 1
")->fetch_assoc();

if (!$lastRow || (int) $lastRow['selisih_detik'] >= 60) {
    $conn->query("INSERT INTO log_sensor (id_perangkat, suhu, kelembapan) VALUES ($idPerangkat, $suhu, $kelembapan)");
} else {
    $lastIdLog = (int) $lastRow['id_log'];
    $conn->query("UPDATE log_sensor SET suhu = $suhu, kelembapan = $kelembapan, waktu_catat = NOW() WHERE id_log = $lastIdLog");
}

$resAct = $conn->query("SELECT id_aktuator, jenis, status FROM aktuator WHERE id_perangkat = $idPerangkat");
$actuators = [];
while ($row = $resAct->fetch_assoc()) {
    $actuators[$row['jenis']] = $row;
}

$modeSistem = $device['mode_sistem'] ?? 'otomatis';
$suhuMin    = (float) ($device['suhu_min'] ?? 24.0);
$suhuMax    = (float) ($device['suhu_max'] ?? 28.0);
$lembabMin  = (float) ($device['lembab_min'] ?? 80.0);
$lembabMax  = (float) ($device['lembab_max'] ?? 90.0);

// Cooldown 5 menit per jenis peringatan agar notifikasi tidak banjir
function create_alert_if_needed(mysqli $conn, int $idPerangkat, string $jenis, string $pesan): void
{
    $jenisEsc = $conn->real_escape_string($jenis);
    $pesanEsc = $conn->real_escape_string($pesan);

    $exists = $conn->query("
        SELECT id_notifikasi
        FROM notifikasi_peringatan
        WHERE id_perangkat = $idPerangkat
          AND jenis_peringatan = '$jenisEsc'
          AND TIMESTAMPDIFF(SECOND, waktu_notif, NOW()) < 300
        LIMIT 1
    ")->num_rows > 0;

    if (!$exists) {
        $conn->query("
            INSERT INTO notifikasi_peringatan (id_perangkat, jenis_peringatan, pesan, status_baca)
            VALUES ($idPerangkat, '$jenisEsc', '$pesanEsc', 'belum')
        ");
    }
}

if ($modeSistem === 'otomatis') {
    $targetMist  = ($kelembapan < $lembabMin || $suhu > $suhuMax) ? 'ON' : 'OFF';
    $targetKipas = ($suhu > $suhuMax || $kelembapan > $lembabMax) ? 'ON' : 'OFF';

    foreach (['mist' => $targetMist, 'kipas' => $targetKipas] as $jenis => $newStatus) {
        if (isset($actuators[$jenis]) && $actuators[$jenis]['status'] !== $newStatus) {
            $idAct = (int) $actuators[$jenis]['id_aktuator'];
            $conn->query("UPDATE aktuator SET status = '$newStatus' WHERE id_aktuator = $idAct");
            $conn->query("INSERT INTO log_aktivitas_aktuator (id_aktuator, id_user, aksi, pemicu) VALUES ($idAct, NULL, '$newStatus', 'otomatis')");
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
