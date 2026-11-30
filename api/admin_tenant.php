<?php
// Verifikasi bukti transfer, aktivasi mitra, dan kelola paket langganan (khusus Admin)
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $sqlTrx = "
        SELECT
            l.id_langganan,
            l.kode_invoice,
            l.tgl_mulai,
            l.tgl_berakhir,
            l.total_bayar,
            l.bukti_transfer,
            l.status_bayar,
            t.id_tenant,
            t.nama_usaha,
            t.alamat_kebun,
            t.status_akun,
            t.created_at,
            u.id_user,
            u.nama_lengkap,
            u.username,
            u.no_hp,
            p.id_paket,
            p.nama_paket,
            p.maks_ruang,
            p.maks_perangkat
        FROM langganan_tenant l
        INNER JOIN tenants t ON t.id_tenant = l.id_tenant
        INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
        LEFT JOIN users u ON u.id_tenant = t.id_tenant AND u.role = 'petani'
        ORDER BY FIELD(l.status_bayar, 'menunggu', 'lunas', 'expired'), l.id_langganan DESC
    ";
    $transaksi = $conn->query($sqlTrx)->fetch_all(MYSQLI_ASSOC);

    $sqlPaket = "
        SELECT id_paket, nama_paket, harga_bulanan, maks_ruang, maks_perangkat
        FROM paket_langganan
        ORDER BY harga_bulanan ASC
    ";
    $paket = $conn->query($sqlPaket)->fetch_all(MYSQLI_ASSOC);

    $sqlTenants = "
        SELECT
            t.id_tenant,
            t.nama_usaha,
            t.alamat_kebun,
            t.status_akun,
            t.created_at,
            u.id_user,
            u.nama_lengkap,
            u.username,
            u.no_hp,
            u.role,
            COUNT(DISTINCT r.id_ruang) AS jml_ruang,
            COUNT(DISTINCT d.id_perangkat) AS jml_perangkat
        FROM tenants t
        LEFT JOIN users u ON u.id_tenant = t.id_tenant
        LEFT JOIN ruang_budidaya r ON r.id_tenant = t.id_tenant
        LEFT JOIN perangkat_iot d ON d.id_ruang = r.id_ruang
        WHERE t.id_tenant != 1
        GROUP BY t.id_tenant, u.id_user
        ORDER BY t.id_tenant DESC
    ";
    $tenants = $conn->query($sqlTenants)->fetch_all(MYSQLI_ASSOC);

    json_response('success', 'Data tenant & verifikasi berhasil dimuat.', [
        'transaksi' => $transaksi,
        'paket'     => $paket,
        'tenants'   => $tenants
    ]);
}

if ($method !== 'POST') {
    json_response('error', 'Metode HTTP tidak diizinkan.', null, 405);
}

$input  = get_request_data();
$action = $input['action'] ?? '';

switch ($action) {
    case 'acc':
        $idLangganan = (int) ($input['id_langganan'] ?? 0);
        if ($idLangganan <= 0) {
            json_response('error', 'ID langganan tidak valid.', null, 422);
        }

        $sqlGet = "
            SELECT l.id_langganan, l.id_tenant, l.status_bayar, t.nama_usaha
            FROM langganan_tenant l
            INNER JOIN tenants t ON t.id_tenant = l.id_tenant
            WHERE l.id_langganan = ?
            LIMIT 1
        ";
        $stmtGet = $conn->prepare($sqlGet);
        $stmtGet->bind_param('i', $idLangganan);
        $stmtGet->execute();
        $trx = $stmtGet->get_result()->fetch_assoc();
        $stmtGet->close();

        if (!$trx) {
            json_response('error', 'Data transaksi langganan tidak ditemukan.', null, 404);
        }
        if ($trx['status_bayar'] === 'lunas') {
            json_response('error', 'Transaksi ini sudah dikonfirmasi lunas sebelumnya.', null, 400);
        }

        $idTenant  = (int) $trx['id_tenant'];
        $namaUsaha = $trx['nama_usaha'];

        $conn->begin_transaction();
        try {
            $sqlLunas = "
                UPDATE langganan_tenant
                SET status_bayar = 'lunas',
                    tgl_mulai = CURDATE(),
                    tgl_berakhir = DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                WHERE id_langganan = ?
            ";
            $stmtL = $conn->prepare($sqlLunas);
            $stmtL->bind_param('i', $idLangganan);
            $stmtL->execute();
            $stmtL->close();

            $stmtT = $conn->prepare("UPDATE tenants SET status_akun = 'aktif' WHERE id_tenant = ?");
            $stmtT->bind_param('i', $idTenant);
            $stmtT->execute();
            $stmtT->close();

            // Buat 1 ruang awal + aturan iklim default jika mitra belum punya ruang
            $stmtChkR = $conn->prepare("SELECT COUNT(*) AS total FROM ruang_budidaya WHERE id_tenant = ?");
            $stmtChkR->bind_param('i', $idTenant);
            $stmtChkR->execute();
            $hasRoom = (int) $stmtChkR->get_result()->fetch_assoc()['total'] > 0;
            $stmtChkR->close();

            $createdRoomId = null;
            if (!$hasRoom) {
                $namaRuangAwal = 'Kumbung Utama - ' . $namaUsaha;
                $ketAwal       = 'Ruang budidaya awal otomatis dibuat saat aktivasi akun mitra.';
                $kapasitas     = 500;
                $luas          = 36.00;

                $sqlRuang = "
                    INSERT INTO ruang_budidaya (id_tenant, nama_ruang, kapasitas_baglog, luas_m2, keterangan)
                    VALUES (?, ?, ?, ?, ?)
                ";
                $stmtR = $conn->prepare($sqlRuang);
                $stmtR->bind_param('isids', $idTenant, $namaRuangAwal, $kapasitas, $luas, $ketAwal);
                $stmtR->execute();
                $createdRoomId = (int) $conn->insert_id;
                $stmtR->close();

                $sqlIklim = "
                    INSERT INTO konfigurasi_iklim (id_ruang, mode_sistem, suhu_min, suhu_max, lembab_min, lembab_max)
                    VALUES (?, 'otomatis', 24.0, 28.0, 80.0, 90.0)
                ";
                $stmtK = $conn->prepare($sqlIklim);
                $stmtK->bind_param('i', $createdRoomId);
                $stmtK->execute();
                $stmtK->close();
            }

            $conn->commit();
            json_response('success', "Mitra '{$namaUsaha}' berhasil diaktifkan! Ruang awal & konfigurasi iklim default telah disiapkan.", [
                'id_tenant'       => $idTenant,
                'created_room_id' => $createdRoomId
            ]);
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal memproses aktivasi mitra: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'tolak':
        $idLangganan = (int) ($input['id_langganan'] ?? 0);
        if ($idLangganan <= 0) {
            json_response('error', 'ID langganan tidak valid.', null, 422);
        }

        $stmtGet = $conn->prepare("SELECT id_tenant FROM langganan_tenant WHERE id_langganan = ? LIMIT 1");
        $stmtGet->bind_param('i', $idLangganan);
        $stmtGet->execute();
        $row = $stmtGet->get_result()->fetch_assoc();
        $stmtGet->close();

        if (!$row) {
            json_response('error', 'Transaksi tidak ditemukan.', null, 404);
        }

        $conn->begin_transaction();
        try {
            $stmtL = $conn->prepare("UPDATE langganan_tenant SET status_bayar = 'expired' WHERE id_langganan = ?");
            $stmtL->bind_param('i', $idLangganan);
            $stmtL->execute();
            $stmtL->close();

            $stmtT = $conn->prepare("UPDATE tenants SET status_akun = 'nonaktif' WHERE id_tenant = ?");
            $stmtT->bind_param('i', $row['id_tenant']);
            $stmtT->execute();
            $stmtT->close();

            $conn->commit();
            json_response('success', 'Pendaftaran mitra telah ditolak dan dinonaktifkan.');
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal menolak transaksi: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'toggle_tenant_status':
        $idTenant  = (int) ($input['id_tenant'] ?? 0);
        $newStatus = ($input['status_akun'] ?? '') === 'aktif' ? 'aktif' : 'nonaktif';
        if ($idTenant <= 1) {
            json_response('error', 'Tenant tidak valid.', null, 422);
        }
        $stmt = $conn->prepare("UPDATE tenants SET status_akun = ? WHERE id_tenant = ?");
        $stmt->bind_param('si', $newStatus, $idTenant);
        $stmt->execute();
        $stmt->close();
        json_response('success', 'Status akun mitra diubah menjadi ' . strtoupper($newStatus) . '.');
        break;

    case 'save_paket':
        $idPaket       = (int) ($input['id_paket'] ?? 0);
        $namaPaket     = trim($input['nama_paket'] ?? '');
        $hargaBulanan  = (int) ($input['harga_bulanan'] ?? 0);
        $maksRuang     = (int) ($input['maks_ruang'] ?? 1);
        $maksPerangkat = (int) ($input['maks_perangkat'] ?? 1);

        if ($namaPaket === '' || $hargaBulanan <= 0 || $maksRuang <= 0 || $maksPerangkat <= 0) {
            json_response('error', 'Data paket langganan tidak lengkap.', null, 422);
        }

        if ($idPaket > 0) {
            $sql = "UPDATE paket_langganan SET nama_paket = ?, harga_bulanan = ?, maks_ruang = ?, maks_perangkat = ? WHERE id_paket = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('siiii', $namaPaket, $hargaBulanan, $maksRuang, $maksPerangkat, $idPaket);
        } else {
            $sql = "INSERT INTO paket_langganan (nama_paket, harga_bulanan, maks_ruang, maks_perangkat) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('siii', $namaPaket, $hargaBulanan, $maksRuang, $maksPerangkat);
        }
        $stmt->execute();
        $stmt->close();
        json_response('success', 'Paket langganan berhasil disimpan.');
        break;

    default:
        json_response('error', 'Aksi tidak dikenal.', null, 400);
}
