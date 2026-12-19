<?php
/**
 * Koneksi Database PDO (MySQL / MariaDB)
 * Mendukung konfigurasi via environment variable (.env / Azure App Settings)
 * serta default lokal Laragon.
 */

declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Mengembalikan instance PDO tunggal (singleton per request)
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env_value('DB_HOST', '127.0.0.1');
    $port = env_value('DB_PORT', '3306');
    $dbName = env_value('DB_NAME', 'portal_pendaftaran');
    $username = env_value('DB_USER', 'root');
    $password = env_value('DB_PASS', '');
    $charset = 'utf8mb4';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbName, $charset);

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ];

    // Opsional SSL CA untuk Azure Database for MySQL Flexible Server
    $sslCa = env_value('DB_SSL_CA', '');
    if ($sslCa !== '' && is_file($sslCa)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[DB Connection Error] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        http_response_code(503);
        exit('Layanan database sedang tidak tersedia. Silakan periksa konfigurasi koneksi.');
    }
}
