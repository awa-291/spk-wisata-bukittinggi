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