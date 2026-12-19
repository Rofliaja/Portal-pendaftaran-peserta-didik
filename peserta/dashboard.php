<?php
/**
 * Dashboard Peserta — Ringkasan Status, Kelengkapan Formulir, Pengumuman & Riwayat
 */

declare(strict_types=1);

$pageTitle = 'Dashboard Peserta';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/peserta_data.php';

$user = require_role('peserta');
$pdo = get_db();
$bundle = load_peserta_bundle($pdo, (int) $user['id']);

$peserta = $bundle['peserta'];
$pendaftaran = $bundle['pendaftaran'];
$completeness = $bundle['completeness'];
$riwayat = $bundle['riwayat'];
$statusInfo = status_meta((string) $pendaftaran['status']);

$annStmt = $pdo->prepare(
    'SELECT id, judul, ringkasan, isi, kategori, published_at
     FROM pengumuman
     WHERE is_published = 1
     ORDER BY published_at DESC, id DESC
     LIMIT 4'
);
$annStmt->execute();
$announcements = $annStmt->fetchAll();

require_once __DIR__ . '/../includes/navbar.php';
log_activity('view_peserta_dashboard');
?>

<main class="py-4">
  <div class="container">
    <?php require __DIR__ . '/../includes/alerts.php'; ?>

    <!-- Header Ringkasan Peserta -->
    <div class="card-modern p-4 mb-4 border-0 text-white" style="background: linear-gradient(135deg, var(--navy-950) 0%, var(--navy-800) 100%);">
      <div class="row align-items-center gy-3">
        <div class="col-lg-8">
          <div class="small text-white-50 mb-1">Selamat datang di Portal Peserta</div>
          <h1 class="h3 fw-bold mb-2"><?= e($peserta['nama_lengkap']) ?></h1>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-white bg-opacity-10 border border-light border-opacity-25 px-3 py-2">
              <i class="bi bi-hash me-1"></i>No. Pendaftaran: <strong><?= e($pendaftaran['nomor_pendaftaran']) ?></strong>
            </span>
            <span class="badge bg-white bg-opacity-10 border border-light border-opacity-25 px-3 py-2">
              <i class="bi bi-calendar-event me-1"></i><?= e($pendaftaran['periode']) ?>
            </span>
          </div>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="small text-white-50 mb-1">Status Pendaftaran Saat Ini</div>
          <span class="badge <?= e($statusInfo['badge']) ?> fs-6 px-3 py-2 rounded-pill">
            <i class="bi <?= e($statusInfo['icon']) ?> me-1"></i><?= e($statusInfo['label']) ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Kartu Statistik & Aksi Cepat -->
    <div class="row g-4 mb-4">
      <div class="col-md-4">
        <div class="stat-card d-flex align-items-center gap-3">
          <div class="stat-icon icon-blue"><i class="bi bi-list-check"></i></div>
          <div class="flex-grow-1">
            <div class="small text-muted">Kelengkapan Formulir</div>
            <div class="h4 fw-bold mb-1"><?= (int) $completeness['percent'] ?>%</div>
            <div class="progress" style="height: 7px;">
              <div class="progress-bar <?= $completeness['percent'] === 100 ? 'bg-success' : 'bg-primary' ?>"
                   role="progressbar" style="width: <?= (int) $completeness['percent'] ?>%"
                   aria-valuenow="<?= (int) $completeness['percent'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card d-flex align-items-center gap-3">
          <div class="stat-icon icon-sky"><i class="bi bi-folder2-open"></i></div>
          <div>
            <div class="small text-muted">Dokumen Wajib Diunggah</div>
            <div class="h4 fw-bold mb-0">
              <?= (int) $completeness['sections']['dokumen']['done'] ?> / <?= (int) $completeness['sections']['dokumen']['total'] ?>
            </div>
            <div class="small text-muted">Pas Foto, Identitas, Ijazah/SKL</div>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between gap-2">
          <div>
            <div class="small text-muted mb-1">Langkah Selanjutnya</div>
            <?php if ($pendaftaran['status'] === 'draft'): ?>
              <a href="<?= e(url('peserta/formulir.php')) ?>" class="btn btn-accent btn-sm rounded-pill px-3">
                <i class="bi bi-pencil-square me-1"></i>Lengkapi &amp; Kirim Formulir
              </a>
            <?php else: ?>
              <a href="<?= e(url('peserta/status.php')) ?>" class="btn btn-navy btn-sm rounded-pill px-3">
                <i class="bi bi-clipboard-check me-1"></i>Lihat Detail Status
              </a>
            <?php endif; ?>
          </div>
          <div class="stat-icon icon-navy"><i class="bi bi-arrow-right-circle"></i></div>
        </div>
      </div>
    </div>

    <?php if (!empty($pendaftaran['catatan_admin'])): ?>
      <div class="alert alert-info border-0 shadow-sm d-flex align-items-start gap-3 mb-4">
        <i class="bi bi-chat-left-text-fill fs-4 mt-1"></i>
        <div>
          <div class="fw-bold">Catatan dari Panitia / Admin:</div>
          <div style="white-space: pre-line;"><?= e($pendaftaran['catatan_admin']) ?></div>
        </div>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <!-- Kolom Kiri: Checklist Kelengkapan & Riwayat Status -->
      <div class="col-lg-7">
        <div class="card-modern p-4 mb-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0"><i class="bi bi-ui-checks text-primary me-2"></i>Progres Pengisian</h2>
            <a href="<?= e(url('peserta/formulir.php')) ?>" class="btn btn-outline-primary btn-sm rounded-pill">
              <?= $pendaftaran['status'] === 'draft' ? 'Edit Formulir' : 'Lihat Formulir' ?>
            </a>
          </div>

          <div class="list-group list-group-flush">
            <?php
            $sectionLabels = [
                'pribadi' => ['Data Pribadi', 'Nama, NIK, tempat/tanggal lahir, alamat, kontak', 'peserta/formulir.php?step=1'],
                'pendidikan' => ['Data Pendidikan', 'Asal sekolah, jurusan, tahun lulus, nilai rata-rata', 'peserta/formulir.php?step=2'],
                'orang_tua' => ['Data Orang Tua', 'Nama ayah, nama ibu, pekerjaan, nomor telepon', 'peserta/formulir.php?step=3'],
                'dokumen' => ['Dokumen Persyaratan', 'Pas foto, kartu identitas, ijazah/SKL', 'peserta/dokumen.php'],
            ];
            foreach ($sectionLabels as $key => [$label, $sub, $link]):
                $sec = $completeness['sections'][$key];
            ?>
              <a href="<?= e(url($link)) ?>" class="list-group-item list-group-item-action px-0 py-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                  <span class="badge rounded-circle p-2 <?= $sec['ok'] ? 'bg-success' : 'bg-secondary bg-opacity-25 text-dark' ?>">
                    <i class="bi <?= $sec['ok'] ? 'bi-check-lg' : 'bi-dash' ?>"></i>
                  </span>
                  <div>
                    <div class="fw-semibold text-dark"><?= e($label) ?></div>
                    <div class="small text-muted"><?= e($sub) ?></div>
                  </div>
                </div>
                <span class="badge <?= $sec['ok'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?> rounded-pill">
                  <?= (int) $sec['done'] ?>/<?= (int) $sec['total'] ?>
                </span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="card-modern p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Perubahan Status</h2>
            <a href="<?= e(url('peserta/status.php')) ?>" class="small text-decoration-none fw-semibold">Lihat Semua</a>
          </div>

          <?php if (empty($riwayat)): ?>
            <p class="text-muted small mb-0">Belum ada riwayat perubahan status.</p>
          <?php else: ?>
            <div class="timeline-list">
              <?php foreach (array_slice($riwayat, 0, 5) as $r):
                  $st = status_meta((string) $r['status_baru']);
              ?>
                <div class="timeline-item">
                  <span class="timeline-dot"></span>
                  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                    <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
                    <small class="text-muted"><?= e(format_tanggal($r['created_at'], true)) ?></small>
                  </div>
                  <?php if (!empty($r['catatan'])): ?>
                    <div class="small text-muted"><?= e($r['catatan']) ?></div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Kolom Kanan: Pengumuman Terbaru -->
      <div class="col-lg-5">
        <div class="card-modern p-4 h-100">
          <h2 class="h5 fw-bold mb-3"><i class="bi bi-megaphone text-primary me-2"></i>Pengumuman Terbaru</h2>
          <?php if (empty($announcements)): ?>
            <p class="text-muted small mb-0">Belum ada pengumuman terbaru.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-3">
              <?php foreach ($announcements as $ann):
                  $kat = kategori_meta((string) $ann['kategori']);
              ?>
                <div class="p-3 rounded-3 border bg-light-subtle">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="badge <?= e($kat['badge']) ?>"><?= e($kat['label']) ?></span>
                    <small class="text-muted"><?= e(format_tanggal($ann['published_at'])) ?></small>
                  </div>
                  <div class="fw-bold small mb-1"><?= e($ann['judul']) ?></div>
                  <div class="small text-muted mb-2"><?= e($ann['ringkasan'] ?: mb_strimwidth((string) $ann['isi'], 0, 110, '...')) ?></div>
                  <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                          data-bs-toggle="modal" data-bs-target="#dashAnnModal<?= (int) $ann['id'] ?>">
                    Baca Detail <i class="bi bi-chevron-right"></i>
                  </button>
                </div>

                <div class="modal fade" id="dashAnnModal<?= (int) $ann['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow rounded-4">
                      <div class="modal-header">
                        <div>
                          <span class="badge <?= e($kat['badge']) ?> mb-1"><?= e($kat['label']) ?></span>
                          <h5 class="modal-title fw-bold"><?= e($ann['judul']) ?></h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                      </div>
                      <div class="modal-body p-4">
                        <div class="small text-muted mb-3"><?= e(format_tanggal($ann['published_at'], true)) ?></div>
                        <div style="white-space: pre-line; line-height: 1.7;"><?= e($ann['isi']) ?></div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
