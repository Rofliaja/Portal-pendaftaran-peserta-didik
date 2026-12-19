<?php
/**
 * Endpoint Logout Aman (POST + CSRF Token)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

mark_request_start();
init_secure_session();
send_security_headers();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Permintaan logout tidak valid.');
    redirect('index.php');
}

log_activity('logout');

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        (bool) $params['secure'],
        (bool) $params['httponly']
    );
}
session_destroy();

session_start();
session_regenerate_id(true);
set_flash('success', 'Anda telah keluar dengan aman.');
redirect('auth/login.php');
