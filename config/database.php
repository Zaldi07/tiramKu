<?php
// Koneksi database MySQLi untuk aplikasi TiramKu
date_default_timezone_set('Asia/Jakarta');

$host   = '127.0.0.1';
$user   = 'root';
$pass   = '';
$dbname = 'db_tiramku';
$port   = 3306;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $dbname, $port);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
    if (php_sapi_name() !== 'cli' && str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Koneksi database gagal. Pastikan MySQL Laragon aktif.',
            'data'    => null
        ]);
        exit;
    }
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
}

// Kirim respons JSON standar
function json_response(string $status, string $message, $data = null, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'  => $status,
        'message' => $message,
        'data'    => $data ?? (object)[]
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Ambil body request (support JSON maupun form POST biasa)
function get_request_data(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    return $_POST;
}

// Tandai perangkat offline otomatis kalau tidak ada ping lebih dari 15 detik
function run_heartbeat_watchdog(mysqli $conn): void
{
    $sql = "
        UPDATE perangkat_iot
        SET status_koneksi = 'offline'
        WHERE status_koneksi = 'online'
          AND TIMESTAMPDIFF(SECOND, ping_terakhir, NOW()) > 15
    ";
    $conn->query($sql);
}

// Ambil paket langganan terakhir yang statusnya lunas untuk tenant tertentu
function get_tenant_active_quota(mysqli $conn, int $idTenant): ?array
{
    $sql = "
        SELECT
            l.id_langganan,
            l.kode_invoice,
            l.tgl_mulai,
            l.tgl_berakhir,
            l.total_bayar,
            l.status_bayar,
            p.id_paket,
            p.nama_paket,
            p.harga_bulanan,
            p.maks_ruang,
            p.maks_perangkat
        FROM langganan_tenant l
        INNER JOIN paket_langganan p ON p.id_paket = l.id_paket
        WHERE l.id_tenant = ?
          AND l.status_bayar = 'lunas'
        ORDER BY l.tgl_berakhir DESC, l.id_langganan DESC
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $idTenant);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $res ?: null;
}
