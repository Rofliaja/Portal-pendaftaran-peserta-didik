<?php
/**
 * Navbar untuk Halaman Publik dan Peserta
 */

declare(strict_types=1);

$navUser = current_user();
$currentScript = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
$currentDir = basename(dirname((string) ($_SERVER['PHP_SELF'] ?? '')));
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-portal sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(url('index.php')) ?>">
      <img src="<?= e(url('assets/img/logo-portal.svg')) ?>" alt="Logo Portal" width="34" height="34">
      <span><?= e(APP_NAME) ?></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1">
        <li class="nav-item">
          <a class="nav-link <?= ($currentScript === 'index.php' && $currentDir !== 'peserta' && $currentDir !== 'admin') ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">
            <i class="bi bi-house-door me-1"></i> Beranda
          </a>
        </li>
        <?php if ($navUser && $navUser['role'] === 'peserta'): ?>
          <li class="nav-item">
            <a class="nav-link <?= ($currentDir === 'peserta' && $currentScript === 'dashboard.php') ? 'active' : '' ?>" href="<?= e(url('peserta/dashboard.php')) ?>">
              <i class="bi bi-speedometer2 me-1"></i> Dashboard
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentDir === 'peserta' && $currentScript === 'formulir.php') ? 'active' : '' ?>" href="<?= e(url('peserta/formulir.php')) ?>">
              <i class="bi bi-ui-checks me-1"></i> Formulir
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentDir === 'peserta' && $currentScript === 'dokumen.php') ? 'active' : '' ?>" href="<?= e(url('peserta/dokumen.php')) ?>">
              <i class="bi bi-folder2-open me-1"></i> Dokumen
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= ($currentDir === 'peserta' && $currentScript === 'status.php') ? 'active' : '' ?>" href="<?= e(url('peserta/status.php')) ?>">
              <i class="bi bi-clipboard-check me-1"></i> Status
            </a>
          </li>
        <?php elseif ($navUser && $navUser['role'] === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= e(url('admin/dashboard.php')) ?>">
              <i class="bi bi-shield-lock me-1"></i> Dashboard Admin
            </a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= e(url('index.php#persyaratan')) ?>">Persyaratan</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?= e(url('index.php#tata-cara')) ?>">Tata Cara</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="<?= e(url('index.php#pengumuman')) ?>">Pengumuman</a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($navUser): ?>
          <div class="dropdown">
            <button class="btn btn-outline-light btn-sm dropdown-toggle d-flex align-items-center gap-2 px-3 py-2 rounded-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle"></i>
              <span><?= e($navUser['nama_lengkap']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
              <li class="px-3 py-2 border-bottom">
                <div class="small text-muted">Masuk sebagai</div>
                <div class="fw-semibold small"><?= e($navUser['email']) ?></div>
              </li>
              <?php if ($navUser['role'] === 'peserta'): ?>
                <li><a class="dropdown-item py-2" href="<?= e(url('peserta/dashboard.php')) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard Peserta</a></li>
              <?php else: ?>
                <li><a class="dropdown-item py-2" href="<?= e(url('admin/dashboard.php')) ?>"><i class="bi bi-shield-check me-2"></i>Panel Admin</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <button type="submit" class="dropdown-item text-danger py-2">
                    <i class="bi bi-box-arrow-right me-2"></i>Keluar (Logout)
                  </button>
                </form>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-light btn-sm px-3 py-2 rounded-pill">
            <i class="bi bi-box-arrow-in-right me-1"></i> Login
          </a>
          <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-accent btn-sm px-3 py-2 rounded-pill">
            <i class="bi bi-person-plus me-1"></i> Daftar Akun
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
