<?php
/**
 * Sidebar Khusus Dashboard Admin
 */

declare(strict_types=1);

$adminUser = $user ?? current_user();
$currentScript = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
?>
<div class="admin-wrapper">
  <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

  <aside id="adminSidebar" class="admin-sidebar p-3">
    <a href="<?= e(url('admin/dashboard.php')) ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none px-2 py-2 mb-3">
      <img src="<?= e(url('assets/img/logo-portal.svg')) ?>" alt="Logo" width="36" height="36">
      <div>
        <div class="fw-bold lh-sm">Admin Portal</div>
        <small class="text-white-50">Seleksi & Verifikasi</small>
      </div>
    </a>

    <div class="small text-uppercase text-white-50 px-2 mb-2" style="font-size:0.72rem;letter-spacing:0.06em;">Menu Utama</div>
    <nav class="flex-grow-1">
      <a href="<?= e(url('admin/dashboard.php')) ?>" class="sidebar-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i>
        <span>Dashboard Statistik</span>
      </a>
      <a href="<?= e(url('admin/peserta.php')) ?>" class="sidebar-link <?= in_array($currentScript, ['peserta.php', 'detail_peserta.php'], true) ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span>Data Pendaftar</span>
      </a>
      <a href="<?= e(url('admin/verifikasi.php')) ?>" class="sidebar-link <?= $currentScript === 'verifikasi.php' ? 'active' : '' ?>">
        <i class="bi bi-patch-check-fill"></i>
        <span>Verifikasi Berkas</span>
      </a>
      <a href="<?= e(url('admin/pengumuman.php')) ?>" class="sidebar-link <?= $currentScript === 'pengumuman.php' ? 'active' : '' ?>">
        <i class="bi bi-megaphone-fill"></i>
        <span>Pengumuman</span>
      </a>

      <hr class="border-light border-opacity-10 my-3">

      <a href="<?= e(url('index.php')) ?>" class="sidebar-link">
        <i class="bi bi-globe"></i>
        <span>Lihat Halaman Publik</span>
      </a>
    </nav>

    <div class="mt-auto pt-3 border-top border-light border-opacity-10">
      <div class="px-2 mb-2">
        <div class="small fw-semibold text-white text-truncate"><?= e($adminUser['nama_lengkap'] ?? 'Administrator') ?></div>
        <div class="small text-white-50 text-truncate"><?= e($adminUser['email'] ?? '') ?></div>
      </div>
      <form method="post" action="<?= e(url('auth/logout.php')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-light btn-sm w-100 rounded-3">
          <i class="bi bi-box-arrow-right me-1"></i> Keluar
        </button>
      </form>
    </div>
  </aside>

  <div class="admin-content">
    <header class="admin-topbar d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-3">
        <button id="sidebarToggle" type="button" class="btn btn-outline-secondary btn-sm d-lg-none" aria-label="Buka menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <h1 class="h5 mb-0 fw-bold text-dark"><?= e($adminHeading ?? 'Dashboard Admin') ?></h1>
          <?php if (!empty($adminSubheading)): ?>
            <div class="small text-muted"><?= e($adminSubheading) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill">
          <i class="bi bi-calendar-event me-1"></i><?= e(APP_PERIODE) ?>
        </span>
      </div>
    </header>

    <main class="p-3 p-md-4">
      <?php require __DIR__ . '/alerts.php'; ?>
