<?php
/**
 * Manajemen Data Peserta — Pencarian, Filter Status, Pagination, dan Ekspor CSV
 */

declare(strict_types=1);

$pageTitle = 'Data Peserta';
$adminHeading = 'Manajemen Data Pendaftar';
$adminSubheading = 'Cari, filter, periksa detail, dan ekspor data seluruh calon peserta';
$isAdminLayout = true;

require_once __DIR__ . '/../includes/header.php';
$user = require_role('admin');
$pdo = get_db();

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$allowedStatuses = ['draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(p.nama_lengkap LIKE :q1 OR p.email LIKE :q2 OR reg.nomor_pendaftaran LIKE :q3 OR p.nik LIKE :q4 OR pend.asal_sekolah LIKE :q5)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
}

if ($statusFilter !== '') {
    $where[] = 'reg.status = :status';
    $params[':status'] = $statusFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countSql = "SELECT COUNT(*)
             FROM pendaftaran reg
             INNER JOIN peserta p ON p.id = reg.peserta_id
             LEFT JOIN pendidikan pend ON pend.peserta_id = p.id
             {$whereSql}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataSql = "SELECT p.id AS peserta_id, p.nama_lengkap, p.nik, p.email, p.no_telepon,
                   pend.asal_sekolah, pend.jurusan, pend.nilai_rata_rata,
                   reg.nomor_pendaftaran, reg.status, reg.submitted_at, reg.created_at,
                   (SELECT COUNT(*) FROM dokumen d WHERE d.peserta_id = p.id) AS total_dokumen
            FROM pendaftaran reg
            INNER JOIN peserta p ON p.id = reg.peserta_id
            LEFT JOIN pendidikan pend ON pend.peserta_id = p.id
            {$whereSql}
            ORDER BY reg.created_at DESC, reg.id DESC
            LIMIT :limit OFFSET :offset";

$dataStmt = $pdo->prepare($dataSql);
foreach ($params as $k => $v) {
    $dataStmt->bindValue($k, $v, PDO::PARAM_STR);
}
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$rows = $dataStmt->fetchAll();

$exportUrl = url('admin/export_csv.php?' . http_build_query([
    'q' => $q,
    'status' => $statusFilter,
]));

require_once __DIR__ . '/../includes/sidebar.php';
log_activity('view_admin_peserta', ['has_search' => $q !== '', 'status' => $statusFilter]);
?>

<div class="card-modern p-4 mb-4">
  <form method="get" action="<?= e(url('admin/peserta.php')) ?>" class="row g-3 align-items-end">
    <div class="col-md-5">
      <label for="q" class="form-label small fw-semibold">Pencarian Peserta</label>
      <div class="input-group">
        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
        <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>"
               placeholder="Nama, email, no. pendaftaran, NIK, atau sekolah...">
      </div>
    </div>

    <div class="col-md-3">
      <label for="status" class="form-label small fw-semibold">Filter Status</label>
      <select class="form-select" id="status" name="status">
        <option value="">Semua Status</option>
        <?php foreach ($allowedStatuses as $stKey):
            $stMeta = status_meta($stKey);
        ?>
          <option value="<?= e($stKey) ?>" <?= $statusFilter === $stKey ? 'selected' : '' ?>>
            <?= e($stMeta['label']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-4 d-flex flex-wrap gap-2">
      <button type="submit" class="btn btn-navy rounded-3 px-3">
        <i class="bi bi-funnel me-1"></i>Terapkan
      </button>
      <a href="<?= e(url('admin/peserta.php')) ?>" class="btn btn-outline-secondary rounded-3">Reset</a>
      <a href="<?= e($exportUrl) ?>" class="btn btn-success rounded-3 ms-auto">
        <i class="bi bi-download me-1"></i>Ekspor CSV
      </a>
    </div>
  </form>
</div>

<div class="card-modern p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="small text-muted">
      Menampilkan <strong><?= count($rows) ?></strong> dari <strong><?= $totalRows ?></strong> pendaftar
    </div>
    <div class="small text-muted">Halaman <?= $page ?> dari <?= $totalPages ?></div>
  </div>

  <?php if (empty($rows)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-inbox fs-1 d-block mb-2"></i>
      Tidak ada data peserta yang sesuai dengan kriteria pencarian.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-modern table-hover mb-0">
        <thead>
          <tr>
            <th>No. Pendaftaran</th>
            <th>Nama &amp; Kontak</th>
            <th>Asal Sekolah</th>
            <th>Nilai</th>
            <th>Dokumen</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row):
              $st = status_meta((string) $row['status']);
          ?>
            <tr>
              <td class="fw-semibold text-nowrap"><?= e($row['nomor_pendaftaran']) ?></td>
              <td>
                <div class="fw-semibold"><?= e($row['nama_lengkap']) ?></div>
                <div class="small text-muted"><?= e($row['email']) ?> &bull; <?= e($row['no_telepon']) ?></div>
              </td>
              <td>
                <div><?= e($row['asal_sekolah'] ?: '-') ?></div>
                <div class="small text-muted"><?= e($row['jurusan'] ?: '-') ?></div>
              </td>
              <td><?= e($row['nilai_rata_rata'] !== null ? (string) $row['nilai_rata_rata'] : '-') ?></td>
              <td>
                <span class="badge bg-light text-dark border"><?= (int) $row['total_dokumen'] ?> berkas</span>
              </td>
              <td>
                <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
              </td>
              <td class="text-end text-nowrap">
                <a href="<?= e(url('admin/detail_peserta.php?id=' . (int) $row['peserta_id'])) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                  <i class="bi bi-eye me-1"></i>Detail &amp; Verifikasi
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
      <nav aria-label="Navigasi halaman" class="mt-4">
        <ul class="pagination justify-content-end mb-0">
          <?php
          $buildPageUrl = static fn (int $pNum): string => url('admin/peserta.php?' . http_build_query([
              'q' => $q,
              'status' => $statusFilter,
              'page' => $pNum,
          ]));
          ?>
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e($buildPageUrl(max(1, $page - 1))) ?>">Sebelumnya</a>
          </li>
          <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= e($buildPageUrl(min($totalPages, $page + 1))) ?>">Berikutnya</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
