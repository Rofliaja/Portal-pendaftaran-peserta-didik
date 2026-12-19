<?php
/**
 * Middleware Autentikasi dan Otorisasi Berbasis Role (RBAC)
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Ambil data user yang sedang login dari session + verifikasi di database
 */
function current_user(): ?array
{
    init_secure_session();
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        return null;
    }

    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, nama_lengkap, email, no_telepon, role, is_active FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        $_SESSION = [];
        session_destroy();
        $cachedUser = null;
        return null;
    }

    // Pastikan role di session sinkron dengan database
    $_SESSION['role'] = $user['role'];
    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
    $cachedUser = $user;
    return $user;
}

/**
 * Wajib login untuk mengakses halaman terproteksi
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect('auth/login.php');
    }
    return $user;
}

/**
 * Wajib memiliki role tertentu ('peserta' atau 'admin')
 */
function require_role(string $requiredRole): array
{
    $user = require_login();
    if ($user['role'] !== $requiredRole) {
        log_activity('forbidden_role_access', ['required_role' => $requiredRole]);
        http_response_code(403);
        $target = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'peserta/dashboard.php';
        set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect($target);
    }
    return $user;
}

/**
 * Hanya untuk pengunjung belum login (halaman login/register)
 */
function require_guest(): void
{
    $user = current_user();
    if ($user !== null) {
        $target = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'peserta/dashboard.php';
        redirect($target);
    }
}
