<?php
// Kelola perangkat ESP32: Admin bisa tambah/hapus, Petani bisa lihat & pindah ruang
require_once __DIR__ . '/../config/session_guard.php';

run_heartbeat_watchdog($conn);

$method   = $_SERVER['REQUEST_METHOD'];
$role     = $_SESSION['role'];
$idTenant = (int) $_SESSION['id_tenant'];

if ($method === 'GET') {
    if ($role === 'admin') {
        $sqlDev = "
            SELECT
                p.id_perangkat,
                p.id_ruang,
                p.serial_number,
                p.api_key,
                p.ip_address,
                p.status_koneksi,
                p.ping_terakhir,
                TIMESTAMPDIFF(SECOND, p.ping_terakhir, NOW()) AS selisih_detik_ping,
                r.nama_ruang,
                t.id_tenant,
                t.nama_usaha
            FROM perangkat_iot p
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            INNER JOIN tenants t ON t.id_tenant = r.id_tenant
            ORDER BY p.id_perangkat DESC
        ";
        $devices = $conn->query($sqlDev)->fetch_all(MYSQLI_ASSOC);

        // Ambil daftar ruang milik mitra aktif untuk pilihan saat provisioning
        $sqlRooms = "
            SELECT
                r.id_ruang,
                r.nama_ruang,
                t.id_tenant,
                t.nama_usaha
            FROM ruang_budidaya r
            INNER JOIN tenants t ON t.id_tenant = r.id_tenant
            WHERE t.status_akun = 'aktif'
            ORDER BY t.nama_usaha ASC, r.nama_ruang ASC
        ";
        $rooms = $conn->query($sqlRooms)->fetch_all(MYSQLI_ASSOC);

        // Hitung jumlah perangkat terpakai & batas kuota tiap mitra dengan query sederhana
        $quotaCache = [];
        foreach ($rooms as &$rm) {
            $tid = (int) $rm['id_tenant'];
            if (!isset($quotaCache[$tid])) {
                $stmtCnt = $conn->prepare("
                    SELECT COUNT(*) AS total
                    FROM perangkat_iot p
                    INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
                    WHERE r.id_tenant = ?
                ");
                $stmtCnt->bind_param('i', $tid);
                $stmtCnt->execute();
                $used = (int) $stmtCnt->get_result()->fetch_assoc()['total'];
                $stmtCnt->close();

                $q = get_tenant_active_quota($conn, $tid);
                $quotaCache[$tid] = [
                    'used' => $used,
                    'max'  => (int) ($q['maks_perangkat'] ?? 1)
                ];
            }
            $rm['used_devices']   = $quotaCache[$tid]['used'];
            $rm['maks_perangkat'] = $quotaCache[$tid]['max'];
        }
        unset($rm);

        json_response('success', 'Data perangkat global berhasil dimuat.', [
            'perangkat' => $devices,
            'rooms'     => $rooms
        ]);
    } else {
        $sqlDev = "
            SELECT
                p.id_perangkat,
                p.id_ruang,
                p.serial_number,
                p.api_key,
                p.ip_address,
                p.status_koneksi,
                p.ping_terakhir,
                TIMESTAMPDIFF(SECOND, p.ping_terakhir, NOW()) AS selisih_detik_ping,
                r.nama_ruang
            FROM perangkat_iot p
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            WHERE r.id_tenant = ?
            ORDER BY p.id_perangkat DESC
        ";
        $stmt = $conn->prepare($sqlDev);
        $stmt->bind_param('i', $idTenant);
        $stmt->execute();
        $devices = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $stmtR = $conn->prepare("SELECT id_ruang, nama_ruang FROM ruang_budidaya WHERE id_tenant = ? ORDER BY nama_ruang ASC");
        $stmtR->bind_param('i', $idTenant);
        $stmtR->execute();
        $rooms = $stmtR->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtR->close();

        json_response('success', 'Data perangkat kebun Anda berhasil dimuat.', [
            'perangkat' => $devices,
            'rooms'     => $rooms,
            'quota'     => [
                'used' => count($devices),
                'max'  => (int) ($ACTIVE_QUOTA['maks_perangkat'] ?? 1)
            ]
        ]);
    }
}

if ($method !== 'POST') {
    json_response('error', 'Metode HTTP tidak diizinkan.', null, 405);
}

$input  = get_request_data();
$action = $input['action'] ?? '';

switch ($action) {
    case 'tambah_perangkat':
        require_role('admin');

        $idRuang      = (int) ($input['id_ruang'] ?? 0);
        $serialNumber = strtoupper(trim($input['serial_number'] ?? ''));
        $apiKey       = trim($input['api_key'] ?? '');

        if ($idRuang <= 0 || $serialNumber === '') {
            json_response('error', 'Ruang tujuan dan Serial Number ESP32 wajib diisi.', null, 422);
        }
        if ($apiKey === '') {
            $apiKey = 'tk_live_' . bin2hex(random_bytes(16));
        }

        $stmtR = $conn->prepare("SELECT id_ruang, id_tenant, nama_ruang FROM ruang_budidaya WHERE id_ruang = ? LIMIT 1");
        $stmtR->bind_param('i', $idRuang);
        $stmtR->execute();
        $ruang = $stmtR->get_result()->fetch_assoc();
        $stmtR->close();

        if (!$ruang) {
            json_response('error', 'Ruang budidaya tidak ditemukan.', null, 404);
        }

        $targetTenantId = (int) $ruang['id_tenant'];
        $quota          = get_tenant_active_quota($conn, $targetTenantId);
        $maksPerangkat  = (int) ($quota['maks_perangkat'] ?? 1);

        $stmtCnt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM perangkat_iot p
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            WHERE r.id_tenant = ?
        ");
        $stmtCnt->bind_param('i', $targetTenantId);
        $stmtCnt->execute();
        $usedDevices = (int) $stmtCnt->get_result()->fetch_assoc()['total'];
        $stmtCnt->close();

        if ($usedDevices >= $maksPerangkat) {
            json_response('error', "Kuota perangkat mitra penuh ({$usedDevices}/{$maksPerangkat} unit). Upgrade paket terlebih dahulu.", null, 422);
        }

        $stmtDup = $conn->prepare("SELECT id_perangkat FROM perangkat_iot WHERE serial_number = ? LIMIT 1");
        $stmtDup->bind_param('s', $serialNumber);
        $stmtDup->execute();
        if ($stmtDup->get_result()->num_rows > 0) {
            $stmtDup->close();
            json_response('error', 'Serial Number ESP32 sudah terdaftar di sistem.', null, 409);
        }
        $stmtDup->close();

        $conn->begin_transaction();
        try {
            $sqlIns = "
                INSERT INTO perangkat_iot (id_ruang, serial_number, api_key, ip_address, status_koneksi, ping_terakhir)
                VALUES (?, ?, ?, '0.0.0.0', 'offline', NOW())
            ";
            $stmtP = $conn->prepare($sqlIns);
            $stmtP->bind_param('iss', $idRuang, $serialNumber, $apiKey);
            $stmtP->execute();
            $idPerangkat = (int) $conn->insert_id;
            $stmtP->close();

            // Tambahkan paket 2 aktuator bawaan (mist & kipas)
            $namaMist  = 'Pengabut Embun - ' . $ruang['nama_ruang'];
            $namaKipas = 'Kipas Sirkulasi - ' . $ruang['nama_ruang'];

            $stmtA = $conn->prepare("INSERT INTO aktuator (id_perangkat, nama_aktuator, jenis, status) VALUES (?, ?, ?, 'OFF')");
            $jenisMist = 'mist';
            $stmtA->bind_param('iss', $idPerangkat, $namaMist, $jenisMist);
            $stmtA->execute();

            $jenisKipas = 'kipas';
            $stmtA->bind_param('iss', $idPerangkat, $namaKipas, $jenisKipas);
            $stmtA->execute();
            $stmtA->close();

            $conn->commit();
            json_response('success', "Perangkat {$serialNumber} dan paket aktuator bawaan berhasil didaftarkan!", [
                'id_perangkat'  => $idPerangkat,
                'serial_number' => $serialNumber,
                'api_key'       => $apiKey
            ], 201);
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal mendaftarkan perangkat: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'hapus_perangkat':
        require_role('admin');
        $idPerangkat = (int) ($input['id_perangkat'] ?? 0);
        if ($idPerangkat <= 0) {
            json_response('error', 'ID perangkat tidak valid.', null, 422);
        }
        $stmt = $conn->prepare("DELETE FROM perangkat_iot WHERE id_perangkat = ?");
        $stmt->bind_param('i', $idPerangkat);
        $stmt->execute();
        $stmt->close();
        json_response('success', 'Perangkat ESP32 berhasil dihapus.');
        break;

    case 'pindah_ruang':
        $idPerangkat   = (int) ($input['id_perangkat'] ?? 0);
        $idRuangTujuan = (int) ($input['id_ruang_tujuan'] ?? 0);

        if ($idPerangkat <= 0 || $idRuangTujuan <= 0) {
            json_response('error', 'Perangkat dan ruang tujuan wajib dipilih.', null, 422);
        }

        $sqlDev = "
            SELECT p.id_perangkat, p.serial_number, r.id_tenant
            FROM perangkat_iot p
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            WHERE p.id_perangkat = ?
            LIMIT 1
        ";
        $stmtDev = $conn->prepare($sqlDev);
        $stmtDev->bind_param('i', $idPerangkat);
        $stmtDev->execute();
        $devRow = $stmtDev->get_result()->fetch_assoc();
        $stmtDev->close();

        if (!$devRow) {
            json_response('error', 'Perangkat tidak ditemukan.', null, 404);
        }

        $stmtTarget = $conn->prepare("SELECT id_ruang, id_tenant, nama_ruang FROM ruang_budidaya WHERE id_ruang = ? LIMIT 1");
        $stmtTarget->bind_param('i', $idRuangTujuan);
        $stmtTarget->execute();
        $roomRow = $stmtTarget->get_result()->fetch_assoc();
        $stmtTarget->close();

        if (!$roomRow) {
            json_response('error', 'Ruang tujuan tidak ditemukan.', null, 404);
        }

        // Pastikan perangkat dan ruang tujuan milik tenant yang sedang login
        if ($role === 'petani') {
            if ((int) $devRow['id_tenant'] !== $idTenant || (int) $roomRow['id_tenant'] !== $idTenant) {
                json_response('error', 'Akses ditolak! Anda hanya dapat memindahkan perangkat antar ruang milik kebun Anda sendiri.', null, 403);
            }
        }

        $stmtUpd = $conn->prepare("UPDATE perangkat_iot SET id_ruang = ? WHERE id_perangkat = ?");
        $stmtUpd->bind_param('ii', $idRuangTujuan, $idPerangkat);
        $stmtUpd->execute();
        $stmtUpd->close();

        json_response('success', "Perangkat {$devRow['serial_number']} berhasil dipindahkan ke {$roomRow['nama_ruang']}.");
        break;

    default:
        json_response('error', 'Aksi perangkat tidak dikenal.', null, 400);
}
