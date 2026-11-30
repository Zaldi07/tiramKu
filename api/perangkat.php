<?php
require_once __DIR__ . '/../config/session_guard.php';

run_heartbeat_watchdog($conn);

$method   = $_SERVER['REQUEST_METHOD'];
$role     = $_SESSION['role'];
$idTenant = (int) $_SESSION['id_tenant'];

if ($method === 'GET') {
    if ($role === 'admin') {
        $devices = $conn->query("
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
        ")->fetch_all(MYSQLI_ASSOC);

        $rooms = $conn->query("
            SELECT
                r.id_ruang,
                r.nama_ruang,
                t.id_tenant,
                t.nama_usaha
            FROM ruang_budidaya r
            INNER JOIN tenants t ON t.id_tenant = r.id_tenant
            WHERE t.status_akun = 'aktif'
            ORDER BY t.nama_usaha ASC, r.nama_ruang ASC
        ")->fetch_all(MYSQLI_ASSOC);

        // Hitung pemakaian kuota TiramHub per tenant untuk dropdown provisioning
        $quotaCache = [];
        foreach ($rooms as &$rm) {
            $tid = (int) $rm['id_tenant'];
            if (!isset($quotaCache[$tid])) {
                $used = (int) $conn->query("
                    SELECT COUNT(*) AS total
                    FROM perangkat_iot p
                    INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
                    WHERE r.id_tenant = $tid
                ")->fetch_assoc()['total'];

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

        json_response('success', 'Data perangkat TiramHub berhasil dimuat.', [
            'perangkat' => $devices,
            'rooms'     => $rooms
        ]);
    } else {
        $devices = $conn->query("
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
            WHERE r.id_tenant = $idTenant
            ORDER BY p.id_perangkat DESC
        ")->fetch_all(MYSQLI_ASSOC);

        $rooms = $conn->query("
            SELECT id_ruang, nama_ruang
            FROM ruang_budidaya
            WHERE id_tenant = $idTenant
            ORDER BY nama_ruang ASC
        ")->fetch_all(MYSQLI_ASSOC);

        json_response('success', 'Data perangkat TiramHub Anda berhasil dimuat.', [
            'perangkat' => $devices,
            'rooms'     => $rooms,
            'quota'     => [
                'used'       => count($devices),
                'max'        => (int) ($ACTIVE_QUOTA['maks_perangkat'] ?? 1),
                'nama_paket' => $ACTIVE_QUOTA['nama_paket'] ?? 'Starter'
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
        $idRuang      = (int) ($input['id_ruang'] ?? 0);
        $serialNumber = $conn->real_escape_string(strtoupper(trim($input['serial_number'] ?? '')));
        $apiKey       = $conn->real_escape_string(trim($input['api_key'] ?? ''));

        if ($idRuang <= 0 || $serialNumber === '') {
            json_response('error', 'Ruang tujuan dan Serial Number TiramHub wajib diisi.', null, 422);
        }
        if ($apiKey === '') {
            $apiKey = 'tk_live_' . bin2hex(random_bytes(16));
        }

        $ruang = $conn->query("SELECT id_ruang, id_tenant, nama_ruang FROM ruang_budidaya WHERE id_ruang = $idRuang LIMIT 1")->fetch_assoc();
        if (!$ruang) {
            json_response('error', 'Ruang budidaya tidak ditemukan.', null, 404);
        }

        // Petani hanya boleh mengaktifkan unit TiramHub di ruang milik tenant-nya sendiri
        if ($role === 'petani' && (int) $ruang['id_tenant'] !== $idTenant) {
            json_response('error', 'Akses ditolak. Ruang bukan milik kebun Anda.', null, 403);
        }

        // Validasi kuota maks_perangkat milik tenant pemilik ruang tujuan
        $targetTenantId = (int) $ruang['id_tenant'];
        $quota          = get_tenant_active_quota($conn, $targetTenantId);
        $maksPerangkat  = (int) ($quota['maks_perangkat'] ?? 1);
        $namaPaket      = $quota['nama_paket'] ?? 'Aktif';

        $usedDevices = (int) $conn->query("
            SELECT COUNT(*) AS total
            FROM perangkat_iot p
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            WHERE r.id_tenant = $targetTenantId
        ")->fetch_assoc()['total'];

        if ($usedDevices >= $maksPerangkat) {
            json_response('error', "Kuota TiramHub sudah penuh ({$usedDevices}/{$maksPerangkat} unit pada paket {$namaPaket}).", null, 422);
        }

        $cekDup = $conn->query("SELECT id_perangkat FROM perangkat_iot WHERE serial_number = '$serialNumber' LIMIT 1");
        if ($cekDup->num_rows > 0) {
            json_response('error', 'Serial Number TiramHub sudah terdaftar di sistem.', null, 409);
        }

        $conn->begin_transaction();
        try {
            $conn->query("
                INSERT INTO perangkat_iot (id_ruang, serial_number, api_key, ip_address, status_koneksi, ping_terakhir)
                VALUES ($idRuang, '$serialNumber', '$apiKey', '0.0.0.0', 'offline', NOW())
            ");
            $idPerangkat = (int) $conn->insert_id;

            $namaMist  = $conn->real_escape_string('Pengabut Embun - ' . $ruang['nama_ruang']);
            $namaKipas = $conn->real_escape_string('Kipas Sirkulasi - ' . $ruang['nama_ruang']);

            $conn->query("
                INSERT INTO aktuator (id_perangkat, nama_aktuator, jenis, status)
                VALUES
                    ($idPerangkat, '$namaMist', 'mist', 'OFF'),
                    ($idPerangkat, '$namaKipas', 'kipas', 'OFF')
            ");

            $conn->commit();
            json_response('success', "Unit TiramHub ({$serialNumber}) berhasil diaktifkan di {$ruang['nama_ruang']}!", [
                'id_perangkat'  => $idPerangkat,
                'serial_number' => $serialNumber,
                'api_key'       => $apiKey
            ], 201);
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal mendaftarkan TiramHub: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'hapus_perangkat':
        $idPerangkat = (int) ($input['id_perangkat'] ?? 0);
        if ($idPerangkat <= 0) {
            json_response('error', 'ID perangkat tidak valid.', null, 422);
        }

        if ($role === 'petani') {
            $cekMilik = $conn->query("
                SELECT p.id_perangkat
                FROM perangkat_iot p
                INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
                WHERE p.id_perangkat = $idPerangkat AND r.id_tenant = $idTenant
                LIMIT 1
            ");
            if ($cekMilik->num_rows === 0) {
                json_response('error', 'Akses ditolak. Perangkat bukan milik kebun Anda.', null, 403);
            }
        }

        $conn->query("DELETE FROM perangkat_iot WHERE id_perangkat = $idPerangkat");
        json_response('success', 'Unit TiramHub berhasil dihapus.');
        break;

    case 'pindah_ruang':
        $idPerangkat   = (int) ($input['id_perangkat'] ?? 0);
        $idRuangTujuan = (int) ($input['id_ruang_tujuan'] ?? 0);

        if ($idPerangkat <= 0 || $idRuangTujuan <= 0) {
            json_response('error', 'Perangkat dan ruang tujuan wajib dipilih.', null, 422);
        }

        $devRow = $conn->query("
            SELECT p.id_perangkat, p.serial_number, r.id_tenant
            FROM perangkat_iot p
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            WHERE p.id_perangkat = $idPerangkat
            LIMIT 1
        ")->fetch_assoc();

        if (!$devRow) {
            json_response('error', 'Perangkat TiramHub tidak ditemukan.', null, 404);
        }

        $roomRow = $conn->query("SELECT id_ruang, id_tenant, nama_ruang FROM ruang_budidaya WHERE id_ruang = $idRuangTujuan LIMIT 1")->fetch_assoc();
        if (!$roomRow) {
            json_response('error', 'Ruang tujuan tidak ditemukan.', null, 404);
        }

        if ($role === 'petani') {
            if ((int) $devRow['id_tenant'] !== $idTenant || (int) $roomRow['id_tenant'] !== $idTenant) {
                json_response('error', 'Akses ditolak! Anda hanya dapat memindahkan TiramHub antar ruang milik kebun Anda sendiri.', null, 403);
            }
        }

        $conn->query("UPDATE perangkat_iot SET id_ruang = $idRuangTujuan WHERE id_perangkat = $idPerangkat");

        json_response('success', "TiramHub {$devRow['serial_number']} berhasil dipindahkan ke {$roomRow['nama_ruang']}.");
        break;

    default:
        json_response('error', 'Aksi perangkat tidak dikenal.', null, 400);
}
