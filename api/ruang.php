<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');

run_heartbeat_watchdog($conn);

$method    = $_SERVER['REQUEST_METHOD'];
$idTenant  = (int) $_SESSION['id_tenant'];
$maksRuang = (int) ($ACTIVE_QUOTA['maks_ruang'] ?? 1);

if ($method === 'GET') {
    $rooms = $conn->query("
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
        WHERE r.id_tenant = $idTenant
        ORDER BY r.id_ruang ASC
    ")->fetch_all(MYSQLI_ASSOC);

    foreach ($rooms as &$rm) {
        $idR = (int) $rm['id_ruang'];
        $devs = $conn->query("
            SELECT id_perangkat, serial_number, status_koneksi, ip_address, ping_terakhir
            FROM perangkat_iot
            WHERE id_ruang = $idR
        ")->fetch_all(MYSQLI_ASSOC);

        foreach ($devs as &$d) {
            $idDev = (int) $d['id_perangkat'];
            $d['aktuator'] = $conn->query("
                SELECT id_aktuator, nama_aktuator, jenis, status
                FROM aktuator
                WHERE id_perangkat = $idDev
            ")->fetch_all(MYSQLI_ASSOC);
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
        // Batasi pembuatan ruang baru berdasarkan kuota maks_ruang pada paket aktif
        $used = (int) $conn->query("SELECT COUNT(*) AS total FROM ruang_budidaya WHERE id_tenant = $idTenant")->fetch_assoc()['total'];
        if ($used >= $maksRuang) {
            json_response('error', "Kuota ruang Anda sudah penuh ({$used}/{$maksRuang} ruang sesuai paket {$ACTIVE_QUOTA['nama_paket']}).", null, 422);
        }

        $namaRuang  = $conn->real_escape_string(trim($input['nama_ruang'] ?? ''));
        $kapasitas  = (int) ($input['kapasitas_baglog'] ?? 0);
        $luasM2     = (float) ($input['luas_m2'] ?? 0);
        $keterangan = $conn->real_escape_string(trim($input['keterangan'] ?? '-'));
        $suhuMin    = (float) ($input['suhu_min'] ?? 24.0);
        $suhuMax    = (float) ($input['suhu_max'] ?? 28.0);
        $lembabMin  = (float) ($input['lembab_min'] ?? 80.0);
        $lembabMax  = (float) ($input['lembab_max'] ?? 90.0);

        if ($namaRuang === '' || $kapasitas <= 0 || $luasM2 <= 0) {
            json_response('error', 'Nama ruang, kapasitas baglog, dan luas (m²) wajib diisi.', null, 422);
        }

        $conn->begin_transaction();
        try {
            $conn->query("
                INSERT INTO ruang_budidaya (id_tenant, nama_ruang, kapasitas_baglog, luas_m2, keterangan)
                VALUES ($idTenant, '$namaRuang', $kapasitas, $luasM2, '$keterangan')
            ");
            $idRuang = (int) $conn->insert_id;

            $conn->query("
                INSERT INTO konfigurasi_iklim (id_ruang, mode_sistem, suhu_min, suhu_max, lembab_min, lembab_max)
                VALUES ($idRuang, 'otomatis', $suhuMin, $suhuMax, $lembabMin, $lembabMax)
            ");

            $conn->commit();
            json_response('success', "Ruang '{$namaRuang}' beserta konfigurasi iklim berhasil dibuat.", ['id_ruang' => $idRuang], 201);
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal menambah ruang: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'update':
        $idRuang    = (int) ($input['id_ruang'] ?? 0);
        $namaRuang  = $conn->real_escape_string(trim($input['nama_ruang'] ?? ''));
        $kapasitas  = (int) ($input['kapasitas_baglog'] ?? 0);
        $luasM2     = (float) ($input['luas_m2'] ?? 0);
        $keterangan = $conn->real_escape_string(trim($input['keterangan'] ?? '-'));
        $suhuMin    = (float) ($input['suhu_min'] ?? 24.0);
        $suhuMax    = (float) ($input['suhu_max'] ?? 28.0);
        $lembabMin  = (float) ($input['lembab_min'] ?? 80.0);
        $lembabMax  = (float) ($input['lembab_max'] ?? 90.0);

        if ($idRuang <= 0 || $namaRuang === '' || $kapasitas <= 0 || $luasM2 <= 0) {
            json_response('error', 'Data ruang tidak valid.', null, 422);
        }

        $cekRuang = $conn->query("SELECT id_ruang FROM ruang_budidaya WHERE id_ruang = $idRuang AND id_tenant = $idTenant LIMIT 1");
        if ($cekRuang->num_rows === 0) {
            json_response('error', 'Ruang tidak ditemukan atau bukan milik tenant Anda.', null, 403);
        }

        $conn->begin_transaction();
        try {
            $conn->query("
                UPDATE ruang_budidaya
                SET nama_ruang = '$namaRuang', kapasitas_baglog = $kapasitas, luas_m2 = $luasM2, keterangan = '$keterangan'
                WHERE id_ruang = $idRuang AND id_tenant = $idTenant
            ");

            $conn->query("
                UPDATE konfigurasi_iklim
                SET suhu_min = $suhuMin, suhu_max = $suhuMax, lembab_min = $lembabMin, lembab_max = $lembabMax
                WHERE id_ruang = $idRuang
            ");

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
        $conn->query("DELETE FROM ruang_budidaya WHERE id_ruang = $idRuang AND id_tenant = $idTenant");

        if ($conn->affected_rows === 0) {
            json_response('error', 'Ruang tidak ditemukan atau akses ditolak.', null, 403);
        }
        json_response('success', 'Ruang budidaya berhasil dihapus.');
        break;

    default:
        json_response('error', 'Aksi ruang tidak dikenal.', null, 400);
}
