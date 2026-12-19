<?php
/**
 * Manajemen Pengumuman oleh Admin (Create, Read, Update, Toggle Publish, Delete)
 */

declare(strict_types=1);

$pageTitle = 'Kelola Pengumuman';
$adminHeading = 'Manajemen Pengumuman';
$adminSubheading = 'Buat, ubah, publikasikan, atau arsipkan pengumuman untuk peserta';
$isAdminLayout = true;

require_once __DIR__ . '/../includes/header.php';
$user = require_role('admin');
$pdo = get_db();

$allowedKategori = ['umum', 'jadwal', 'seleksi', 'penting'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Token keamanan tidak valid.');
        redirect('admin/pengumuman.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM pengumuman WHERE id = :id')->execute([':id' => $id]);
            log_activity('admin_delete_pengumuman', ['id' => $id]);
            set_flash('success', 'Pengumuman berhasil dihapus.');
        }
        redirect('admin/pengumuman.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('UPDATE pengumuman SET is_published = 1 - is_published WHERE id = :id')
                ->execute([':id' => $id]);
            log_activity('admin_toggle_pengumuman', ['id' => $id]);
            set_flash('success', 'Status publikasi pengumuman berhasil diubah.');
        }
        redirect('admin/pengumuman.php');
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $judul = trim((string) ($_POST['judul'] ?? ''));
        $ringkasan = trim((string) ($_POST['ringkasan'] ?? ''));
        $isi = trim((string) ($_POST['isi'] ?? ''));
        $kategori = trim((string) ($_POST['kategori'] ?? 'umum'));
        $isPublished = isset($_POST['is_published']) ? 1 : 0;

        if (!in_array($kategori, $allowedKategori, true)) {
            $kategori = 'umum';
        }

        if (mb_strlen($judul) < 4 || mb_strlen($judul) > 200) {
            set_flash('danger', 'Judul pengumuman harus antara 4 hingga 200 karakter.');
            redirect('admin/pengumuman.php' . ($id > 0 ? '?edit=' . $id : ''));
        }
        if (mb_strlen($isi) < 10) {
            set_flash('danger', 'Isi pengumuman minimal 10 karakter.');
            redirect('admin/pengumuman.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        if ($id > 0) {
            $upd = $pdo->prepare(
                'UPDATE pengumuman
                 SET judul = :judul, ringkasan = :ringkasan, isi = :isi, kategori = :kat, is_published = :pub
                 WHERE id = :id'
            );
            $upd->execute([
                ':judul' => $judul,
                ':ringkasan' => $ringkasan !== '' ? mb_substr($ringkasan, 0, 300) : null,
                ':isi' => $isi,
                ':kat' => $kategori,
                ':pub' => $isPublished,
                ':id' => $id,
            ]);
            log_activity('admin_update_pengumuman', ['id' => $id]);
            set_flash('success', 'Pengumuman berhasil diperbarui.');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO pengumuman (judul, ringkasan, isi, kategori, is_published, created_by, published_at)
                 VALUES (:judul, :ringkasan, :isi, :kat, :pub, :uid, NOW())'
            );
            $ins->execute([
                ':judul' => $judul,
                ':ringkasan' => $ringkasan !== '' ? mb_substr($ringkasan, 0, 300) : null,
                ':isi' => $isi,
                ':kat' => $kategori,
                ':pub' => $isPublished,
                ':uid' => (int) $user['id'],
            ]);
            log_activity('admin_create_pengumuman', ['id' => (int) $pdo->lastInsertId()]);
            set_flash('success', 'Pengumuman baru berhasil disimpan.');
        }
        redirect('admin/pengumuman.php');
    }
}

$editItem = null;
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $eStmt = $pdo->prepare('SELECT * FROM pengumuman WHERE id = :id LIMIT 1');
    $eStmt->execute([':id' => $editId]);
    $editItem = $eStmt->fetch() ?: null;
}

$listStmt = $pdo->query(
    'SELECT p.*, u.nama_lengkap AS author_name
     FROM pengumuman p
     LEFT JOIN users u ON u.id = p.created_by
     ORDER BY p.published_at DESC, p.id DESC'
);
$items = $listStmt->fetchAll();

require_once __DIR__ . '/../includes/sidebar.php';
log_activity('view_admin_pengumuman');
?>

<div class="row g-4">
  <!-- Form Tambah / Edit Pengumuman -->
  <div class="col-lg-5">
    <div class="card-modern p-4">
      <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <h2 class="h5 fw-bold mb-0">
          <i class="bi <?= $editItem ? 'bi-pencil-square' : 'bi-plus-circle' ?> text-primary me-2"></i>
          <?= $editItem ? 'Edit Pengumuman' : 'Buat Pengumuman Baru' ?>
        </h2>
        <?php if ($editItem): ?>
          <a href="<?= e(url('admin/pengumuman.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Batal</a>
        <?php endif; ?>
      </div>

      <form method="post" action="<?= e(url('admin/pengumuman.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $editItem ? (int) $editItem['id'] : 0 ?>">

        <div class="mb-3">
          <label for="judul" class="form-label fw-semibold small">Judul Pengumuman</label>
          <input type="text" class="form-control" id="judul" name="judul" required maxlength="200"
                 value="<?= e($editItem['judul'] ?? '') ?>" placeholder="Contoh: Jadwal Seleksi Tahap 2">
        </div>

        <div class="mb-3">
          <label for="kategori" class="form-label fw-semibold small">Kategori</label>
          <select class="form-select" id="kategori" name="kategori">
            <?php foreach ($allowedKategori as $k): ?>
              <option value="<?= e($k) ?>" <?= ($editItem['kategori'] ?? 'umum') === $k ? 'selected' : '' ?>>
                <?= e(kategori_meta($k)['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label for="ringkasan" class="form-label fw-semibold small">Ringkasan Singkat (Opsional)</label>
          <input type="text" class="form-control" id="ringkasan" name="ringkasan" maxlength="300"
                 value="<?= e($editItem['ringkasan'] ?? '') ?>" placeholder="Ditampilkan di kartu beranda">
        </div>

        <div class="mb-3">
          <label for="isi" class="form-label fw-semibold small">Isi Pengumuman Lengkap</label>
          <textarea class="form-control" id="isi" name="isi" rows="6" required
                    placeholder="Tuliskan isi pengumuman lengkap..."><?= e($editItem['isi'] ?? '') ?></textarea>
        </div>

        <div class="form-check form-switch mb-4">
          <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                 <?= !$editItem || (int) $editItem['is_published'] === 1 ? 'checked' : '' ?>>
          <label class="form-check-label small fw-semibold" for="is_published">Publikasikan ke Beranda &amp; Dashboard Peserta</label>
        </div>

        <button type="submit" class="btn btn-accent w-100 rounded-3">
          <i class="bi bi-save me-1"></i><?= $editItem ? 'Simpan Perubahan' : 'Publikasikan Pengumuman' ?>
        </button>
      </form>
    </div>
  </div>

  <!-- Daftar Pengumuman -->
  <div class="col-lg-7">
    <div class="card-modern p-4">
      <h2 class="h5 fw-bold mb-3 pb-2 border-bottom">
        <i class="bi bi-megaphone text-primary me-2"></i>Daftar Pengumuman (<?= count($items) ?>)
      </h2>

      <?php if (empty($items)): ?>
        <p class="text-muted small mb-0">Belum ada pengumuman yang dibuat.</p>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($items as $item):
              $kat = kategori_meta((string) $item['kategori']);
          ?>
            <div class="p-3 rounded-3 border bg-light-subtle">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge <?= e($kat['badge']) ?>"><?= e($kat['label']) ?></span>
                  <?php if ((int) $item['is_published'] === 1): ?>
                    <span class="badge bg-success-subtle text-success">Terbit</span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary">Draft / Disembunyikan</span>
                  <?php endif; ?>
                </div>
                <small class="text-muted"><?= e(format_tanggal($item['published_at'], true)) ?></small>
              </div>

              <h3 class="h6 fw-bold mb-1"><?= e($item['judul']) ?></h3>
              <p class="small text-muted mb-3">
                <?= e($item['ringkasan'] ?: mb_strimwidth((string) $item['isi'], 0, 150, '...')) ?>
              </p>

              <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('admin/pengumuman.php?edit=' . (int) $item['id'])) ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                  <i class="bi bi-pencil me-1"></i>Edit
                </a>

                <form method="post" action="<?= e(url('admin/pengumuman.php')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                  <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-eye<?= (int) $item['is_published'] === 1 ? '-slash' : '' ?> me-1"></i>
                    <?= (int) $item['is_published'] === 1 ? 'Sembunyikan' : 'Terbitkan' ?>
                  </button>
                </form>

                <form method="post" action="<?= e(url('admin/pengumuman.php')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill" data-confirm="Hapus pengumuman ini secara permanen?">
                    <i class="bi bi-trash me-1"></i>Hapus
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
