<?php
/**
 * Konfigurasi Aplikasi & Deteksi Environment (Laragon / Linux / Azure WAF)
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

/**
 * Muat file .env sederhana jika tersedia (tanpa library eksternal)
 */
$envFile = BASE_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            $val = trim($val, "\"'");
            if ($key !== '' && getenv($key) === false) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }
}

/**
 * Helper membaca environment variable dengan nilai default
 */
function env_value(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val === false) {
        return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
    return (string) $val;
}

define('APP_NAME', env_value('APP_NAME', 'Portal Pendaftaran Online'));
define('APP_INSTITUTION', env_value('APP_INSTITUTION', 'Panitia Seleksi Penerimaan Peserta Baru'));
define('APP_PERIODE', env_value('APP_PERIODE', 'Gelombang 1 - 2026/2027'));
define('APP_PERIODE_DATES', env_value('APP_PERIODE_DATES', '1 November 2026 – 31 Januari 2027'));
define('APP_ENV', env_value('APP_ENV', 'local'));
define('APP_TIMEZONE', env_value('APP_TIMEZONE', 'Asia/Jakarta'));

date_default_timezone_set(APP_TIMEZONE);

/**
 * Deteksi apakah request datang melalui HTTPS (mendukung Azure Application Gateway / Reverse Proxy)
 */
function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') {
            return true;
        }
    }
    if (!empty($_SERVER['HTTP_X_ARR_SSL'])) {
        return true;
    }
    return false;
}

/**
 * Hitung BASE_URL secara dinamis agar kompatibel di:
 * - http://portal-pendaftaran.test
 * - http://Portal_pendaftaran.test
 * - http://localhost/Portal_pendaftaran
 * - Reverse proxy / Azure Application Gateway / Azure App Service
 */
function detect_base_url(): string
{
    $configured = env_value('APP_URL', '');
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    if (PHP_SAPI === 'cli') {
        return '';
    }

    $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $baseDir = realpath(BASE_PATH);

    if ($docRoot !== false && $baseDir !== false) {
        $docRootNorm = str_replace('\\', '/', $docRoot);
        $baseDirNorm = str_replace('\\', '/', $baseDir);
        if (strcasecmp($docRootNorm, $baseDirNorm) === 0) {
            return '';
        }
        if (stripos($baseDirNorm, $docRootNorm . '/') === 0) {
            $rel = substr($baseDirNorm, strlen($docRootNorm));
            return rtrim($rel, '/');
        }
    }

    return '';
}

define('BASE_URL', detect_base_url());
define('UPLOAD_DIR', BASE_PATH . '/uploads/dokumen');
define('LOG_FILE', BASE_PATH . '/logs/app.log');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
define('SESSION_IDLE_TIMEOUT', 1800); // 30 menit

/**
 * Daftar IP proxy terpercaya (untuk Azure App Gateway / Reverse Proxy)
 */
function get_client_ip(): string
{
    $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $trustedRaw = env_value('TRUSTED_PROXIES', '127.0.0.1,::1');
    $trusted = array_filter(array_map('trim', explode(',', $trustedRaw)));

    $allowForwarded = in_array('*', $trusted, true) || in_array($remoteAddr, $trusted, true);
    if ($allowForwarded && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        $candidate = trim($parts[0]);
        // Bersihkan port jika Azure App Gateway mengirim ip:port
        if (str_contains($candidate, ':') && substr_count($candidate, ':') === 1) {
            $candidate = explode(':', $candidate)[0];
        }
        if (filter_var($candidate, FILTER_VALIDATE_IP)) {
            return $candidate;
        }
    }

    return filter_var($remoteAddr, FILTER_VALIDATE_IP) ? $remoteAddr : '0.0.0.0';
}

/**
 * Pengaturan keamanan PHP session & headers
 */
function init_secure_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $isHttps = is_https_request();
    session_name('PORTAL_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => (BASE_URL !== '' ? BASE_URL : '') . '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    // Idle timeout check
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_unset();
        session_destroy();
        session_start();
        $_SESSION['flash_warning'] = 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan login kembali.';
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Kirim HTTP security headers standar
 */
function send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; img-src 'self' data: blob:; frame-ancestors 'self'; form-action 'self';");
}
