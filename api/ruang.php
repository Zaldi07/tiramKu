<?php
// CRUD Ruang Budidaya & Konfigurasi Iklim (khusus Petani, cek kuota maks_ruang)
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');

run_heartbeat_watchdog($conn);

$method    = $_SERVER['REQUEST_METHOD'];
$idTenant  = (int) $_SESSION['id_tenant'];
$maksRuang = (int) ($ACTIVE_QUOTA['maks_ruang'] ?? 1);

if ($method === 'GET') {
    $sqlRuang = "
        SELECT
            r.id_ruang,
            r.nama_ruang,
            r.kapasitas_baglog,
            r.luas_m2,
            r.keterangan,
            k.id_konfigurasi,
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
    $stmt = $conn->prepare($sqlRuang);
    $stmt->bind_param('i', $idTenant);
    $stmt->execute();
    $rooms = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Ambil perangkat & aktuator di masing-masing ruang
    foreach ($rooms as &$rm) {
        $idR = (int) $rm['id_ruang'];
        $stmtD = $conn->prepare("
            SELECT id_perangkat, serial_number, status_koneksi, ip_address, ping_terakhir
            FROM perangkat_iot
            WHERE id_ruang = ?
        ");
        $stmtD->bind_param('i', $idR);
        $stmtD->execute();
        $devs = $stmtD->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtD->close();

        foreach ($devs as &$d) {
            $stmtA = $conn->prepare("SELECT id_aktuator, nama_aktuator, jenis, status FROM aktuator WHERE id_perangkat = ?");
            $stmtA->bind_param('i', $d['id_perangkat']);
            $stmtA->execute();
            $d['aktuator'] = $stmtA->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtA->close();
        }
        unset($d);
        $rm['perangkat'] = $devs;
    }
    unset($rm);

    json_response('success', 'Daftar ruang budidaya berhasil dimuat.', [
        'ruang' => $rooms,
        'quota' => [
            'used'       => count($rooms),
            'max'        => $maksRuang,
            'nama_paket' => $ACTIVE_QUOTA['nama_paket'] ?? 'Starter'
        ]
    ]);
}

if ($method !== 'POST') {
    json_response('error', 'Metode HTTP tidak diizinkan.', null, 405);
}

$input  = get_request_data();
$action = $input['action'] ?? '';

switch ($action) {
    case 'create':
        // Cek batas kuota ruang sesuai paket langganan aktif
        $stmtCnt = $conn->prepare("SELECT COUNT(*) AS total FROM ruang_budidaya WHERE id_tenant = ?");
        $stmtCnt->bind_param('i', $idTenant);
        $stmtCnt->execute();
        $used = (int) $stmtCnt->get_result()->fetch_assoc()['total'];
        $stmtCnt->close();

        if ($used >= $maksRuang) {
            json_response('error', "Kuota ruang Anda sudah penuh ({$used}/{$maksRuang} ruang sesuai paket {$ACTIVE_QUOTA['nama_paket']}).", null, 422);
        }

        $namaRuang  = trim($input['nama_ruang'] ?? '');
        $kapasitas  = (int) ($input['kapasitas_baglog'] ?? 0);
        $luasM2     = (float) ($input['luas_m2'] ?? 0);
        $keterangan = trim($input['keterangan'] ?? '-');
        $suhuMin    = (float) ($input['suhu_min'] ?? 24.0);
        $suhuMax    = (float) ($input['suhu_max'] ?? 28.0);
        $lembabMin  = (float) ($input['lembab_min'] ?? 80.0);
        $lembabMax  = (float) ($input['lembab_max'] ?? 90.0);

        if ($namaRuang === '' || $kapasitas <= 0 || $luasM2 <= 0) {
            json_response('error', 'Nama ruang, kapasitas baglog, dan luas (m²) wajib diisi.', null, 422);
        }

        $conn->begin_transaction();
        try {
            $sqlIns = "
                INSERT INTO ruang_budidaya (id_tenant, nama_ruang, kapasitas_baglog, luas_m2, keterangan)
                VALUES (?, ?, ?, ?, ?)
            ";
            $stmt = $conn->prepare($sqlIns);
            $stmt->bind_param('isids', $idTenant, $namaRuang, $kapasitas, $luasM2, $keterangan);
            $stmt->execute();
            $idRuang = (int) $conn->insert_id;
            $stmt->close();

            $sqlIklim = "
                INSERT INTO konfigurasi_iklim (id_ruang, mode_sistem, suhu_min, suhu_max, lembab_min, lembab_max)
                VALUES (?, 'otomatis', ?, ?, ?, ?)
            ";
            $stmtK = $conn->prepare($sqlIklim);
            $stmtK->bind_param('idddd', $idRuang, $suhuMin, $suhuMax, $lembabMin, $lembabMax);
            $stmtK->execute();
            $stmtK->close();

            $conn->commit();
            json_response('success', "Ruang '{$namaRuang}' beserta konfigurasi iklim berhasil dibuat.", ['id_ruang' => $idRuang], 201);
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal menambah ruang: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'update':
        $idRuang    = (int) ($input['id_ruang'] ?? 0);
        $namaRuang  = trim($input['nama_ruang'] ?? '');
        $kapasitas  = (int) ($input['kapasitas_baglog'] ?? 0);
        $luasM2     = (float) ($input['luas_m2'] ?? 0);
        $keterangan = trim($input['keterangan'] ?? '-');
        $suhuMin    = (float) ($input['suhu_min'] ?? 24.0);
        $suhuMax    = (float) ($input['suhu_max'] ?? 28.0);
        $lembabMin  = (float) ($input['lembab_min'] ?? 80.0);
        $lembabMax  = (float) ($input['lembab_max'] ?? 90.0);

        if ($idRuang <= 0 || $namaRuang === '' || $kapasitas <= 0 || $luasM2 <= 0) {
            json_response('error', 'Data ruang tidak valid.', null, 422);
        }

        $stmtChk = $conn->prepare("SELECT id_ruang FROM ruang_budidaya WHERE id_ruang = ? AND id_tenant = ? LIMIT 1");
        $stmtChk->bind_param('ii', $idRuang, $idTenant);
        $stmtChk->execute();
        if ($stmtChk->get_result()->num_rows === 0) {
            $stmtChk->close();
            json_response('error', 'Ruang tidak ditemukan atau bukan milik tenant Anda.', null, 403);
        }
        $stmtChk->close();

        $conn->begin_transaction();
        try {
            $sqlUpd = "
                UPDATE ruang_budidaya
                SET nama_ruang = ?, kapasitas_baglog = ?, luas_m2 = ?, keterangan = ?
                WHERE id_ruang = ? AND id_tenant = ?
            ";
            $stmt = $conn->prepare($sqlUpd);
            $stmt->bind_param('sidsii', $namaRuang, $kapasitas, $luasM2, $keterangan, $idRuang, $idTenant);
            $stmt->execute();
            $stmt->close();

            $sqlIklim = "
                UPDATE konfigurasi_iklim
                SET suhu_min = ?, suhu_max = ?, lembab_min = ?, lembab_max = ?
                WHERE id_ruang = ?
            ";
            $stmtK = $conn->prepare($sqlIklim);
            $stmtK->bind_param('ddddi', $suhuMin, $suhuMax, $lembabMin, $lembabMax, $idRuang);
            $stmtK->execute();
            $stmtK->close();

            $conn->commit();
            json_response('success', 'Data ruang dan ambang batas iklim berhasil diperbarui.');
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal memperbarui ruang: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'delete':
        $idRuang = (int) ($input['id_ruang'] ?? 0);
        if ($idRuang <= 0) {
            json_response('error', 'ID ruang tidak valid.', null, 422);
        }
        $stmt = $conn->prepare("DELETE FROM ruang_budidaya WHERE id_ruang = ? AND id_tenant = ?");
        $stmt->bind_param('ii', $idRuang, $idTenant);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected === 0) {
            json_response('error', 'Ruang tidak ditemukan atau akses ditolak.', null, 403);
        }
        json_response('success', 'Ruang budidaya berhasil dihapus.');
        break;

    default:
        json_response('error', 'Aksi ruang tidak dikenal.', null, 400);
}
