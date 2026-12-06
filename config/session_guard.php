<?php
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

$idUserSession = (int) $_SESSION['id_user'];
$CURRENT_USER = $conn->query("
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
    WHERE u.id_user = $idUserSession
    LIMIT 1
")->fetch_assoc();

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

// Validasi status akun dan masa aktif langganan pada setiap request petani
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
            $idLanggananExp = (int) $ACTIVE_QUOTA['id_langganan'];
            $conn->query("UPDATE langganan_tenant SET status_bayar = 'expired' WHERE id_langganan = $idLanggananExp");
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

function get_pending_verifikasi_count(mysqli $conn): int
{
    $row = $conn->query("SELECT COUNT(*) AS total FROM langganan_tenant WHERE status_bayar = 'menunggu'")->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

function get_offline_device_count(mysqli $conn): int
{
    run_heartbeat_watchdog($conn);
    $row = $conn->query("SELECT COUNT(*) AS total FROM perangkat_iot WHERE status_koneksi = 'offline'")->fetch_assoc();
    return (int) ($row['total'] ?? 0);
}

function get_expiring_subscription_count(mysqli $conn): int
{
    $batas = date('Y-m-d', strtotime('+7 days'));
    $res   = $conn->query("SELECT id_tenant FROM tenants WHERE id_tenant != 1 AND status_akun = 'aktif'");
    $total = 0;

    while ($row = $res->fetch_assoc()) {
        $quota = get_tenant_active_quota($conn, (int) $row['id_tenant']);
        if ($quota && $quota['tgl_berakhir'] <= $batas) {
            $total++;
        }
    }

    return $total;
}

function get_h7_baglog_count(mysqli $conn, int $idTenant): int
{
    $row = $conn->query("
        SELECT COUNT(*) AS total
        FROM batch_baglog b
        INNER JOIN ruang_budidaya r ON r.id_ruang = b.id_ruang
        WHERE r.id_tenant = $idTenant
          AND b.status_batch != 'afkir'
          AND DATEDIFF(b.estimasi_akhir, CURDATE()) <= 7
    ")->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}
