<?php
// Polling data dashboard real-time (Admin & Petani)
require_once __DIR__ . '/../config/session_guard.php';

run_heartbeat_watchdog($conn);

$method   = $_SERVER['REQUEST_METHOD'];
$role     = $_SESSION['role'];
$idTenant = (int) $_SESSION['id_tenant'];

// Tandai semua notifikasi milik tenant sebagai sudah dibaca
if ($method === 'POST') {
    $input  = get_request_data();
    $action = $input['action'] ?? '';
    if ($action === 'mark_notif_read') {
        $sql = "
            UPDATE notifikasi_peringatan n
            INNER JOIN perangkat_iot p ON p.id_perangkat = n.id_perangkat
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            SET n.status_baca = 'sudah'
            WHERE r.id_tenant = ?
              AND n.status_baca = 'belum'
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $idTenant);
        $stmt->execute();
        $stmt->close();
        json_response('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
    json_response('error', 'Aksi tidak dikenal.', null, 400);
}

// Data Dashboard Admin
if ($role === 'admin') {
    $sqlMitra = "SELECT COUNT(*) AS total FROM tenants WHERE status_akun = 'aktif' AND id_tenant != 1";
    $mitraAktif = (int) $conn->query($sqlMitra)->fetch_assoc()['total'];

    $sqlPending = "SELECT COUNT(*) AS total FROM langganan_tenant WHERE status_bayar = 'menunggu'";
    $menungguAcc = (int) $conn->query($sqlPending)->fetch_assoc()['total'];

    $sqlPendapatan = "
        SELECT COALESCE(SUM(total_bayar), 0) AS total
        FROM langganan_tenant
        WHERE status_bayar = 'lunas'
          AND MONTH(tgl_mulai) = MONTH(CURDATE())
          AND YEAR(tgl_mulai) = YEAR(CURDATE())
    ";
    $pendapatan = (int) $conn->query($sqlPendapatan)->fetch_assoc()['total'];

    $espOnline  = (int) $conn->query("SELECT COUNT(*) AS total FROM perangkat_iot WHERE status_koneksi = 'online'")->fetch_assoc()['total'];
    $espOffline = (int) $conn->query("SELECT COUNT(*) AS total FROM perangkat_iot WHERE status_koneksi = 'offline'")->fetch_assoc()['total'];

    $sqlAntrean = "
        SELECT
            l.id_langganan,
            l.kode_invoice,
            l.total_bayar,
            l.bukti_transfer,
            l.status_bayar,
            l.tgl_mulai,
            t.id_tenant,
            t.nama_usaha,
            t.alamat_kebun,
            t.status_akun,
            u.nama_lengkap,
            u.username,
            u.no_hp,
            p.nama_paket,
            p.maks_ruang,
            p.maks_perangkat
        FROM langganan_tenant l
        INNER JOIN tenants t ON t.id_tenant = l.id_tenant
        INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
        LEFT JOIN users u ON u.id_tenant = t.id_tenant AND u.role = 'petani'
        WHERE l.status_bayar = 'menunggu'
        ORDER BY l.id_langganan DESC
        LIMIT 10
    ";
    $antrean = $conn->query($sqlAntrean)->fetch_all(MYSQLI_ASSOC);

    $sqlEsp = "
        SELECT
            p.id_perangkat,
            p.serial_number,
            p.api_key,
            p.ip_address,
            p.status_koneksi,
            p.ping_terakhir,
            TIMESTAMPDIFF(SECOND, p.ping_terakhir, NOW()) AS selisih_detik_ping,
            r.id_ruang,
            r.nama_ruang,
            t.id_tenant,
            t.nama_usaha
        FROM perangkat_iot p
        INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
        INNER JOIN tenants t ON t.id_tenant = r.id_tenant
        ORDER BY FIELD(p.status_koneksi, 'offline', 'online'), p.ping_terakhir DESC
        LIMIT 20
    ";
    $perangkat = $conn->query($sqlEsp)->fetch_all(MYSQLI_ASSOC);

    json_response('success', 'Data Dashboard Admin berhasil dimuat.', [
        'role' => 'admin',
        'kpi'  => [
            'mitra_aktif'          => $mitraAktif,
            'menunggu_verifikasi'  => $menungguAcc,
            'pendapatan_bulan_ini' => $pendapatan,
            'esp32_online'         => $espOnline,
            'esp32_offline'        => $espOffline
        ],
        'antrean_aktivasi' => $antrean,
        'perangkat_iot'    => $perangkat
    ]);
}

// Data Dashboard Petani (terisolasi per id_tenant)
$filterRuang = (int) ($_GET['id_ruang'] ?? 0);

$sqlRuang = "
    SELECT
        r.id_ruang,
        r.nama_ruang,
        r.kapasitas_baglog,
        r.luas_m2,
        k.mode_sistem,
        k.suhu_min,
        k.suhu_max,
        k.lembab_min,
        k.lembab_max
    FROM ruang_budidaya r
    LEFT JOIN konfigurasi_iklim k ON k.id_ruang = r.id_ruang
    WHERE r.id_tenant = ?
    ORDER BY r.id_ruang ASC
";
$stmtR = $conn->prepare($sqlRuang);
$stmtR->bind_param('i', $idTenant);
$stmtR->execute();
$ruangList = $stmtR->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtR->close();

$activeRuang = null;
foreach ($ruangList as $r) {
    if ($filterRuang > 0 && (int) $r['id_ruang'] === $filterRuang) {
        $activeRuang = $r;
        break;
    }
}
if (!$activeRuang && count($ruangList) > 0) {
    $activeRuang = $ruangList[0];
}
$activeRuangId = $activeRuang ? (int) $activeRuang['id_ruang'] : 0;

$latestSensor = ['suhu' => 0.0, 'kelembapan' => 0.0, 'waktu_catat' => null];
$sensorSeries = [];
$actuators    = ['mist' => null, 'kipas' => null];
$deviceInfo   = null;

if ($activeRuangId > 0) {
    $sqlDev = "
        SELECT
            id_perangkat,
            serial_number,
            status_koneksi,
            ip_address,
            ping_terakhir,
            TIMESTAMPDIFF(SECOND, ping_terakhir, NOW()) AS selisih_detik_ping
        FROM perangkat_iot
        WHERE id_ruang = ?
        ORDER BY id_perangkat ASC
        LIMIT 1
    ";
    $stmtDev = $conn->prepare($sqlDev);
    $stmtDev->bind_param('i', $activeRuangId);
    $stmtDev->execute();
    $deviceInfo = $stmtDev->get_result()->fetch_assoc();
    $stmtDev->close();

    if ($deviceInfo) {
        $idDev = (int) $deviceInfo['id_perangkat'];

        $sqlSensor = "
            SELECT
                suhu,
                kelembapan,
                DATE_FORMAT(waktu_catat, '%H:%i') AS jam,
                waktu_catat
            FROM log_sensor
            WHERE id_perangkat = ?
            ORDER BY id_log DESC
            LIMIT 24
        ";
        $stmtS = $conn->prepare($sqlSensor);
        $stmtS->bind_param('i', $idDev);
        $stmtS->execute();
        $rows = array_reverse($stmtS->get_result()->fetch_all(MYSQLI_ASSOC));
        $stmtS->close();

        $sensorSeries = $rows;
        if (count($rows) > 0) {
            $latestSensor = end($rows);
        }

        $stmtA = $conn->prepare("SELECT id_aktuator, nama_aktuator, jenis, status FROM aktuator WHERE id_perangkat = ?");
        $stmtA->bind_param('i', $idDev);
        $stmtA->execute();
        $resA = $stmtA->get_result();
        while ($a = $resA->fetch_assoc()) {
            $actuators[$a['jenis']] = $a;
        }
        $stmtA->close();
    }
}

// Data kloter baglog dan hitung sisa hari menuju afkir
$sqlBaglog = "
    SELECT
        b.id_batch,
        b.kode_batch,
        b.jumlah_baglog,
        b.tanggal_masuk,
        b.estimasi_akhir,
        b.status_batch,
        r.nama_ruang,
        DATEDIFF(b.estimasi_akhir, CURDATE()) AS sisa_hari,
        DATEDIFF(CURDATE(), b.tanggal_masuk) AS umur_hari,
        DATEDIFF(b.estimasi_akhir, b.tanggal_masuk) AS total_hari
    FROM batch_baglog b
    INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
    WHERE r.id_tenant = ?
    ORDER BY b.estimasi_akhir ASC
";
$stmtBag = $conn->prepare($sqlBaglog);
$stmtBag->bind_param('i', $idTenant);
$stmtBag->execute();
$baglogRows = $stmtBag->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtBag->close();

$baglogProduktif = 0;
$h7Count = 0;
foreach ($baglogRows as &$b) {
    if ($b['status_batch'] === 'produktif') {
        $baglogProduktif += (int) $b['jumlah_baglog'];
    }
    $isH7 = ($b['status_batch'] !== 'afkir' && (int) $b['sisa_hari'] <= 7);
    $b['is_h7_warning'] = $isH7;
    if ($isH7) {
        $h7Count++;
    }
    $totalHari = max(1, (int) $b['total_hari']);
    $b['progress_pct'] = min(100, max(0, round(((int) $b['umur_hari'] / $totalHari) * 100)));
}
unset($b);

// Rekap panen bulan ini per grade (A, B, C)
$sqlPanen = "
    SELECT
        p.grade_kualitas,
        COALESCE(SUM(p.berat_bersih_kg), 0) AS total_kg
    FROM riwayat_panen p
    INNER JOIN batch_baglog b ON b.id_batch = p.id_batch
    INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
    WHERE r.id_tenant = ?
      AND MONTH(p.tanggal_panen) = MONTH(CURDATE())
      AND YEAR(p.tanggal_panen) = YEAR(CURDATE())
    GROUP BY p.grade_kualitas
";
$stmtPan = $conn->prepare($sqlPanen);
$stmtPan->bind_param('i', $idTenant);
$stmtPan->execute();
$resPan = $stmtPan->get_result();
$grades = ['A' => 0.0, 'B' => 0.0, 'C' => 0.0];
while ($g = $resPan->fetch_assoc()) {
    $grades[$g['grade_kualitas']] = (float) $g['total_kg'];
}
$stmtPan->close();

$totalPanen = round($grades['A'] + $grades['B'] + $grades['C'], 2);
$gradeAPct  = $totalPanen > 0 ? round(($grades['A'] / $totalPanen) * 100) : 0;
$gradeBPct  = $totalPanen > 0 ? round(($grades['B'] / $totalPanen) * 100) : 0;
$gradeCPct  = $totalPanen > 0 ? max(0, 100 - $gradeAPct - $gradeBPct) : 0;
$bePct      = $baglogProduktif > 0 ? round(($totalPanen / ($baglogProduktif * 0.25)) * 100, 1) : 0.0;

// Aktivitas nyala aktuator 7 hari terakhir
$dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
$dayCounts = [0, 0, 0, 0, 0, 0, 0];
$sqlActBar = "
    SELECT
        DAYOFWEEK(l.waktu_aksi) AS hari_ke,
        COUNT(*) AS jumlah_nyala
    FROM log_aktivitas_aktuator l
    INNER JOIN aktuator a ON a.id_aktuator = l.id_aktuator
    INNER JOIN perangkat_iot p ON p.id_perangkat = a.id_perangkat
    INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
    WHERE r.id_tenant = ?
      AND l.aksi = 'ON'
      AND l.waktu_aksi >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DAYOFWEEK(l.waktu_aksi)
";
$stmtActBar = $conn->prepare($sqlActBar);
$stmtActBar->bind_param('i', $idTenant);
$stmtActBar->execute();
$resBar = $stmtActBar->get_result();
while ($rb = $resBar->fetch_assoc()) {
    $idx = ((int) $rb['hari_ke']) - 1;
    if ($idx >= 0 && $idx < 7) {
        $dayCounts[$idx] = round(((int) $rb['jumlah_nyala']) * 0.4, 1);
    }
}
$stmtActBar->close();

// Daftar notifikasi peringatan
$sqlNotif = "
    SELECT
        n.id_notifikasi,
        n.jenis_peringatan,
        n.pesan,
        n.status_baca,
        n.waktu_notif,
        r.nama_ruang
    FROM notifikasi_peringatan n
    INNER JOIN perangkat_iot p ON p.id_perangkat = n.id_perangkat
    INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
    WHERE r.id_tenant = ?
    ORDER BY n.id_notifikasi DESC
    LIMIT 10
";
$stmtNotif = $conn->prepare($sqlNotif);
$stmtNotif->bind_param('i', $idTenant);
$stmtNotif->execute();
$notifList = $stmtNotif->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtNotif->close();

$unreadCount = 0;
foreach ($notifList as $nf) {
    if ($nf['status_baca'] === 'belum') {
        $unreadCount++;
    }
}

json_response('success', 'Data Dashboard Petani berhasil dimuat.', [
    'role'         => 'petani',
    'ruang_list'   => $ruangList,
    'active_ruang' => $activeRuang,
    'device'       => $deviceInfo,
    'kpi'          => [
        'suhu'             => (float) $latestSensor['suhu'],
        'kelembapan'       => (float) $latestSensor['kelembapan'],
        'baglog_produktif' => $baglogProduktif,
        'h7_warning_count' => $h7Count,
        'panen_bulan_ini'  => $totalPanen,
        'be_pct'           => $bePct
    ],
    'sensor_series' => $sensorSeries,
    'actuators'     => $actuators,
    'actuator_bar'  => [
        'labels' => $dayLabels,
        'values' => $dayCounts
    ],
    'grade_stats'   => [
        'total_kg' => $totalPanen,
        'A_kg'     => round($grades['A'], 2),
        'B_kg'     => round($grades['B'], 2),
        'C_kg'     => round($grades['C'], 2),
        'A_pct'    => $gradeAPct,
        'B_pct'    => $gradeBPct,
        'C_pct'    => $gradeCPct
    ],
    'baglog_list'   => $baglogRows,
    'notifications' => [
        'unread_count' => $unreadCount,
        'items'        => $notifList
    ]
]);
