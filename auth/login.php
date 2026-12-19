<?php
/**
 * Halaman Login (Peserta & Admin)
 */

declare(strict_types=1);

$pageTitle = 'Login';
$bodyClass = 'auth-bg';
require_once __DIR__ . '/../includes/header.php';

require_guest();

$errors = [];
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.';
    } else {
        $emailInput = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        // Pembatasan percobaan login berulang dalam satu sesi
        $attempts = (int) ($_SESSION['login_fail_count'] ?? 0);
        $lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);
        if ($lockUntil > time()) {
            $waitSec = $lockUntil - time();
            $errors[] = 'Terlalu banyak percobaan login gagal. Silakan tunggu ' . $waitSec . ' detik sebelum mencoba lagi.';
        } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errors[] = 'Masukkan email dan password yang valid.';
        } else {
            $pdo = get_db();
            $stmt = $pdo->prepare(
                'SELECT id, nama_lengkap, email, password_hash, role, is_active
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );
            $stmt->execute([':email' => $emailInput]);
            $user = $stmt->fetch();

            $valid = $user && (int) $user['is_active'] === 1 && password_verify($password, (string) $user['password_hash']);

            if ($valid) {
                // Regenerasi session ID untuk mencegah session fixation
                session_regenerate_id(true);

                // Perbarui hash jika algoritma default PHP diperbarui
                if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                        ->execute([':h' => $newHash, ':id' => (int) $user['id']]);
                }

                $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')
                    ->execute([':id' => (int) $user['id']]);

                unset($_SESSION['login_fail_count'], $_SESSION['login_lock_until']);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['role'] = (string) $user['role'];
                $_SESSION['nama_lengkap'] = (string) $user['nama_lengkap'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['last_activity'] = time();

                log_activity('login_success', ['role' => $user['role']]);
                set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '.');

                $target = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'peserta/dashboard.php';
                redirect($target);
            } else {
                $attempts++;
                $_SESSION['login_fail_count'] = $attempts;
                if ($attempts >= 5) {
                    $_SESSION['login_lock_until'] = time() + 60;
                    $_SESSION['login_fail_count'] = 0;
                }
                log_activity('login_failed');
                $errors[] = 'Email atau password salah, atau akun tidak aktif.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="card-modern p-4 p-md-5">
          <div class="text-center mb-4">
            <div class="stat-icon icon-navy mx-auto mb-3"><i class="bi bi-shield-lock-fill"></i></div>
            <h1 class="h4 fw-bold mb-1">Masuk ke Portal</h1>
            <p class="text-muted small mb-0">Gunakan email dan password akun peserta atau admin Anda.</p>
          </div>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 shadow-sm small">
              <?php foreach ($errors as $err): ?>
                <div><i class="bi bi-exclamation-octagon me-1"></i><?= e($err) ?></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('auth/login.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label for="email" class="form-label fw-semibold">Alamat Email</label>
              <input type="email" class="form-control form-control-lg fs-6" id="email" name="email"
                     value="<?= e($emailInput) ?>" placeholder="nama@email.com" required autofocus>
            </div>

            <div class="mb-4">
              <label for="password" class="form-label fw-semibold">Password</label>
              <div class="input-group">
                <input type="password" class="form-control form-control-lg fs-6" id="password" name="password"
                       placeholder="Masukkan password Anda" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Tampilkan password">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-navy btn-lg w-100 rounded-3 mb-3">
              <i class="bi bi-box-arrow-in-right me-2"></i>Login Sekarang
            </button>

            <div class="text-center small text-muted">
              Belum memiliki akun peserta?
              <a href="<?= e(url('auth/register.php')) ?>" class="fw-semibold text-decoration-none">Daftar akun baru</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
