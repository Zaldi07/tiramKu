<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');

$method   = $_SERVER['REQUEST_METHOD'];
$idTenant = (int) $_SESSION['id_tenant'];

if ($method === 'GET') {
    $rows = $conn->query("
        SELECT
            b.id_batch,
            b.id_ruang,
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
        WHERE r.id_tenant = $idTenant
        ORDER BY b.id_batch DESC
    ")->fetch_all(MYSQLI_ASSOC);

    foreach ($rows as &$b) {
        $totalHari = max(1, (int) $b['total_hari']);
        $b['is_h7_warning'] = ($b['status_batch'] !== 'afkir' && (int) $b['sisa_hari'] <= 7);
        $b['progress_pct']  = min(100, max(0, round(((int) $b['umur_hari'] / $totalHari) * 100)));
    }
    unset($b);

    $rooms = $conn->query("
        SELECT id_ruang, nama_ruang, kapasitas_baglog
        FROM ruang_budidaya
        WHERE id_tenant = $idTenant
        ORDER BY nama_ruang ASC
    ")->fetch_all(MYSQLI_ASSOC);

    json_response('success', 'Data kloter baglog berhasil dimuat.', [
        'baglog' => $rows,
        'rooms'  => $rooms
    ]);
}

if ($method !== 'POST') {
    json_response('error', 'Metode HTTP tidak diizinkan.', null, 405);
}

$input  = get_request_data();
$action = $input['action'] ?? '';

switch ($action) {
    case 'create':
        $idRuang       = (int) ($input['id_ruang'] ?? 0);
        $kodeBatch     = $conn->real_escape_string(strtoupper(trim($input['kode_batch'] ?? '')));
        $jumlahBaglog  = (int) ($input['jumlah_baglog'] ?? 0);
        $tanggalMasuk  = $conn->real_escape_string(trim($input['tanggal_masuk'] ?? date('Y-m-d')));
        $estimasiAkhir = $conn->real_escape_string(trim($input['estimasi_akhir'] ?? date('Y-m-d', strtotime('+120 days'))));
        $statusBatch   = in_array($input['status_batch'] ?? '', ['inkubasi', 'produktif', 'afkir'], true) ? $input['status_batch'] : 'inkubasi';

        if ($idRuang <= 0 || $kodeBatch === '' || $jumlahBaglog <= 0) {
            json_response('error', 'Ruang, kode batch, dan jumlah baglog wajib diisi.', null, 422);
        }

        $cekRuang = $conn->query("SELECT id_ruang FROM ruang_budidaya WHERE id_ruang = $idRuang AND id_tenant = $idTenant LIMIT 1");
        if ($cekRuang->num_rows === 0) {
            json_response('error', 'Ruang budidaya bukan milik kebun Anda.', null, 403);
        }

        try {
            $conn->query("
                INSERT INTO batch_baglog (id_ruang, kode_batch, jumlah_baglog, tanggal_masuk, estimasi_akhir, status_batch)
                VALUES ($idRuang, '$kodeBatch', $jumlahBaglog, '$tanggalMasuk', '$estimasiAkhir', '$statusBatch')
            ");
            $id = (int) $conn->insert_id;
            json_response('success', "Batch baglog {$kodeBatch} berhasil ditambahkan.", ['id_batch' => $id], 201);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                json_response('error', 'Kode batch sudah terdaftar. Gunakan kode unik lain.', null, 409);
            }
            json_response('error', 'Gagal menyimpan batch: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'update':
        $idBatch       = (int) ($input['id_batch'] ?? 0);
        $idRuang       = (int) ($input['id_ruang'] ?? 0);
        $kodeBatch     = $conn->real_escape_string(strtoupper(trim($input['kode_batch'] ?? '')));
        $jumlahBaglog  = (int) ($input['jumlah_baglog'] ?? 0);
        $tanggalMasuk  = $conn->real_escape_string(trim($input['tanggal_masuk'] ?? ''));
        $estimasiAkhir = $conn->real_escape_string(trim($input['estimasi_akhir'] ?? ''));
        $statusBatch   = in_array($input['status_batch'] ?? '', ['inkubasi', 'produktif', 'afkir'], true) ? $input['status_batch'] : 'produktif';

        if ($idBatch <= 0 || $idRuang <= 0 || $kodeBatch === '' || $jumlahBaglog <= 0) {
            json_response('error', 'Data batch tidak valid.', null, 422);
        }

        // Validasi kepemilikan batch maupun ruang tujuan terhadap id_tenant aktif
        $cekBatch = $conn->query("
            SELECT b.id_batch
            FROM batch_baglog b
            INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
            WHERE b.id_batch = $idBatch AND r.id_tenant = $idTenant
            LIMIT 1
        ");
        if ($cekBatch->num_rows === 0) {
            json_response('error', 'Batch tidak ditemukan atau akses ditolak.', null, 403);
        }

        $cekRuang = $conn->query("SELECT id_ruang FROM ruang_budidaya WHERE id_ruang = $idRuang AND id_tenant = $idTenant LIMIT 1");
        if ($cekRuang->num_rows === 0) {
            json_response('error', 'Ruang tujuan bukan milik tenant Anda.', null, 403);
        }

        $conn->query("
            UPDATE batch_baglog
            SET id_ruang = $idRuang, kode_batch = '$kodeBatch', jumlah_baglog = $jumlahBaglog,
                tanggal_masuk = '$tanggalMasuk', estimasi_akhir = '$estimasiAkhir', status_batch = '$statusBatch'
            WHERE id_batch = $idBatch
        ");

        json_response('success', "Batch baglog {$kodeBatch} berhasil diperbarui.");
        break;

    case 'delete':
        $idBatch = (int) ($input['id_batch'] ?? 0);
        if ($idBatch <= 0) {
            json_response('error', 'ID batch tidak valid.', null, 422);
        }

        $conn->query("
            DELETE b FROM batch_baglog b
            INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
            WHERE b.id_batch = $idBatch AND r.id_tenant = $idTenant
        ");

        if ($conn->affected_rows === 0) {
            json_response('error', 'Batch tidak ditemukan atau akses ditolak.', null, 403);
        }
        json_response('success', 'Batch baglog berhasil dihapus.');
        break;

    default:
        json_response('error', 'Aksi baglog tidak dikenal.', null, 400);
}
