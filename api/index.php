<?php
// ============================================================================
// VERCEL PHP FRONT CONTROLLER — SI-RT UNEJ
// Menjalankan seluruh file PHP asli dari root C:\laragon\www\RT di Vercel
// ============================================================================
$root = dirname(__DIR__);
chdir($root);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uriPath = rawurldecode($uriPath ?: '/');
$cleanPath = ltrim($uriPath, '/');

// Default route ke index.php
if ($cleanPath === '' || $cleanPath === 'api/index.php') {
    $cleanPath = 'index.php';
}

// Shortcut /public -> public_permintaan.php
if ($cleanPath === 'public') {
    $cleanPath = 'public_permintaan.php';
}

$target = realpath($root . DIRECTORY_SEPARATOR . $cleanPath);

// Pastikan file berada di dalam root project dan berekstensi .php
if ($target && str_starts_with($target, realpath($root)) && is_file($target) && strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'php') {
    $_SERVER['SCRIPT_NAME'] = '/' . $cleanPath;
    $_SERVER['PHP_SELF']    = '/' . $cleanPath;
    require $target;
    exit;
}

http_response_code(404);
echo "404 Not Found: " . htmlspecialchars($cleanPath);
