<?php
/**
 * Halaman Status Pendaftaran & Riwayat Lengkap (Khusus Peserta Pemilik Data)
 */

declare(strict_types=1);

$pageTitle = 'Status Pendaftaran';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/peserta_data.php';

$user = require_role('peserta');
$pdo = get_db();
$bundle = load_peserta_bundle($pdo, (int) $user['id']);

$peserta = $bundle['peserta'];
$pendidikan = $bundle['pendidikan'];
$orangTua = $bundle['orang_tua'];
$pendaftaran = $bundle['pendaftaran'];
$dokumen = $bundle['dokumen'];
$riwayat = $bundle['riwayat'];
$completeness = $bundle['completeness'];
$statusInfo = status_meta((string) $pendaftaran['status']);

require_once __DIR__ . '/../includes/navbar.php';
log_activity('view_peserta_status');
?>

<main class="py-4">
  <div class="container">
    <?php require __DIR__ . '/../includes/alerts.php'; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h1 class="h3 fw-bold mb-1">Status Pendaftaran Saya</h1>
        <p class="text-muted small mb-0">Informasi status seleksi dan riwayat verifikasi untuk nomor <strong><?= e($pendaftaran['nomor_pendaftaran']) ?></strong>.</p>
      </div>
      <div class="d-flex gap-2">
        <?php if ($pendaftaran['status'] === 'draft'): ?>
          <a href="<?= e(url('peserta/formulir.php')) ?>" class="btn btn-accent btn-sm rounded-pill px-3">
            <i class="bi bi-pencil-square me-1"></i>Lanjutkan Pengisian
          </a>
        <?php endif; ?>
        <a href="<?= e(url('peserta/dashboard.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
          <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-5">
        <div class="card-modern p-4 mb-4">
          <div class="small text-muted mb-2">Status Saat Ini</div>
          <div class="d-flex align-items-center gap-2 mb-3">
            <span class="badge <?= e($statusInfo['badge']) ?> fs-6 px-3 py-2 rounded-pill">
              <i class="bi <?= e($statusInfo['icon']) ?> me-1"></i><?= e($statusInfo['label']) ?>
            </span>
          </div>
          <p class="small text-muted mb-4"><?= e($statusInfo['desc']) ?></p>

          <dl class="row small mb-0 gy-2">
            <dt class="col-5 text-muted">Nomor Pendaftaran</dt>
            <dd class="col-7 fw-semibold"><?= e($pendaftaran['nomor_pendaftaran']) ?></dd>

            <dt class="col-5 text-muted">Nama Peserta</dt>
            <dd class="col-7 fw-semibold"><?= e($peserta['nama_lengkap']) ?></dd>

            <dt class="col-5 text-muted">Periode</dt>
            <dd class="col-7"><?= e($pendaftaran['periode']) ?></dd>

            <dt class="col-5 text-muted">Kelengkapan Data</dt>
            <dd class="col-7"><?= (int) $completeness['percent'] ?>%</dd>

            <dt class="col-5 text-muted">Dikirim Pada</dt>
            <dd class="col-7"><?= e(format_tanggal($pendaftaran['submitted_at'], true)) ?></dd>

            <dt class="col-5 text-muted">Diverifikasi Pada</dt>
            <dd class="col-7"><?= e(format_tanggal($pendaftaran['verified_at'], true)) ?></dd>
          </dl>
        </div>

        <div class="card-modern p-4">
          <h2 class="h6 fw-bold mb-2"><i class="bi bi-chat-left-dots text-primary me-2"></i>Catatan Panitia / Admin</h2>
          <?php if (!empty($pendaftaran['catatan_admin'])): ?>
            <div class="p-3 rounded-3 bg-light border small" style="white-space: pre-line;"><?= e($pendaftaran['catatan_admin']) ?></div>
          <?php else: ?>
            <p class="small text-muted mb-0">Belum ada catatan tambahan dari panitia seleksi.</p>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="card-modern p-4 mb-4">
          <h2 class="h5 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Perubahan Status</h2>
          <?php if (empty($riwayat)): ?>
            <p class="text-muted small mb-0">Belum ada catatan perubahan status.</p>
          <?php else: ?>
            <div class="timeline-list">
              <?php foreach ($riwayat as $row):
                  $newMeta = status_meta((string) $row['status_baru']);
                  $oldMeta = $row['status_lama'] ? status_meta((string) $row['status_lama']) : null;
              ?>
                <div class="timeline-item">
                  <span class="timeline-dot"></span>
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                    <div>
                      <?php if ($oldMeta): ?>
                        <span class="badge bg-light text-muted border me-1"><?= e($oldMeta['label']) ?></span>
                        <i class="bi bi-arrow-right small text-muted me-1"></i>
                      <?php endif; ?>
                      <span class="badge <?= e($newMeta['badge']) ?>"><?= e($newMeta['label']) ?></span>
                    </div>
                    <small class="text-muted"><?= e(format_tanggal($row['created_at'], true)) ?></small>
                  </div>
                  <?php if (!empty($row['catatan'])): ?>
                    <div class="small text-dark mt-1"><?= e($row['catatan']) ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="card-modern p-4">
          <h2 class="h5 fw-bold mb-3"><i class="bi bi-file-earmark-text text-primary me-2"></i>Ringkasan Data Terdaftar</h2>
          <div class="row g-3 small">
            <div class="col-md-6">
              <div class="text-muted">NIK</div>
              <div class="fw-semibold"><?= e($peserta['nik'] ?: '-') ?></div>
            </div>
            <div class="col-md-6">
              <div class="text-muted">Asal Sekolah / Jurusan</div>
              <div class="fw-semibold"><?= e($pendidikan['asal_sekolah'] ?: '-') ?> (<?= e($pendidikan['jurusan'] ?: '-') ?>)</div>
            </div>
            <div class="col-md-6">
              <div class="text-muted">Nilai Rata-Rata</div>
              <div class="fw-semibold"><?= e($pendidikan['nilai_rata_rata'] !== null ? (string) $pendidikan['nilai_rata_rata'] : '-') ?></div>
            </div>
            <div class="col-md-6">
              <div class="text-muted">Jumlah Dokumen Diunggah</div>
              <div class="fw-semibold"><?= count($dokumen) ?> berkas</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
