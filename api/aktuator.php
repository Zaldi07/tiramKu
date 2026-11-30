<?php
// Kontrol mode sistem (otomatis/manual) dan sakelar ON/OFF aktuator (khusus Petani)
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response('error', 'Metode HTTP tidak diizinkan.', null, 405);
}

$idTenant = (int) $_SESSION['id_tenant'];
$idUser   = (int) $_SESSION['id_user'];
$input    = get_request_data();
$action   = $input['action'] ?? '';

switch ($action) {
    case 'set_mode':
        $idRuang    = (int) ($input['id_ruang'] ?? 0);
        $modeSistem = ($input['mode_sistem'] ?? '') === 'manual' ? 'manual' : 'otomatis';

        if ($idRuang <= 0) {
            json_response('error', 'ID ruang tidak valid.', null, 422);
        }

        $stmtChk = $conn->prepare("SELECT id_ruang FROM ruang_budidaya WHERE id_ruang = ? AND id_tenant = ? LIMIT 1");
        $stmtChk->bind_param('ii', $idRuang, $idTenant);
        $stmtChk->execute();
        if ($stmtChk->get_result()->num_rows === 0) {
            $stmtChk->close();
            json_response('error', 'Akses ditolak. Ruang bukan milik kebun Anda.', null, 403);
        }
        $stmtChk->close();

        $stmt = $conn->prepare("UPDATE konfigurasi_iklim SET mode_sistem = ? WHERE id_ruang = ?");
        $stmt->bind_param('si', $modeSistem, $idRuang);
        $stmt->execute();
        $stmt->close();

        json_response('success', 'Mode iklim berhasil diubah menjadi ' . strtoupper($modeSistem) . '.', [
            'mode_sistem' => $modeSistem
        ]);
        break;

    case 'toggle':
        $idAktuator = (int) ($input['id_aktuator'] ?? 0);
        $target     = strtoupper(trim($input['status'] ?? ''));

        if ($idAktuator <= 0 || !in_array($target, ['ON', 'OFF'], true)) {
            json_response('error', 'Parameter aktuator tidak valid.', null, 422);
        }

        // Cek kepemilikan aktuator dan pastikan mode bukan otomatis
        $sqlChk = "
            SELECT
                a.id_aktuator,
                a.nama_aktuator,
                a.status,
                k.mode_sistem,
                r.id_tenant
            FROM aktuator a
            INNER JOIN perangkat_iot p ON p.id_perangkat = a.id_perangkat
            INNER JOIN ruang_budidaya r ON r.id_ruang = p.id_ruang
            LEFT JOIN konfigurasi_iklim k ON k.id_ruang = r.id_ruang
            WHERE a.id_aktuator = ?
            LIMIT 1
        ";
        $stmtChk = $conn->prepare($sqlChk);
        $stmtChk->bind_param('i', $idAktuator);
        $stmtChk->execute();
        $act = $stmtChk->get_result()->fetch_assoc();
        $stmtChk->close();

        if (!$act || (int) $act['id_tenant'] !== $idTenant) {
            json_response('error', 'Aktuator tidak ditemukan atau bukan milik tenant Anda.', null, 403);
        }

        if (($act['mode_sistem'] ?? 'otomatis') === 'otomatis') {
            json_response('error', 'Mode Otomatis sedang aktif! Ubah ke mode Manual terlebih dahulu untuk mengontrol aktuator.', null, 409);
        }

        $conn->begin_transaction();
        try {
            $stmtUpd = $conn->prepare("UPDATE aktuator SET status = ? WHERE id_aktuator = ?");
            $stmtUpd->bind_param('si', $target, $idAktuator);
            $stmtUpd->execute();
            $stmtUpd->close();

            $stmtLog = $conn->prepare("INSERT INTO log_aktivitas_aktuator (id_aktuator, id_user, aksi, pemicu) VALUES (?, ?, ?, 'manual')");
            $stmtLog->bind_param('iis', $idAktuator, $idUser, $target);
            $stmtLog->execute();
            $stmtLog->close();

            $conn->commit();
            json_response('success', "{$act['nama_aktuator']} berhasil diubah ke {$target}.", [
                'id_aktuator' => $idAktuator,
                'status'      => $target
            ]);
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal mengubah status aktuator: ' . $e->getMessage(), null, 500);
        }
        break;

    default:
        json_response('error', 'Aksi aktuator tidak dikenal.', null, 400);
}
