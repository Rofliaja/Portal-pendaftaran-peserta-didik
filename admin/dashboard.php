<?php
/**
 * Dashboard Admin — Statistik Pendaftar & Antrean Verifikasi
 */

declare(strict_types=1);

$pageTitle = 'Dashboard Admin';
$adminHeading = 'Dashboard Administrator';
$adminSubheading = 'Ringkasan statistik pendaftaran dan antrean verifikasi peserta';
$isAdminLayout = true;

require_once __DIR__ . '/../includes/header.php';
$user = require_role('admin');
$pdo = get_db();

// Hitung statistik per status
$statusCounts = [
    'draft' => 0,
    'menunggu_verifikasi' => 0,
    'diverifikasi' => 0,
    'ditolak' => 0,
    'diterima' => 0,
];

$statStmt = $pdo->query('SELECT status, COUNT(*) AS total FROM pendaftaran GROUP BY status');
foreach ($statStmt->fetchAll() as $row) {
    if (isset($statusCounts[$row['status']])) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }
}
$totalPendaftar = array_sum($statusCounts);
$totalPengumuman = (int) $pdo->query('SELECT COUNT(*) FROM pengumuman WHERE is_published = 1')->fetchColumn();

// Pendaftar menunggu verifikasi terbaru
$queueStmt = $pdo->prepare(
    'SELECT reg.id AS pendaftaran_id, reg.nomor_pendaftaran, reg.status, reg.submitted_at,
            p.id AS peserta_id, p.nama_lengkap, p.email, pend.asal_sekolah
     FROM pendaftaran reg
     INNER JOIN peserta p ON p.id = reg.peserta_id
     LEFT JOIN pendidikan pend ON pend.peserta_id = p.id
     WHERE reg.status = :st
     ORDER BY reg.submitted_at ASC, reg.id ASC
     LIMIT 6'
);
$queueStmt->execute([':st' => 'menunggu_verifikasi']);
$queueList = $queueStmt->fetchAll();

// Pendaftar terbaru keseluruhan
$recentStmt = $pdo->query(
    'SELECT reg.nomor_pendaftaran, reg.status, reg.created_at, p.id AS peserta_id, p.nama_lengkap, p.email
     FROM pendaftaran reg
     INNER JOIN peserta p ON p.id = reg.peserta_id
     ORDER BY reg.created_at DESC, reg.id DESC
     LIMIT 6'
);
$recentList = $recentStmt->fetchAll();

require_once __DIR__ . '/../includes/sidebar.php';
log_activity('view_admin_dashboard');
?>

<!-- Kartu Statistik Utama -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-semibold">Total Pendaftar</span>
        <span class="stat-icon icon-navy" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-people-fill"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $totalPendaftar ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-semibold">Draft</span>
        <span class="stat-icon icon-sky" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-pencil-square"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $statusCounts['draft'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-semibold">Menunggu</span>
        <span class="stat-icon icon-amber" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-hourglass-split"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $statusCounts['menunggu_verifikasi'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-semibold">Diverifikasi</span>
        <span class="stat-icon icon-blue" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-patch-check"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $statusCounts['diverifikasi'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-semibold">Diterima</span>
        <span class="stat-icon icon-green" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-award"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $statusCounts['diterima'] ?></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-2">
    <div class="stat-card">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted fw-semibold">Ditolak</span>
        <span class="stat-icon icon-red" style="width:38px;height:38px;font-size:1.05rem;"><i class="bi bi-x-circle"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $statusCounts['ditolak'] ?></div>
    </div>
  </div>
</div>

<!-- Distribusi & Aksi Cepat -->
<div class="row g-4 mb-4">
  <div class="col-lg-8">
    <div class="card-modern p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0"><i class="bi bi-hourglass-split text-warning me-2"></i>Antrean Menunggu Verifikasi</h2>
        <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-outline-primary btn-sm rounded-pill">Buka Semua Antrean</a>
      </div>

      <?php if (empty($queueList)): ?>
        <div class="text-center text-muted py-4 small">
          <i class="bi bi-check-circle fs-2 text-success d-block mb-2"></i>
          Tidak ada berkas yang sedang menunggu verifikasi.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-modern table-hover mb-0">
            <thead>
              <tr>
                <th>No. Pendaftaran</th>
                <th>Nama Peserta</th>
                <th>Asal Sekolah</th>
                <th>Dikirim Pada</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($queueList as $q): ?>
                <tr>
                  <td class="fw-semibold"><?= e($q['nomor_pendaftaran']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= e($q['nama_lengkap']) ?></div>
                    <div class="small text-muted"><?= e($q['email']) ?></div>
                  </td>
                  <td><?= e($q['asal_sekolah'] ?: '-') ?></td>
                  <td class="small"><?= e(format_tanggal($q['submitted_at'], true)) ?></td>
                  <td class="text-end">
                    <a href="<?= e(url('admin/detail_peserta.php?id=' . (int) $q['peserta_id'])) ?>" class="btn btn-navy btn-sm rounded-pill px-3">
                      Periksa
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card-modern p-4 h-100 d-flex flex-column">
      <h2 class="h5 fw-bold mb-3"><i class="bi bi-lightning-charge text-primary me-2"></i>Aksi Cepat</h2>
      <div class="d-grid gap-2 mb-4">
        <a href="<?= e(url('admin/peserta.php')) ?>" class="btn btn-outline-primary text-start rounded-3 py-2">
          <i class="bi bi-search me-2"></i>Cari &amp; Kelola Data Peserta
        </a>
        <a href="<?= e(url('admin/verifikasi.php')) ?>" class="btn btn-outline-warning text-dark text-start rounded-3 py-2">
          <i class="bi bi-patch-check me-2"></i>Antrean Verifikasi (<?= $statusCounts['menunggu_verifikasi'] ?>)
        </a>
        <a href="<?= e(url('admin/pengumuman.php')) ?>" class="btn btn-outline-info text-dark text-start rounded-3 py-2">
          <i class="bi bi-megaphone me-2"></i>Kelola Pengumuman (<?= $totalPengumuman ?> aktif)
        </a>
        <a href="<?= e(url('admin/export_csv.php')) ?>" class="btn btn-outline-success text-start rounded-3 py-2">
          <i class="bi bi-file-earmark-spreadsheet me-2"></i>Ekspor Seluruh Data ke CSV
        </a>
      </div>

      <div class="mt-auto">
        <div class="small fw-semibold text-muted mb-2">Proporsi Pendaftar</div>
        <?php
        $bars = [
            ['Draft', $statusCounts['draft'], 'bg-secondary'],
            ['Menunggu', $statusCounts['menunggu_verifikasi'], 'bg-warning'],
            ['Diverifikasi', $statusCounts['diverifikasi'], 'bg-info'],
            ['Diterima', $statusCounts['diterima'], 'bg-success'],
            ['Ditolak', $statusCounts['ditolak'], 'bg-danger'],
        ];
        foreach ($bars as [$lbl, $cnt, $cls]):
            $pct = $totalPendaftar > 0 ? round(($cnt / $totalPendaftar) * 100) : 0;
        ?>
          <div class="mb-2">
            <div class="d-flex justify-content-between small">
              <span><?= e($lbl) ?></span>
              <span class="fw-semibold"><?= $cnt ?> (<?= $pct ?>%)</span>
            </div>
            <div class="progress" style="height: 6px;">
              <div class="progress-bar <?= e($cls) ?>" style="width: <?= $pct ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Pendaftar Terbaru -->
<div class="card-modern p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h5 fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Registrasi Akun Terbaru</h2>
    <a href="<?= e(url('admin/peserta.php')) ?>" class="small fw-semibold text-decoration-none">Lihat Semua Peserta</a>
  </div>

  <?php if (empty($recentList)): ?>
    <p class="text-muted small mb-0">Belum ada pendaftar yang terdaftar.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-modern table-hover mb-0">
        <thead>
          <tr>
            <th>No. Pendaftaran</th>
            <th>Nama Lengkap</th>
            <th>Email</th>
            <th>Status</th>
            <th>Tanggal Daftar</th>
            <th class="text-end">Detail</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentList as $r):
              $st = status_meta((string) $r['status']);
          ?>
            <tr>
              <td class="fw-semibold"><?= e($r['nomor_pendaftaran']) ?></td>
              <td><?= e($r['nama_lengkap']) ?></td>
              <td class="small text-muted"><?= e($r['email']) ?></td>
              <td><span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span></td>
              <td class="small"><?= e(format_tanggal($r['created_at'], true)) ?></td>
              <td class="text-end">
                <a href="<?= e(url('admin/detail_peserta.php?id=' . (int) $r['peserta_id'])) ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                  Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
