<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET' && $action === 'paket') {
    $list = $conn->query("
        SELECT id_paket, nama_paket, harga_bulanan, maks_ruang, maks_perangkat
        FROM paket_langganan
        ORDER BY harga_bulanan ASC
    ")->fetch_all(MYSQLI_ASSOC);

    json_response('success', 'Daftar paket langganan berhasil dimuat.', ['paket' => $list]);
}

if ($method !== 'POST') {
    json_response('error', 'Metode HTTP tidak diizinkan.', null, 405);
}

$input = get_request_data();
if (empty($action)) {
    $action = $input['action'] ?? '';
}

switch ($action) {
    case 'login':
        $username = $conn->real_escape_string(trim($input['username'] ?? ''));
        $password = $input['password'] ?? '';

        if ($username === '' || $password === '') {
            json_response('error', 'Username dan password wajib diisi.', null, 422);
        }

        $user = $conn->query("
            SELECT
                u.id_user,
                u.id_tenant,
                u.nama_lengkap,
                u.username,
                u.password,
                u.no_hp,
                u.role,
                t.nama_usaha,
                t.status_akun
            FROM users u
            INNER JOIN tenants t ON t.id_tenant = u.id_tenant
            WHERE u.username = '$username'
            LIMIT 1
        ")->fetch_assoc();

        if (!$user || !password_verify($password, $user['password'])) {
            json_response('error', 'Username atau password tidak sesuai.', null, 401);
        }

        if ($user['role'] === 'petani') {
            if ($user['status_akun'] === 'pending') {
                json_response('error', 'Akun Anda masih berstatus PENDING. Menunggu verifikasi bukti transfer oleh Admin.', null, 403);
            }
            if ($user['status_akun'] === 'nonaktif') {
                json_response('error', 'Akun mitra kebun Anda sedang dinonaktifkan. Hubungi Admin.', null, 403);
            }
            $quota = get_tenant_active_quota($conn, (int) $user['id_tenant']);
            if (!$quota || $quota['tgl_berakhir'] < date('Y-m-d')) {
                json_response('error', 'Paket langganan Anda sudah kedaluwarsa. Hubungi Admin untuk perpanjangan.', null, 403);
            }
        }

        session_regenerate_id(true);
        $_SESSION['id_user']      = (int) $user['id_user'];
        $_SESSION['id_tenant']    = (int) $user['id_tenant'];
        $_SESSION['role']         = $user['role'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['nama_usaha']   = $user['nama_usaha'];

        json_response('success', 'Login berhasil! Mengalihkan ke dashboard...', [
            'role'     => $user['role'],
            'redirect' => 'dashboard.php'
        ]);
        break;

    case 'register':
        $namaLengkap = $conn->real_escape_string(trim($_POST['nama_lengkap'] ?? ''));
        $namaUsaha   = $conn->real_escape_string(trim($_POST['nama_usaha'] ?? ''));
        $alamatKebun = $conn->real_escape_string(trim($_POST['alamat_kebun'] ?? ''));
        $noHp        = $conn->real_escape_string(trim($_POST['no_hp'] ?? ''));
        $username    = $conn->real_escape_string(trim($_POST['username'] ?? ''));
        $password    = $_POST['password'] ?? '';
        $idPaket     = (int) ($_POST['id_paket'] ?? 0);

        if ($namaLengkap === '' || $namaUsaha === '' || $alamatKebun === '' || $noHp === '' || $username === '' || $password === '' || $idPaket <= 0) {
            json_response('error', 'Semua kolom registrasi dan pilihan paket wajib diisi.', null, 422);
        }
        if (strlen($password) < 6) {
            json_response('error', 'Password minimal 6 karakter.', null, 422);
        }

        $paket = $conn->query("SELECT id_paket, nama_paket, harga_bulanan FROM paket_langganan WHERE id_paket = $idPaket LIMIT 1")->fetch_assoc();
        if (!$paket) {
            json_response('error', 'Paket langganan yang dipilih tidak valid.', null, 422);
        }

        $cekUser = $conn->query("SELECT id_user FROM users WHERE username = '$username' LIMIT 1");
        if ($cekUser->num_rows > 0) {
            json_response('error', 'Username sudah digunakan. Silakan pilih username lain.', null, 409);
        }

        // Validasi MIME asli dan batas ukuran 2 MB untuk file bukti transfer
        if (!isset($_FILES['bukti_transfer']) || $_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK) {
            json_response('error', 'File gambar bukti transfer wajib diunggah.', null, 422);
        }

        $file = $_FILES['bukti_transfer'];
        if ($file['size'] > 2 * 1024 * 1024) {
            json_response('error', 'Ukuran gambar bukti transfer maksimal 2 MB.', null, 422);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];
        if (!isset($allowedMimes[$mime])) {
            json_response('error', 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.', null, 422);
        }

        $uploadDir = __DIR__ . '/../assets/uploads/bukti/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext      = $allowedMimes[$mime];
        $fileName = 'bukti_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = $uploadDir . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            json_response('error', 'Gagal menyimpan file bukti transfer ke server.', null, 500);
        }

        $kodeInvoice  = 'INV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $passwordHash = $conn->real_escape_string(password_hash($password, PASSWORD_BCRYPT));
        $tglMulai     = date('Y-m-d');
        $tglBerakhir  = date('Y-m-d', strtotime('+30 days'));
        $totalBayar   = (int) $paket['harga_bulanan'];

        $conn->begin_transaction();
        try {
            $conn->query("INSERT INTO tenants (nama_usaha, alamat_kebun, status_akun) VALUES ('$namaUsaha', '$alamatKebun', 'pending')");
            $idTenant = (int) $conn->insert_id;

            $conn->query("
                INSERT INTO users (id_tenant, nama_lengkap, username, password, no_hp, role)
                VALUES ($idTenant, '$namaLengkap', '$username', '$passwordHash', '$noHp', 'petani')
            ");

            $conn->query("
                INSERT INTO langganan_tenant
                    (id_tenant, id_paket, kode_invoice, tgl_mulai, tgl_berakhir, total_bayar, bukti_transfer, status_bayar)
                VALUES ($idTenant, $idPaket, '$kodeInvoice', '$tglMulai', '$tglBerakhir', $totalBayar, '$fileName', 'menunggu')
            ");

            $conn->commit();
            json_response('success', 'Registrasi berhasil! Invoice ' . $kodeInvoice . ' menunggu verifikasi Admin.', [
                'kode_invoice' => $kodeInvoice
            ], 201);
        } catch (Throwable $e) {
            $conn->rollback();
            if (file_exists($destPath)) {
                @unlink($destPath);
            }
            json_response('error', 'Registrasi gagal: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'logout':
        session_unset();
        session_destroy();
        json_response('success', 'Anda telah keluar dari sistem.', ['redirect' => 'login.html']);
        break;

    case 'update_profile':
        if (empty($_SESSION['id_user'])) {
            json_response('error', 'Unauthorized.', null, 401);
        }
        $idUser      = (int) $_SESSION['id_user'];
        $idTenant    = (int) $_SESSION['id_tenant'];
        $namaLengkap = $conn->real_escape_string(trim($input['nama_lengkap'] ?? ''));
        $noHp        = $conn->real_escape_string(trim($input['no_hp'] ?? ''));
        $namaUsaha   = $conn->real_escape_string(trim($input['nama_usaha'] ?? ''));
        $alamatKebun = $conn->real_escape_string(trim($input['alamat_kebun'] ?? ''));

        if ($namaLengkap === '' || $noHp === '') {
            json_response('error', 'Nama lengkap dan No. HP wajib diisi.', null, 422);
        }

        $conn->begin_transaction();
        try {
            $conn->query("UPDATE users SET nama_lengkap = '$namaLengkap', no_hp = '$noHp' WHERE id_user = $idUser");

            if ($namaUsaha !== '' && $alamatKebun !== '') {
                $conn->query("UPDATE tenants SET nama_usaha = '$namaUsaha', alamat_kebun = '$alamatKebun' WHERE id_tenant = $idTenant");
                $_SESSION['nama_usaha'] = trim($input['nama_usaha']);
            }
            $_SESSION['nama_lengkap'] = trim($input['nama_lengkap']);
            $conn->commit();
            json_response('success', 'Profil berhasil diperbarui.');
        } catch (Throwable $e) {
            $conn->rollback();
            json_response('error', 'Gagal memperbarui profil: ' . $e->getMessage(), null, 500);
        }
        break;

    case 'change_password':
        if (empty($_SESSION['id_user'])) {
            json_response('error', 'Unauthorized.', null, 401);
        }
        $idUser      = (int) $_SESSION['id_user'];
        $oldPassword = $input['old_password'] ?? '';
        $newPassword = $input['new_password'] ?? '';

        if (strlen($newPassword) < 6) {
            json_response('error', 'Password baru minimal 6 karakter.', null, 422);
        }

        $row = $conn->query("SELECT password FROM users WHERE id_user = $idUser LIMIT 1")->fetch_assoc();
        if (!$row || !password_verify($oldPassword, $row['password'])) {
            json_response('error', 'Password lama tidak sesuai.', null, 400);
        }

        $newHash = $conn->real_escape_string(password_hash($newPassword, PASSWORD_BCRYPT));
        $conn->query("UPDATE users SET password = '$newHash' WHERE id_user = $idUser");

        json_response('success', 'Password berhasil diubah.');
        break;

    default:
        json_response('error', 'Aksi autentikasi tidak dikenal.', null, 400);
}
