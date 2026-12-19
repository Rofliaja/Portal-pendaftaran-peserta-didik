<?php
/**
 * Halaman Unggah & Kelola Dokumen Persyaratan Peserta
 */

declare(strict_types=1);

$pageTitle = 'Dokumen Persyaratan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/peserta_data.php';

$user = require_role('peserta');
$pdo = get_db();
$bundle = load_peserta_bundle($pdo, (int) $user['id']);

$peserta = $bundle['peserta'];
$pendaftaran = $bundle['pendaftaran'];
$dokumenMap = $bundle['dokumen'];
$pesertaId = (int) $peserta['id'];
$isEditable = ($pendaftaran['status'] === 'draft');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isEditable) {
        set_flash('warning', 'Dokumen tidak dapat diubah karena pendaftaran sudah dikirim.');
        redirect('peserta/dokumen.php');
    }

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect('peserta/dokumen.php');
    }

    $action = (string) ($_POST['doc_action'] ?? 'upload');
    $jenis = (string) ($_POST['jenis_dokumen'] ?? '');

    if ($action === 'delete') {
        $docId = (int) ($_POST['dokumen_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, nama_file_simpan FROM dokumen WHERE id = :id AND peserta_id = :pid LIMIT 1');
        $stmt->execute([':id' => $docId, ':pid' => $pesertaId]);
        $doc = $stmt->fetch();
        if ($doc) {
            $pdo->prepare('DELETE FROM dokumen WHERE id = :id AND peserta_id = :pid')->execute([
                ':id' => $docId,
                ':pid' => $pesertaId,
            ]);
            $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename((string) $doc['nama_file_simpan']);
            if (is_file($path)) {
                @unlink($path);
            }
            log_activity('delete_dokumen', ['dokumen_id' => $docId]);
            set_flash('success', 'Dokumen berhasil dihapus.');
        } else {
            set_flash('danger', 'Dokumen tidak ditemukan.');
        }
        redirect('peserta/dokumen.php');
    }

    if (!isset($_FILES['file_dokumen'])) {
        set_flash('danger', 'Pilih file yang akan diunggah.');
        redirect('peserta/dokumen.php');
    }

    $res = handle_document_upload($_FILES['file_dokumen'], $jenis, $pesertaId, $pdo);
    if ($res['ok']) {
        log_activity('upload_dokumen', ['jenis' => $jenis]);
        set_flash('success', 'Dokumen berhasil diunggah: ' . $res['filename']);
    } else {
        set_flash('danger', $res['error']);
    }
    redirect('peserta/dokumen.php');
}

require_once __DIR__ . '/../includes/navbar.php';
log_activity('view_peserta_dokumen');
?>

<main class="py-4">
  <div class="container">
    <?php require __DIR__ . '/../includes/alerts.php'; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h1 class="h3 fw-bold mb-1">Dokumen Persyaratan</h1>
        <p class="text-muted small mb-0">Unggah berkas dengan format JPG, PNG, atau PDF (maks. 2 MB per file).</p>
      </div>
      <a href="<?= e(url('peserta/formulir.php?step=4')) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Formulir
      </a>
    </div>

    <?php if (!$isEditable): ?>
      <div class="alert alert-info border-0 shadow-sm mb-4">
        <i class="bi bi-lock-fill me-2"></i>Pendaftaran sudah dikirim. Dokumen hanya dapat dilihat, tidak dapat diubah.
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach (dokumen_types() as $jenis => $meta):
          $doc = $dokumenMap[$jenis] ?? null;
      ?>
        <div class="col-md-6">
          <div class="card-modern p-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <div>
                <h2 class="h6 fw-bold mb-1">
                  <?= e($meta['label']) ?>
                  <?php if ($meta['required']): ?><span class="text-danger">*</span><?php endif; ?>
                </h2>
                <div class="small text-muted"><?= e($meta['hint']) ?></div>
              </div>
              <?php if ($doc): ?>
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">Terunggah</span>
              <?php elseif ($meta['required']): ?>
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2">Belum Ada</span>
              <?php else: ?>
                <span class="badge bg-light text-muted border rounded-pill px-3 py-2">Opsional</span>
              <?php endif; ?>
            </div>

            <?php if ($doc): ?>
              <div class="p-3 rounded-3 bg-light border my-3">
                <div class="fw-semibold small text-truncate mb-1">
                  <i class="bi bi-file-earmark-check text-success me-1"></i><?= e($doc['nama_file_asli']) ?>
                </div>
                <div class="small text-muted mb-2">
                  Ukuran: <?= e(format_bytes((int) $doc['ukuran_file'])) ?> &bull; Diunggah: <?= e(format_tanggal($doc['uploaded_at'], true)) ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                  <a href="<?= e(url('peserta/dokumen_view.php?id=' . (int) $doc['id'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill">
                    <i class="bi bi-eye me-1"></i>Lihat Berkas
                  </a>
                  <a href="<?= e(url('peserta/dokumen_view.php?id=' . (int) $doc['id'] . '&download=1')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-download me-1"></i>Unduh
                  </a>
                  <?php if ($isEditable): ?>
                    <form method="post" action="<?= e(url('peserta/dokumen.php')) ?>" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="doc_action" value="delete">
                      <input type="hidden" name="dokumen_id" value="<?= (int) $doc['id'] ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill" data-confirm="Hapus dokumen ini?">
                        <i class="bi bi-trash me-1"></i>Hapus
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            <?php else: ?>
              <div class="p-3 rounded-3 border border-dashed text-center text-muted small my-3">
                Belum ada berkas yang diunggah untuk kategori ini.
              </div>
            <?php endif; ?>

            <?php if ($isEditable): ?>
              <form method="post" action="<?= e(url('peserta/dokumen.php')) ?>" enctype="multipart/form-data" class="mt-auto pt-2">
                <?= csrf_field() ?>
                <input type="hidden" name="doc_action" value="upload">
                <input type="hidden" name="jenis_dokumen" value="<?= e($jenis) ?>">
                <div class="input-group input-group-sm">
                  <input type="file" class="form-control" name="file_dokumen" accept="<?= e($meta['accept']) ?>" data-max-size="<?= MAX_UPLOAD_SIZE ?>" required>
                  <button type="submit" class="btn btn-navy">
                    <i class="bi bi-cloud-upload me-1"></i><?= $doc ? 'Ganti' : 'Unggah' ?>
                  </button>
                </div>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
