<?php
// ============================================================================
// KONEKSI DATABASE SI-RT (OTOMATIS MENDUKUNG LARAGON LOKAL & TiDB CLOUD VERCEL)
// ============================================================================
$host = getenv('DB_HOST') ?: "localhost";
$port = (int)(getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS');
if ($pass === false) {
    $pass = "";
}
$db   = getenv('DB_NAME') ?: "si_rt";

$use_tls = (strtolower((string)getenv('DB_TLS')) === 'true') || (stripos($host, 'tidbcloud.com') !== false);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_init();

if ($use_tls) {
    mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 6);
    mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
    mysqli_ssl_set($conn, null, null, null, null, null);
    $ok = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port, null, MYSQLI_CLIENT_SSL);
} else {
    $ok = @mysqli_real_connect($conn, $host, $user, $pass, $db, $port);
}

if (!$ok || !$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// ============================================================================
// STATELESS SIGNED COOKIE SESSION HELPER (UNTUK VERCEL SERVERLESS)
// ============================================================================
if (!function_exists('sirt_cookie_secret')) {
    function sirt_cookie_secret() {
        return getenv('SESSION_SECRET') ?: 'sirt-unej-php-vercel-secret-2026';
    }
}

if (!function_exists('sirt_set_auth_cookie')) {
    function sirt_set_auth_cookie($user, $nama_lengkap, $role) {
        $payload = base64_encode(json_encode([
            'user' => $user,
            'nama_lengkap' => $nama_lengkap,
            'role' => $role,
            'exp' => time() + (86400 * 7)
        ]));
        $sig = hash_hmac('sha256', $payload, sirt_cookie_secret());
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie('sirt_auth', $payload . '.' . $sig, [
            'expires' => time() + (86400 * 7),
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax'
        ]);
    }
}

if (!function_exists('sirt_clear_auth_cookie')) {
    function sirt_clear_auth_cookie() {
        setcookie('sirt_auth', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
}

if (!function_exists('sirt_restore_session_from_cookie')) {
    function sirt_restore_session_from_cookie() {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (!empty($_SESSION['login'])) {
            return;
        }
        if (empty($_COOKIE['sirt_auth'])) {
            return;
        }
        $parts = explode('.', $_COOKIE['sirt_auth'], 2);
        if (count($parts) !== 2) {
            return;
        }
        $expected = hash_hmac('sha256', $parts[0], sirt_cookie_secret());
        if (!hash_equals($expected, $parts[1])) {
            return;
        }
        $data = json_decode(base64_decode($parts[0]), true);
        if (is_array($data) && !empty($data['user']) && (!isset($data['exp']) || $data['exp'] >= time())) {
            $_SESSION['login'] = true;
            $_SESSION['user'] = $data['user'];
            $_SESSION['nama_lengkap'] = $data['nama_lengkap'] ?? 'Administrator';
            $_SESSION['role'] = $data['role'] ?? 'admin';
        }
    }
}

// Load Helper Pagination
if (file_exists(__DIR__ . '/pagination.php')) {
    require_once __DIR__ . '/pagination.php';
}

// Load Helper Notifikasi & Log Aktivitas Transaksi
if (file_exists(__DIR__ . '/notifikasi_helper.php')) {
    require_once __DIR__ . '/notifikasi_helper.php';
}
?>
