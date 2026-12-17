<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');

$method   = $_SERVER['REQUEST_METHOD'];
$idTenant = (int) $_SESSION['id_tenant'];
$idUser   = (int) $_SESSION['id_user'];

if ($method === 'GET' && ($_GET['action'] ?? '') === 'export_csv') {
    $rows = $conn->query("
        SELECT
            p.tanggal_panen,
            b.kode_batch,
            r.nama_ruang,
            p.berat_bersih_kg,
            p.grade_kualitas,
            u.nama_lengkap AS pencatat,
            p.catatan
        FROM riwayat_panen p
        INNER JOIN batch_baglog b ON b.id_batch = p.id_batch
        INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
        INNER JOIN users u ON u.id_user = p.id_user
        WHERE r.id_tenant = $idTenant
        ORDER BY p.tanggal_panen DESC, p.id_panen DESC
    ")->fetch_all(MYSQLI_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_panen_tiramku_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tanggal Panen', 'Kode Batch', 'Ruang Kumbung', 'Berat Bersih (kg)', 'Grade', 'Pencatat', 'Catatan']);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

if ($method === 'GET') {
    $rows = $conn->query("
        SELECT
            p.id_panen,
            p.id_batch,
            p.tanggal_panen,
            p.berat_bersih_kg,
            p.grade_kualitas,
            p.catatan,
            b.kode_batch,
            b.jumlah_baglog,
            r.nama_ruang,
            u.nama_lengkap AS pencatat
        FROM riwayat_panen p
        INNER JOIN batch_baglog b ON b.id_batch = p.id_batch
        INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
        INNER JOIN users u ON u.id_user = p.id_user
        WHERE r.id_tenant = $idTenant
        ORDER BY p.tanggal_panen DESC, p.id_panen DESC
    ")->fetch_all(MYSQLI_ASSOC);

    $batches = $conn->query("
        SELECT
            b.id_batch,
            b.kode_batch,
            b.jumlah_baglog,
            b.status_batch,
            r.nama_ruang
        FROM batch_baglog b
        INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
        WHERE r.id_tenant = $idTenant
          AND b.status_batch != 'afkir'
        ORDER BY b.id_batch DESC
    ")->fetch_all(MYSQLI_ASSOC);

    // Kalkulasi Biological Efficiency (BE%) dari rasio berat panen terhadap estimasi berat kering baglog produktif (0.25 kg/baglog)
    $grades = ['A' => 0.0, 'B' => 0.0, 'C' => 0.0];
    foreach ($rows as $r) {
        $grades[$r['grade_kualitas']] += (float) $r['berat_bersih_kg'];
    }
    $totalKg = round($grades['A'] + $grades['B'] + $grades['C'], 2);

    $totalBaglog = 0;
    foreach ($batches as $bt) {
        if ($bt['status_batch'] === 'produktif') {
            $totalBaglog += (int) $bt['jumlah_baglog'];
        }
    }
    $bePct = $totalBaglog > 0 ? round(($totalKg / ($totalBaglog * 0.25)) * 100, 1) : 0.0;

    json_response('success', 'Data riwayat panen berhasil dimuat.', [
        'panen'   => $rows,
        'batches' => $batches,
        'stats'   => [
            'total_kg' => $totalKg,
            'A_kg'     => round($grades['A'], 2),
            'B_kg'     => round($grades['B'], 2),
            'C_kg'     => round($grades['C'], 2),
            'A_pct'    => $totalKg > 0 ? round(($grades['A'] / $totalKg) * 100) : 0,
            'be_pct'   => $bePct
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
        $idBatch      = (int) ($input['id_batch'] ?? 0);
        $tanggalPanen = $conn->real_escape_string(trim($input['tanggal_panen'] ?? date('Y-m-d')));
        $beratKg      = (float) ($input['berat_bersih_kg'] ?? 0);
        $grade        = in_array($input['grade_kualitas'] ?? '', ['A', 'B', 'C'], true) ? $input['grade_kualitas'] : 'A';
        $catatan      = $conn->real_escape_string(trim($input['catatan'] ?? '-'));

        if ($idBatch <= 0 || $beratKg <= 0) {
            json_response('error', 'Batch baglog dan berat bersih (kg) wajib diisi.', null, 422);
        }

        $cekBatch = $conn->query("
            SELECT b.id_batch, b.status_batch
            FROM batch_baglog b
            INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
            WHERE b.id_batch = $idBatch AND r.id_tenant = $idTenant
            LIMIT 1
        ")->fetch_assoc();
        if (!$cekBatch) {
            json_response('error', 'Batch baglog bukan milik kebun Anda.', null, 403);
        }
        if ($cekBatch['status_batch'] === 'afkir') {
            json_response('error', 'Batch baglog berstatus afkir tidak dapat dicatat panen.', null, 422);
        }

        $conn->query("
            INSERT INTO riwayat_panen (id_batch, id_user, tanggal_panen, berat_bersih_kg, grade_kualitas, catatan)
            VALUES ($idBatch, $idUser, '$tanggalPanen', $beratKg, '$grade', '$catatan')
        ");
        $id = (int) $conn->insert_id;

        json_response('success', "Catatan panen {$beratKg} kg (Grade {$grade}) berhasil disimpan.", ['id_panen' => $id], 201);
        break;

    // Perbarui catatan panen milik tenant
    case 'update':
        $idPanen      = (int) ($input['id_panen'] ?? 0);
        $idBatch      = (int) ($input['id_batch'] ?? 0);
        $tanggalPanen = trim($input['tanggal_panen'] ?? '');
        $beratKg      = (float) ($input['berat_bersih_kg'] ?? 0);
        $grade        = in_array($input['grade_kualitas'] ?? '', ['A', 'B', 'C'], true) ? $input['grade_kualitas'] : 'A';
        $catatan      = trim($input['catatan'] ?? '-');

        if ($idPanen <= 0 || $idBatch <= 0 || $beratKg <= 0 || $tanggalPanen === '') {
            json_response('error', 'Data catatan panen tidak lengkap.', null, 422);
        }

        // Pastikan catatan panen dan batch tujuan sama-sama milik tenant aktif
        $cekPanen = $conn->query("
            SELECT p.id_panen
            FROM riwayat_panen p
            INNER JOIN batch_baglog b ON b.id_batch = p.id_batch
            INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
            WHERE p.id_panen = $idPanen AND r.id_tenant = $idTenant
            LIMIT 1
        ");
        if ($cekPanen->num_rows === 0) {
            json_response('error', 'Catatan panen tidak ditemukan atau akses ditolak.', null, 403);
        }

        $cekBatch = $conn->query("
            SELECT b.id_batch, b.status_batch
            FROM batch_baglog b
            INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
            WHERE b.id_batch = $idBatch AND r.id_tenant = $idTenant
            LIMIT 1
        ")->fetch_assoc();
        if (!$cekBatch) {
            json_response('error', 'Batch baglog bukan milik kebun Anda.', null, 403);
        }
        if ($cekBatch['status_batch'] === 'afkir') {
            json_response('error', 'Batch baglog berstatus afkir tidak dapat dicatat panen.', null, 422);
        }

        $conn->query("
            UPDATE riwayat_panen
            SET id_batch = $idBatch,
                tanggal_panen = '$tanggalPanen',
                berat_bersih_kg = $beratKg,
                grade_kualitas = '$grade',
                catatan = '$catatan'
            WHERE id_panen = $idPanen
        ");

        json_response('success', "Catatan panen {$beratKg} kg (Grade {$grade}) berhasil diperbarui.");
        break;

    case 'delete':
        $idPanen = (int) ($input['id_panen'] ?? 0);
        if ($idPanen <= 0) {
            json_response('error', 'ID panen tidak valid.', null, 422);
        }

        $conn->query("
            DELETE p FROM riwayat_panen p
            INNER JOIN batch_baglog b ON b.id_batch = p.id_batch
            INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
            WHERE p.id_panen = $idPanen AND r.id_tenant = $idTenant
        ");

        if ($conn->affected_rows === 0) {
            json_response('error', 'Catatan panen tidak ditemukan atau akses ditolak.', null, 403);
        }
        json_response('success', 'Catatan panen berhasil dihapus.');
        break;

    default:
        json_response('error', 'Aksi panen tidak dikenal.', null, 400);
}
