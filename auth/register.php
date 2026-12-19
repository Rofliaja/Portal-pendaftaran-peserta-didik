<?php
/**
 * Halaman Registrasi Akun Calon Peserta
 */

declare(strict_types=1);

$pageTitle = 'Registrasi Akun';
$bodyClass = 'auth-bg';
require_once __DIR__ . '/../includes/header.php';

require_guest();

$errors = [];
$old = [
    'nama_lengkap' => '',
    'email' => '',
    'no_telepon' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.';
    } else {
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $telepon = trim((string) ($_POST['no_telepon'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $old = [
            'nama_lengkap' => $nama,
            'email' => $email,
            'no_telepon' => $telepon,
        ];

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 150) {
            $errors[] = 'Nama lengkap harus antara 3 hingga 150 karakter.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors[] = 'Format alamat email tidak valid.';
        }

        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $telepon)) {
            $errors[] = 'Nomor telepon harus berupa 8–20 karakter angka yang valid.';
        }

        if (
            strlen($password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            $errors[] = 'Password minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, serta angka.';
        }

        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($errors)) {
            $pdo = get_db();
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $chk->execute([':email' => $email]);
            if ($chk->fetch()) {
                $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $insUser = $pdo->prepare(
                        'INSERT INTO users (nama_lengkap, email, no_telepon, password_hash, role, is_active)
                         VALUES (:nama, :email, :telp, :hash, :role, 1)'
                    );
                    $insUser->execute([
                        ':nama' => $nama,
                        ':email' => $email,
                        ':telp' => $telepon,
                        ':hash' => $hash,
                        ':role' => 'peserta',
                    ]);
                    $userId = (int) $pdo->lastInsertId();

                    $insPeserta = $pdo->prepare(
                        'INSERT INTO peserta (user_id, nama_lengkap, no_telepon, email)
                         VALUES (:uid, :nama, :telp, :email)'
                    );
                    $insPeserta->execute([
                        ':uid' => $userId,
                        ':nama' => $nama,
                        ':telp' => $telepon,
                        ':email' => $email,
                    ]);
                    $pesertaId = (int) $pdo->lastInsertId();

                    $pdo->prepare('INSERT INTO pendidikan (peserta_id) VALUES (:pid)')
                        ->execute([':pid' => $pesertaId]);

                    $pdo->prepare('INSERT INTO orang_tua (peserta_id) VALUES (:pid)')
                        ->execute([':pid' => $pesertaId]);

                    $nomor = generate_nomor_pendaftaran($pdo);
                    $insPendaftaran = $pdo->prepare(
                        'INSERT INTO pendaftaran (peserta_id, nomor_pendaftaran, periode, status)
                         VALUES (:pid, :nomor, :periode, :status)'
                    );
                    $insPendaftaran->execute([
                        ':pid' => $pesertaId,
                        ':nomor' => $nomor,
                        ':periode' => APP_PERIODE,
                        ':status' => 'draft',
                    ]);
                    $pendaftaranId = (int) $pdo->lastInsertId();

                    $insRiwayat = $pdo->prepare(
                        'INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, catatan, diubah_oleh)
                         VALUES (:pend_id, NULL, :baru, :catatan, :uid)'
                    );
                    $insRiwayat->execute([
                        ':pend_id' => $pendaftaranId,
                        ':baru' => 'draft',
                        ':catatan' => 'Akun peserta dibuat. Formulir berstatus Draft.',
                        ':uid' => $userId,
                    ]);

                    $pdo->commit();

                    log_activity('register_success', ['new_user_id' => $userId]);
                    set_flash('success', 'Registrasi berhasil! Nomor pendaftaran Anda: ' . $nomor . '. Silakan login untuk melengkapi formulir.');
                    redirect('auth/login.php');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[Register Error] ' . $e->getMessage());
                    $errors[] = 'Terjadi kendala saat menyimpan data pendaftaran. Silakan coba lagi.';
                }
            }
        }
    }
    log_activity('register_failed');
}

require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <?php require __DIR__ . '/../includes/alerts.php'; ?>

        <div class="card-modern p-4 p-md-5">
          <div class="text-center mb-4">
            <div class="stat-icon icon-blue mx-auto mb-3"><i class="bi bi-person-plus-fill"></i></div>
            <h1 class="h4 fw-bold mb-1">Buat Akun Peserta</h1>
            <p class="text-muted small mb-0">Daftarkan akun Anda untuk memulai pengisian formulir <?= e(APP_PERIODE) ?>.</p>
          </div>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 shadow-sm">
              <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Periksa kembali isian Anda:</div>
              <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('auth/register.php')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
              <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap</label>
              <input type="text" class="form-control form-control-lg fs-6" id="nama_lengkap" name="nama_lengkap"
                     value="<?= e($old['nama_lengkap']) ?>" placeholder="Masukkan nama lengkap sesuai ijazah" required minlength="3" maxlength="150">
            </div>

            <div class="mb-3">
              <label for="email" class="form-label fw-semibold">Alamat Email</label>
              <input type="email" class="form-control form-control-lg fs-6" id="email" name="email"
                     value="<?= e($old['email']) ?>" placeholder="nama@email.com" required maxlength="190">
            </div>

            <div class="mb-3">
              <label for="no_telepon" class="form-label fw-semibold">Nomor Telepon / WhatsApp</label>
              <input type="tel" class="form-control form-control-lg fs-6" id="no_telepon" name="no_telepon"
                     value="<?= e($old['no_telepon']) ?>" placeholder="081234567890" required minlength="8" maxlength="20">
            </div>

            <div class="mb-3">
              <label for="password" class="form-label fw-semibold">Password</label>
              <div class="input-group">
                <input type="password" class="form-control form-control-lg fs-6" id="password" name="password"
                       placeholder="Minimal 8 karakter (huruf besar, kecil, angka)" required minlength="8">
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Tampilkan password">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              <div class="form-text">Gunakan kombinasi huruf besar, huruf kecil, dan angka.</div>
            </div>

            <div class="mb-4">
              <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password</label>
              <div class="input-group">
                <input type="password" class="form-control form-control-lg fs-6" id="password_confirmation" name="password_confirmation"
                       placeholder="Ulangi password Anda" required minlength="8">
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi password">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-accent btn-lg w-100 rounded-3 mb-3">
              <i class="bi bi-check2-circle me-2"></i>Daftar Akun Sekarang
            </button>

            <div class="text-center small text-muted">
              Sudah memiliki akun?
              <a href="<?= e(url('auth/login.php')) ?>" class="fw-semibold text-decoration-none">Login di sini</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
