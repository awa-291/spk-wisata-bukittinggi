<?php
$dbHost = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? null) ?: ($_SERVER['DB_HOST'] ?? null) ?: 'localhost';
$dbPort = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? null) ?: ($_SERVER['DB_PORT'] ?? null) ?: '3306';
$dbName = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? null) ?: ($_SERVER['DB_NAME'] ?? null) ?: 'spk_wisata_saw';
$dbUser = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? null) ?: ($_SERVER['DB_USER'] ?? null) ?: 'root';
$dbPass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? null) ?: ($_SERVER['DB_PASS'] ?? null) ?: '';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db(): PDO {
    static $pdo = null;
    global $dbHost, $dbPort, $dbName, $dbUser, $dbPass;
    if ($pdo === null) {
        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if ($dbHost !== 'localhost' && $dbHost !== '127.0.0.1') {
            $sslAttr = defined('Pdo\Mysql::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
            $options[$sslAttr] = '/etc/ssl/certs/ca-certificates.crt';
        }
        $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    }
    return $pdo;
}

function e(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function cek_login_admin(): void {
    if (empty($_SESSION['admin_logged_in']) && empty($_SESSION['id_pengelola'])) {
        redirect('login.php');
    }
}

define('APP_SECRET', getenv('APP_SECRET') ?: 'spk_bukittinggi_2026_secret_key');

function set_admin_auth(string $nama = 'Pengelola'): void {
    $payload = base64_encode(json_encode(['nama' => $nama, 'exp' => time() + 86400]));
    $sig = hash_hmac('sha256', $payload, APP_SECRET);
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie('spk_admin_auth', $payload . '.' . $sig, [
        'expires'  => time() + 86400,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_nama'] = $nama;
}

function is_admin_logged_in(): bool {
    if (!empty($_SESSION['admin_logged_in'])) return true;
    $cookie = $_COOKIE['spk_admin_auth'] ?? '';
    if (!str_contains($cookie, '.')) return false;
    [$payload, $sig] = explode('.', $cookie, 2);
    if (!hash_equals(hash_hmac('sha256', $payload, APP_SECRET), $sig)) return false;
    $data = json_decode(base64_decode($payload), true);
    if (!is_array($data) || ($data['exp'] ?? 0) < time()) return false;
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_nama'] = $data['nama'] ?? 'Pengelola';
    return true;
}

function clear_admin_auth(): void {
    setcookie('spk_admin_auth', '', ['expires' => time() - 3600, 'path' => '/']);
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
}

function cek_login_admin(): void {
    if (!is_admin_logged_in()) {
        redirect('login.php');
    }
}