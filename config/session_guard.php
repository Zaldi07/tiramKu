<?php
// Cek sesi login, status akun tenant, dan masa berlaku paket langganan
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

$isApiRequest = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');

if (empty($_SESSION['id_user']) || empty($_SESSION['id_tenant']) || empty($_SESSION['role'])) {
    if ($isApiRequest) {
        json_response('error', 'Sesi login telah berakhir. Silakan login kembali.', null, 401);
    }
    header('Location: login.html');
    exit;
}

// Ambil data terbaru user & tenant dari database
$sql = "
    SELECT
        u.id_user,
        u.id_tenant,
        u.nama_lengkap,
        u.username,
        u.no_hp,
        u.role,
        t.nama_usaha,
        t.alamat_kebun,
        t.status_akun
    FROM users u
    INNER JOIN tenants t ON t.id_tenant = u.id_tenant
    WHERE u.id_user = ?
    LIMIT 1
";
$idUserSession = (int) $_SESSION['id_user'];
$stmtGuard = $conn->prepare($sql);
$stmtGuard->bind_param('i', $idUserSession);
$stmtGuard->execute();
$CURRENT_USER = $stmtGuard->get_result()->fetch_assoc();
$stmtGuard->close();

if (!$CURRENT_USER) {
    session_destroy();
    if ($isApiRequest) {
        json_response('error', 'Akun tidak ditemukan.', null, 401);
    }
    header('Location: login.html');
    exit;
}

$_SESSION['id_tenant']    = (int) $CURRENT_USER['id_tenant'];
$_SESSION['role']         = $CURRENT_USER['role'];
$_SESSION['nama_lengkap'] = $CURRENT_USER['nama_lengkap'];
$_SESSION['nama_usaha']   = $CURRENT_USER['nama_usaha'];

$ACTIVE_QUOTA = null;

// Untuk petani, pastikan akun sudah aktif dan langganan belum expired
if ($CURRENT_USER['role'] === 'petani') {
    if ($CURRENT_USER['status_akun'] !== 'aktif') {
        session_destroy();
        $msg = $CURRENT_USER['status_akun'] === 'pending'
            ? 'Akun mitra kebun Anda masih menunggu verifikasi pembayaran oleh Admin.'
            : 'Akun mitra kebun Anda sedang dinonaktifkan. Hubungi Admin TiramKu.';
        if ($isApiRequest) {
            json_response('error', $msg, null, 403);
        }
        header('Location: login.html?err=' . urlencode($msg));
        exit;
    }

    $ACTIVE_QUOTA = get_tenant_active_quota($conn, (int) $CURRENT_USER['id_tenant']);
    if (!$ACTIVE_QUOTA || $ACTIVE_QUOTA['tgl_berakhir'] < date('Y-m-d')) {
        if ($ACTIVE_QUOTA && $ACTIVE_QUOTA['tgl_berakhir'] < date('Y-m-d')) {
            $stmtExp = $conn->prepare("UPDATE langganan_tenant SET status_bayar = 'expired' WHERE id_langganan = ?");
            $stmtExp->bind_param('i', $ACTIVE_QUOTA['id_langganan']);
            $stmtExp->execute();
            $stmtExp->close();
        }
        session_destroy();
        $msg = 'Masa aktif paket langganan Anda telah berakhir. Silakan hubungi Admin untuk perpanjangan.';
        if ($isApiRequest) {
            json_response('error', $msg, null, 403);
        }
        header('Location: login.html?err=' . urlencode($msg));
        exit;
    }
}

// Batasi akses halaman/API berdasarkan role
function require_role(string $role): void
{
    global $isApiRequest;
    if (($_SESSION['role'] ?? '') !== $role) {
        if ($isApiRequest) {
            json_response('error', 'Akses ditolak. Khusus role ' . $role . '.', null, 403);
        }
        header('Location: dashboard.php');
        exit;
    }
}

// Jumlah pembayaran pending untuk badge menu Admin
function get_pending_verifikasi_count(mysqli $conn): int
{
    $sql = "SELECT COUNT(*) AS total FROM langganan_tenant WHERE status_bayar = 'menunggu'";
    $row = $conn->query($sql)->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

// Jumlah baglog yang mendekati masa afkir (H-7) untuk badge menu Petani
function get_h7_baglog_count(mysqli $conn, int $idTenant): int
{
    $sql = "
        SELECT COUNT(*) AS total
        FROM batch_baglog b
        INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
        WHERE r.id_tenant = ?
          AND b.status_batch != 'afkir'
          AND DATEDIFF(b.estimasi_akhir, CURDATE()) <= 7
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $idTenant);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($row['total'] ?? 0);
}
