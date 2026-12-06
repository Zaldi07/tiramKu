<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');

$method = $_SERVER['REQUEST_METHOD'];

// Buat kode invoice unik, contoh: INV-20261206-001
function generate_invoice_code(mysqli $conn): string
{
    $prefix = 'INV-' . date('Ymd') . '-';
    $res    = $conn->query("SELECT COUNT(*) AS total FROM langganan_tenant WHERE kode_invoice LIKE '{$prefix}%'");
    $urutan = (int) $res->fetch_assoc()['total'] + 1;

    while (true) {
        $kode = $prefix . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);
        $cek  = $conn->query("SELECT id_langganan FROM langganan_tenant WHERE kode_invoice = '$kode' LIMIT 1");
        if ($cek->num_rows === 0) {
            return $kode;
        }
        $urutan++;
    }
}

if ($method === 'GET') {
    $view = $_GET['view'] ?? '';

    // 1. Detail 1 mitra (ruang, perangkat, riwayat langganan)
    if ($view === 'mitra_detail') {
        $idTenant = (int) ($_GET['id_tenant'] ?? 0);
        if ($idTenant <= 1) {
            json_response('error', 'Mitra tidak valid.', null, 422);
        }

        run_heartbeat_watchdog($conn);

        $ruang = $conn->query("
            SELECT r.id_ruang, r.nama_ruang, r.kapasitas_baglog, r.luas_m2, k.mode_sistem
            FROM ruang_budidaya r
            LEFT JOIN konfigurasi_iklim k ON k.id_ruang = r.id_ruang
            WHERE r.id_tenant = $idTenant
            ORDER BY r.id_ruang ASC
        ")->fetch_all(MYSQLI_ASSOC);

        // Hitung jumlah perangkat per ruang
        foreach ($ruang as &$r) {
            $idRuang = (int) $r['id_ruang'];
            $cnt     = $conn->query("SELECT COUNT(*) AS total FROM perangkat_iot WHERE id_ruang = $idRuang")->fetch_assoc();
            $r['jml_perangkat'] = (int) $cnt['total'];
        }
        unset($r);

        $perangkat = $conn->query("
            SELECT d.id_perangkat, d.serial_number, d.status_koneksi, d.ip_address,
                   TIMESTAMPDIFF(SECOND, d.ping_terakhir, NOW()) AS selisih_detik_ping,
                   r.nama_ruang
            FROM perangkat_iot d
            INNER JOIN ruang_budidaya r ON r.id_ruang = d.id_ruang
            WHERE r.id_tenant = $idTenant
            ORDER BY d.id_perangkat ASC
        ")->fetch_all(MYSQLI_ASSOC);

        $riwayat = $conn->query("
            SELECT l.id_langganan, l.kode_invoice, l.tgl_mulai, l.tgl_berakhir,
                   l.total_bayar, l.status_bayar, p.nama_paket
            FROM langganan_tenant l
            INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
            WHERE l.id_tenant = $idTenant
            ORDER BY l.id_langganan DESC
        ")->fetch_all(MYSQLI_ASSOC);

        json_response('success', 'Detail mitra berhasil dimuat.', [
            'ruang'     => $ruang,
            'perangkat' => $perangkat,
            'riwayat'   => $riwayat,
        ]);
    }

    // 2. Laporan pendapatan & ekspor CSV
    if ($view === 'laporan') {
        $riwayat = $conn->query("
            SELECT l.kode_invoice, l.tgl_mulai, l.tgl_berakhir, l.total_bayar,
                   l.status_bayar, t.nama_usaha, p.nama_paket
            FROM langganan_tenant l
            INNER JOIN tenants t ON t.id_tenant = l.id_tenant
            INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
            ORDER BY l.tgl_mulai DESC, l.id_langganan DESC
        ")->fetch_all(MYSQLI_ASSOC);

        if (($_GET['export'] ?? '') === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="laporan-pendapatan-' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice', 'Mitra', 'Paket', 'Mulai', 'Berakhir', 'Total (Rp)', 'Status'], ';');
            foreach ($riwayat as $r) {
                fputcsv($out, [
                    $r['kode_invoice'],
                    $r['nama_usaha'],
                    $r['nama_paket'],
                    $r['tgl_mulai'],
                    $r['tgl_berakhir'],
                    $r['total_bayar'],
                    $r['status_bayar'],
                ], ';');
            }
            fclose($out);
            exit;
        }

        // Ambil pendapatan lunas per bulan (12 bulan terakhir)
        $pendapatanPerBulan = [];
        $resBulan = $conn->query("
            SELECT DATE_FORMAT(tgl_mulai, '%Y-%m') AS bulan, SUM(total_bayar) AS total
            FROM langganan_tenant
            WHERE status_bayar = 'lunas'
            GROUP BY bulan
        ");
        while ($row = $resBulan->fetch_assoc()) {
            $pendapatanPerBulan[$row['bulan']] = (int) $row['total'];
        }

        // Susun 12 bulan terakhir agar grafik lengkap meski ada bulan Rp 0
        $series = [];
        for ($i = 11; $i >= 0; $i--) {
            $bulan    = date('Y-m', strtotime("first day of -$i month"));
            $series[] = [
                'bulan'      => $bulan,
                'pendapatan' => $pendapatanPerBulan[$bulan] ?? 0,
            ];
        }

        // Hitung total pendapatan bulan ini, tahun ini, dan keseluruhan
        $bulanIni = date('Y-m');
        $tahunIni = date('Y');
        $totalBulanIni = 0;
        $totalTahunIni = 0;
        $totalLunas    = 0;

        foreach ($riwayat as $r) {
            if ($r['status_bayar'] !== 'lunas') {
                continue;
            }
            $nominal     = (int) $r['total_bayar'];
            $totalLunas += $nominal;
            if (substr($r['tgl_mulai'], 0, 7) === $bulanIni) {
                $totalBulanIni += $nominal;
            }
            if (substr($r['tgl_mulai'], 0, 4) === $tahunIni) {
                $totalTahunIni += $nominal;
            }
        }

        // Hitung distribusi paket & MRR dari mitra aktif
        $today      = date('Y-m-d');
        $mrr        = 0;
        $mitraAktif = 0;
        $distMap    = [];

        $resMitraAktif = $conn->query("SELECT id_tenant FROM tenants WHERE id_tenant != 1 AND status_akun = 'aktif'");
        while ($m = $resMitraAktif->fetch_assoc()) {
            $quota = get_tenant_active_quota($conn, (int) $m['id_tenant']);
            if (!$quota || $quota['tgl_berakhir'] < $today) {
                continue;
            }
            $idPaket = (int) $quota['id_paket'];
            $harga   = (int) $quota['harga_bulanan'];
            $mrr    += $harga;
            $mitraAktif++;

            if (!isset($distMap[$idPaket])) {
                $distMap[$idPaket] = [
                    'id_paket'      => $idPaket,
                    'nama_paket'    => $quota['nama_paket'],
                    'harga_bulanan' => $harga,
                    'jml'           => 0,
                ];
            }
            $distMap[$idPaket]['jml']++;
        }

        json_response('success', 'Laporan pendapatan berhasil dimuat.', [
            'series'     => $series,
            'distribusi' => array_values($distMap),
            'riwayat'    => array_slice($riwayat, 0, 30),
            'summary'    => [
                'mrr'             => $mrr,
                'mitra_aktif'     => $mitraAktif,
                'arpu'            => $mitraAktif > 0 ? (int) round($mrr / $mitraAktif) : 0,
                'total_bulan_ini' => $totalBulanIni,
                'total_tahun_ini' => $totalTahunIni,
                'total_lunas'     => $totalLunas,
            ],
        ]);
    }

    // 3. Default GET: daftar transaksi, paket, dan mitra (dipakai Verifikasi, Mitra, Paket)
    $transaksi = $conn->query("
        SELECT l.id_langganan, l.kode_invoice, l.tgl_mulai, l.tgl_berakhir,
               l.total_bayar, l.bukti_transfer, l.status_bayar,
               t.id_tenant, t.nama_usaha, t.alamat_kebun, t.status_akun, t.created_at,
               u.id_user, u.nama_lengkap, u.username, u.no_hp,
               p.id_paket, p.nama_paket, p.maks_ruang, p.maks_perangkat
        FROM langganan_tenant l
        INNER JOIN tenants t ON t.id_tenant = l.id_tenant
        INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
        LEFT JOIN users u ON u.id_tenant = t.id_tenant AND u.role = 'petani'
        ORDER BY l.id_langganan DESC
    ")->fetch_all(MYSQLI_ASSOC);

    $paket = $conn->query("
        SELECT id_paket, nama_paket, harga_bulanan, maks_ruang, maks_perangkat
        FROM paket_langganan
        ORDER BY harga_bulanan ASC
    ")->fetch_all(MYSQLI_ASSOC);

    // Hitung jumlah mitra aktif & total transaksi per paket
    foreach ($paket as &$p) {
        $idPaket = (int) $p['id_paket'];
        $aktif   = $conn->query("
            SELECT COUNT(DISTINCT id_tenant) AS total
            FROM langganan_tenant
            WHERE id_paket = $idPaket AND status_bayar = 'lunas' AND tgl_berakhir >= CURDATE()
        ")->fetch_assoc();
        $trx     = $conn->query("
            SELECT COUNT(*) AS total
            FROM langganan_tenant
            WHERE id_paket = $idPaket
        ")->fetch_assoc();

        $p['jml_pelanggan'] = (int) $aktif['total'];
        $p['jml_transaksi'] = (int) $trx['total'];
    }
    unset($p);

    $tenants = $conn->query("
        SELECT t.id_tenant, t.nama_usaha, t.alamat_kebun, t.status_akun, t.created_at,
               u.id_user, u.nama_lengkap, u.username, u.no_hp
        FROM tenants t
        LEFT JOIN users u ON u.id_tenant = t.id_tenant AND u.role = 'petani'
        WHERE t.id_tenant != 1
        ORDER BY t.id_tenant DESC
    ")->fetch_all(MYSQLI_ASSOC);

    // Lengkapi tiap mitra dengan jumlah ruang, perangkat, dan paket aktif terbaru
    $todayTs = strtotime(date('Y-m-d'));
    foreach ($tenants as &$t) {
        $idTenant = (int) $t['id_tenant'];

        $cntRuang = $conn->query("
            SELECT COUNT(*) AS total
            FROM ruang_budidaya
            WHERE id_tenant = $idTenant
        ")->fetch_assoc();

        $cntDevice = $conn->query("
            SELECT COUNT(*) AS total
            FROM perangkat_iot d
            INNER JOIN ruang_budidaya r ON r.id_ruang = d.id_ruang
            WHERE r.id_tenant = $idTenant
        ")->fetch_assoc();

        $quota = get_tenant_active_quota($conn, $idTenant);

        // Jika belum ada yang lunas (misal masih pending), ambil info paket dari transaksi terakhir
        $lastTrx = null;
        if (!$quota) {
            $lastTrx = $conn->query("
                SELECT l.id_paket, p.nama_paket, p.maks_ruang, p.maks_perangkat
                FROM langganan_tenant l
                INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
                WHERE l.id_tenant = $idTenant
                ORDER BY l.id_langganan DESC
                LIMIT 1
            ")->fetch_assoc();
        }

        $t['jml_ruang']      = (int) $cntRuang['total'];
        $t['jml_perangkat']  = (int) $cntDevice['total'];
        $t['id_langganan']   = $quota['id_langganan'] ?? null;
        $t['kode_invoice']   = $quota['kode_invoice'] ?? null;
        $t['tgl_mulai']      = $quota['tgl_mulai'] ?? null;
        $t['tgl_berakhir']   = $quota['tgl_berakhir'] ?? null;
        $t['sisa_hari']      = $quota ? (int) floor((strtotime($quota['tgl_berakhir']) - $todayTs) / 86400) : null;
        $t['id_paket']       = $quota['id_paket'] ?? ($lastTrx['id_paket'] ?? null);
        $t['nama_paket']     = $quota['nama_paket'] ?? ($lastTrx['nama_paket'] ?? null);
        $t['harga_bulanan']  = $quota['harga_bulanan'] ?? null;
        $t['maks_ruang']     = $quota['maks_ruang'] ?? ($lastTrx['maks_ruang'] ?? null);
        $t['maks_perangkat'] = $quota['maks_perangkat'] ?? ($lastTrx['maks_perangkat'] ?? null);
    }
    unset($t);

    json_response('success', 'Data tenant & verifikasi berhasil dimuat.', [
        'transaksi' => $transaksi,
        'paket'     => $paket,
        'tenants'   => $tenants,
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

        $trx = $conn->query("
            SELECT l.id_langganan, l.id_tenant, l.status_bayar, t.nama_usaha
            FROM langganan_tenant l
            INNER JOIN tenants t ON t.id_tenant = l.id_tenant
            WHERE l.id_langganan = $idLangganan
            LIMIT 1
        ")->fetch_assoc();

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
            $conn->query("
                UPDATE langganan_tenant
                SET status_bayar = 'lunas',
                    tgl_mulai = CURDATE(),
                    tgl_berakhir = DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                WHERE id_langganan = $idLangganan
            ");

            $conn->query("UPDATE tenants SET status_akun = 'aktif' WHERE id_tenant = $idTenant");

            $hasRoom = (int) $conn->query("SELECT COUNT(*) AS total FROM ruang_budidaya WHERE id_tenant = $idTenant")->fetch_assoc()['total'] > 0;

            $createdRoomId = null;
            if (!$hasRoom) {
                $namaRuangAwal = $conn->real_escape_string('Kumbung Utama - ' . $namaUsaha);
                $ketAwal       = 'Ruang budidaya awal otomatis dibuat saat aktivasi akun mitra.';

                $conn->query("
                    INSERT INTO ruang_budidaya (id_tenant, nama_ruang, kapasitas_baglog, luas_m2, keterangan)
                    VALUES ($idTenant, '$namaRuangAwal', 500, 36.00, '$ketAwal')
                ");
                $createdRoomId = (int) $conn->insert_id;

                $conn->query("
                    INSERT INTO konfigurasi_iklim (id_ruang, mode_sistem, suhu_min, suhu_max, lembab_min, lembab_max)
                    VALUES ($createdRoomId, 'otomatis', 24.0, 28.0, 80.0, 90.0)
                ");

                $initialSn  = 'THUB-T' . $idTenant . '-01';
                $initialKey = 'tk_live_' . bin2hex(random_bytes(16));
                $conn->query("
                    INSERT INTO perangkat_iot (id_ruang, serial_number, api_key, ip_address, status_koneksi, ping_terakhir)
                    VALUES ($createdRoomId, '$initialSn', '$initialKey', '0.0.0.0', 'offline', NOW())
                ");
                $initialDeviceId = (int) $conn->insert_id;

                $conn->query("
                    INSERT INTO aktuator (id_perangkat, nama_aktuator, jenis, status)
                    VALUES
                        ($initialDeviceId, 'Pengabut Embun A1', 'mist', 'OFF'),
                        ($initialDeviceId, 'Kipas Sirkulasi A1', 'kipas', 'OFF')
                ");
            }

            $conn->commit();
            json_response('success', "Mitra '{$namaUsaha}' berhasil diaktifkan! Ruang awal & 1 unit TiramHub awal telah disiapkan.", [
                'id_tenant'       => $idTenant,
                'created_room_id' => $createdRoomId,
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

        $row = $conn->query("SELECT id_tenant FROM langganan_tenant WHERE id_langganan = $idLangganan LIMIT 1")->fetch_assoc();
        if (!$row) {
            json_response('error', 'Transaksi tidak ditemukan.', null, 404);
        }

        $idTenant = (int) $row['id_tenant'];
        $conn->begin_transaction();
        try {
            $conn->query("UPDATE langganan_tenant SET status_bayar = 'expired' WHERE id_langganan = $idLangganan");
            $conn->query("UPDATE tenants SET status_akun = 'nonaktif' WHERE id_tenant = $idTenant");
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
        $conn->query("UPDATE tenants SET status_akun = '$newStatus' WHERE id_tenant = $idTenant");
        json_response('success', 'Status akun mitra diubah menjadi ' . strtoupper($newStatus) . '.');
        break;

    case 'perpanjang':
        $idTenant = (int) ($input['id_tenant'] ?? 0);
        $idPaket  = (int) ($input['id_paket'] ?? 0);
        $bulan    = max(1, min(12, (int) ($input['bulan'] ?? 1)));

        if ($idTenant <= 1 || $idPaket <= 0) {
            json_response('error', 'Mitra atau paket tidak valid.', null, 422);
        }

        $paket  = $conn->query("SELECT harga_bulanan, nama_paket FROM paket_langganan WHERE id_paket = $idPaket LIMIT 1")->fetch_assoc();
        $tenant = $conn->query("SELECT nama_usaha FROM tenants WHERE id_tenant = $idTenant LIMIT 1")->fetch_assoc();
        if (!$paket || !$tenant) {
            json_response('error', 'Data mitra atau paket tidak ditemukan.', null, 404);
        }

        $quota    = get_tenant_active_quota($conn, $idTenant);
        $today    = date('Y-m-d');
        $mulai    = ($quota && $quota['tgl_berakhir'] >= $today)
            ? date('Y-m-d', strtotime($quota['tgl_berakhir'] . ' +1 day'))
            : $today;
        $berakhir = date('Y-m-d', strtotime($mulai . ' +' . (30 * $bulan) . ' days'));
        $total    = (int) $paket['harga_bulanan'] * $bulan;
        $invoice  = generate_invoice_code($conn);

        $conn->begin_transaction();
        try {
            $conn->query("
                INSERT INTO langganan_tenant (id_tenant, id_paket, kode_invoice, tgl_mulai, tgl_berakhir, total_bayar, bukti_transfer, status_bayar)
                VALUES ($idTenant, $idPaket, '$invoice', '$mulai', '$berakhir', $total, '-', 'lunas')
            ");
            $conn->query("UPDATE tenants SET status_akun = 'aktif' WHERE id_tenant = $idTenant");
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal memperpanjang langganan: ' . $e->getMessage(), null, 500);
        }

        json_response('success', "Langganan {$tenant['nama_usaha']} diperpanjang hingga " . date('d M Y', strtotime($berakhir)) . " ({$invoice}).", [
            'kode_invoice' => $invoice,
            'tgl_berakhir' => $berakhir,
        ]);
        break;

    case 'save_paket':
        $idPaket       = (int) ($input['id_paket'] ?? 0);
        $namaPaket     = $conn->real_escape_string(trim($input['nama_paket'] ?? ''));
        $hargaBulanan  = (int) ($input['harga_bulanan'] ?? 0);
        $maksRuang     = (int) ($input['maks_ruang'] ?? 1);
        $maksPerangkat = (int) ($input['maks_perangkat'] ?? 1);

        if ($namaPaket === '' || $hargaBulanan <= 0 || $maksRuang <= 0 || $maksPerangkat <= 0) {
            json_response('error', 'Data paket langganan tidak lengkap.', null, 422);
        }

        if ($idPaket > 0) {
            $conn->query("
                UPDATE paket_langganan
                SET nama_paket = '$namaPaket', harga_bulanan = $hargaBulanan, maks_ruang = $maksRuang, maks_perangkat = $maksPerangkat
                WHERE id_paket = $idPaket
            ");
        } else {
            $conn->query("
                INSERT INTO paket_langganan (nama_paket, harga_bulanan, maks_ruang, maks_perangkat)
                VALUES ('$namaPaket', $hargaBulanan, $maksRuang, $maksPerangkat)
            ");
        }
        json_response('success', 'Paket langganan berhasil disimpan.');
        break;

    case 'delete_paket':
        $idPaket = (int) ($input['id_paket'] ?? 0);
        if ($idPaket <= 0) {
            json_response('error', 'ID paket tidak valid.', null, 422);
        }
        $used = (int) $conn->query("SELECT COUNT(*) AS total FROM langganan_tenant WHERE id_paket = $idPaket")->fetch_assoc()['total'];
        if ($used > 0) {
            json_response('error', 'Paket sudah dipakai di riwayat transaksi sehingga tidak bisa dihapus.', null, 409);
        }
        $conn->query("DELETE FROM paket_langganan WHERE id_paket = $idPaket");
        json_response('success', 'Paket langganan berhasil dihapus.');
        break;

    default:
        json_response('error', 'Aksi tidak dikenal.', null, 400);
}
