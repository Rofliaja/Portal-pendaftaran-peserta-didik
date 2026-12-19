<?php
/**
 * Detail Lengkap Peserta, Pemeriksaan Dokumen, & Panel Verifikasi Admin
 */

declare(strict_types=1);

$pageTitle = 'Detail Peserta';
$adminHeading = 'Detail & Pemeriksaan Pendaftar';
$adminSubheading = 'Periksa kelengkapan biodata, dokumen persyaratan, dan tetapkan status seleksi';
$isAdminLayout = true;

require_once __DIR__ . '/../includes/header.php';
$user = require_role('admin');
$pdo = get_db();

$pesertaId = (int) ($_GET['id'] ?? 0);
if ($pesertaId <= 0) {
    set_flash('danger', 'ID peserta tidak valid.');
    redirect('admin/peserta.php');
}

$stmt = $pdo->prepare(
    'SELECT p.*, pend.asal_sekolah, pend.jurusan, pend.tahun_lulus, pend.nilai_rata_rata,
            ot.nama_ayah, ot.nama_ibu, ot.pekerjaan_ortu, ot.no_telepon_ortu,
            reg.id AS pendaftaran_id, reg.nomor_pendaftaran, reg.periode, reg.status,
            reg.catatan_admin, reg.submitted_at, reg.verified_at
     FROM peserta p
     INNER JOIN pendaftaran reg ON reg.peserta_id = p.id
     LEFT JOIN pendidikan pend ON pend.peserta_id = p.id
     LEFT JOIN orang_tua ot ON ot.peserta_id = p.id
     WHERE p.id = :pid
     LIMIT 1'
);
$stmt->execute([':pid' => $pesertaId]);
$detail = $stmt->fetch();

if (!$detail) {
    set_flash('danger', 'Data peserta tidak ditemukan.');
    redirect('admin/peserta.php');
}

$docStmt = $pdo->prepare('SELECT * FROM dokumen WHERE peserta_id = :pid');
$docStmt->execute([':pid' => $pesertaId]);
$dokumenList = $docStmt->fetchAll();
$dokumenMap = [];
foreach ($dokumenList as $d) {
    $dokumenMap[$d['jenis_dokumen']] = $d;
}

$histStmt = $pdo->prepare(
    'SELECT r.*, u.nama_lengkap AS actor_name
     FROM riwayat_status r
     LEFT JOIN users u ON u.id = r.diubah_oleh
     WHERE r.pendaftaran_id = :pend_id
     ORDER BY r.created_at DESC, r.id DESC'
);
$histStmt->execute([':pend_id' => (int) $detail['pendaftaran_id']]);
$riwayat = $histStmt->fetchAll();

$statusInfo = status_meta((string) $detail['status']);

require_once __DIR__ . '/../includes/sidebar.php';
log_activity('view_admin_detail_peserta', ['peserta_id' => $pesertaId]);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div class="d-flex align-items-center gap-2">
    <a href="<?= e(url('admin/peserta.php')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
      <i class="bi bi-arrow-left me-1"></i>Daftar Peserta
    </a>
    <span class="badge bg-navy text-white px-3 py-2 rounded-pill" style="background-color: var(--navy-900);">
      <?= e($detail['nomor_pendaftaran']) ?>
    </span>
  </div>
  <span class="badge <?= e($statusInfo['badge']) ?> fs-6 px-3 py-2 rounded-pill">
    <i class="bi <?= e($statusInfo['icon']) ?> me-1"></i><?= e($statusInfo['label']) ?>
  </span>
</div>

<div class="row g-4">
  <!-- Kolom Kiri: Data Formulir & Dokumen -->
  <div class="col-lg-8">
    <!-- Data Pribadi -->
    <div class="card-modern p-4 mb-4">
      <h2 class="h5 fw-bold mb-3 pb-2 border-bottom"><i class="bi bi-person-vcard text-primary me-2"></i>Data Pribadi</h2>
      <div class="row g-3 small">
        <div class="col-md-6">
          <div class="text-muted">Nama Lengkap</div>
          <div class="fw-semibold fs-6"><?= e($detail['nama_lengkap']) ?></div>
        </div>
        <div class="col-md-6">
          <div class="text-muted">NIK</div>
          <div class="fw-semibold"><?= e($detail['nik'] ?: '-') ?></div>
        </div>
        <div class="col-md-6">
          <div class="text-muted">Tempat, Tanggal Lahir</div>
          <div class="fw-semibold"><?= e(($detail['tempat_lahir'] ?: '-') . ', ' . format_tanggal($detail['tanggal_lahir'])) ?></div>
        </div>
        <div class="col-md-6">
          <div class="text-muted">Jenis Kelamin</div>
          <div class="fw-semibold"><?= $detail['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($detail['jenis_kelamin'] === 'P' ? 'Perempuan' : '-') ?></div>
        </div>
        <div class="col-md-6">
          <div class="text-muted">Email</div>
          <div class="fw-semibold"><?= e($detail['email'] ?: '-') ?></div>
        </div>
        <div class="col-md-6">
          <div class="text-muted">Nomor Telepon</div>
          <div class="fw-semibold"><?= e($detail['no_telepon'] ?: '-') ?></div>
        </div>
        <div class="col-12">
          <div class="text-muted">Alamat Lengkap</div>
          <div class="fw-semibold"><?= e($detail['alamat'] ?: '-') ?></div>
        </div>
      </div>
    </div>

    <!-- Data Pendidikan & Orang Tua -->
    <div class="row g-4 mb-4">
      <div class="col-md-6">
        <div class="card-modern p-4 h-100">
          <h2 class="h6 fw-bold mb-3 pb-2 border-bottom"><i class="bi bi-mortarboard text-primary me-2"></i>Data Pendidikan</h2>
          <dl class="row small mb-0 gy-2">
            <dt class="col-5 text-muted">Asal Sekolah</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['asal_sekolah'] ?: '-') ?></dd>
            <dt class="col-5 text-muted">Jurusan</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['jurusan'] ?: '-') ?></dd>
            <dt class="col-5 text-muted">Tahun Lulus</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['tahun_lulus'] ?: '-') ?></dd>
            <dt class="col-5 text-muted">Nilai Rata-Rata</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['nilai_rata_rata'] !== null ? (string) $detail['nilai_rata_rata'] : '-') ?></dd>
          </dl>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card-modern p-4 h-100">
          <h2 class="h6 fw-bold mb-3 pb-2 border-bottom"><i class="bi bi-people text-primary me-2"></i>Data Orang Tua</h2>
          <dl class="row small mb-0 gy-2">
            <dt class="col-5 text-muted">Nama Ayah</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['nama_ayah'] ?: '-') ?></dd>
            <dt class="col-5 text-muted">Nama Ibu</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['nama_ibu'] ?: '-') ?></dd>
            <dt class="col-5 text-muted">Pekerjaan</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['pekerjaan_ortu'] ?: '-') ?></dd>
            <dt class="col-5 text-muted">No. Telepon</dt>
            <dd class="col-7 fw-semibold"><?= e($detail['no_telepon_ortu'] ?: '-') ?></dd>
          </dl>
        </div>
      </div>
    </div>

    <!-- Pemeriksaan Dokumen -->
    <div class="card-modern p-4">
      <h2 class="h5 fw-bold mb-3 pb-2 border-bottom"><i class="bi bi-folder2-open text-primary me-2"></i>Dokumen Persyaratan</h2>
      <div class="row g-3">
        <?php foreach (dokumen_types() as $jenis => $meta):
            $doc = $dokumenMap[$jenis] ?? null;
        ?>
          <div class="col-md-6">
            <div class="p-3 rounded-3 border bg-light-subtle h-100">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small"><?= e($meta['label']) ?></span>
                <?php if ($doc): ?>
                  <span class="badge bg-success-subtle text-success">Ada</span>
                <?php else: ?>
                  <span class="badge bg-secondary-subtle text-secondary">Kosong</span>
                <?php endif; ?>
              </div>

              <?php if ($doc): ?>
                <?php if (str_starts_with((string) $doc['mime_type'], 'image/')): ?>
                  <div class="mb-2 text-center bg-white border rounded-2 p-2">
                    <img src="<?= e(url('admin/dokumen_view.php?id=' . (int) $doc['id'])) ?>"
                         alt="<?= e($meta['label']) ?>" class="img-fluid rounded" style="max-height: 160px; object-fit: contain;">
                  </div>
                <?php endif; ?>
                <div class="small text-muted text-truncate mb-2"><?= e($doc['nama_file_asli']) ?> (<?= e(format_bytes((int) $doc['ukuran_file'])) ?>)</div>
                <div class="d-flex gap-2">
                  <a href="<?= e(url('admin/dokumen_view.php?id=' . (int) $doc['id'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill">
                    <i class="bi bi-eye me-1"></i>Buka
                  </a>
                  <a href="<?= e(url('admin/dokumen_view.php?id=' . (int) $doc['id'] . '&download=1')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-download me-1"></i>Unduh
                  </a>
                </div>
              <?php else: ?>
                <div class="small text-muted fst-italic">Peserta belum mengunggah dokumen ini.</div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Kolom Kanan: Form Verifikasi & Riwayat Status -->
  <div class="col-lg-4">
    <div class="card-modern p-4 mb-4">
      <h2 class="h5 fw-bold mb-3 pb-2 border-bottom"><i class="bi bi-patch-check text-primary me-2"></i>Verifikasi &amp; Status</h2>
      <form method="post" action="<?= e(url('admin/verifikasi.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="pendaftaran_id" value="<?= (int) $detail['pendaftaran_id'] ?>">
        <input type="hidden" name="peserta_id" value="<?= $pesertaId ?>">

        <div class="mb-3">
          <label for="status_baru" class="form-label fw-semibold small">Ubah Status Pendaftaran</label>
          <select class="form-select" id="status_baru" name="status_baru" required>
            <?php foreach (['draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima'] as $stOpt):
                $m = status_meta($stOpt);
            ?>
              <option value="<?= e($stOpt) ?>" <?= $detail['status'] === $stOpt ? 'selected' : '' ?>>
                <?= e($m['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="mb-3">
          <label for="catatan_admin" class="form-label fw-semibold small">Catatan untuk Peserta</label>
          <textarea class="form-control" id="catatan_admin" name="catatan_admin" rows="4"
                    placeholder="Berikan catatan hasil verifikasi atau alasan penolakan..."><?= e($detail['catatan_admin']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-accent w-100 rounded-3">
          <i class="bi bi-check2-circle me-1"></i>Simpan Keputusan Verifikasi
        </button>
      </form>
    </div>

    <div class="card-modern p-4">
      <h2 class="h6 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Status</h2>
      <?php if (empty($riwayat)): ?>
        <p class="small text-muted mb-0">Belum ada riwayat perubahan status.</p>
      <?php else: ?>
        <div class="timeline-list">
          <?php foreach ($riwayat as $r):
              $st = status_meta((string) $r['status_baru']);
          ?>
            <div class="timeline-item">
              <span class="timeline-dot"></span>
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge <?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
                <small class="text-muted"><?= e(format_tanggal($r['created_at'], true)) ?></small>
              </div>
              <?php if (!empty($r['catatan'])): ?>
                <div class="small text-dark"><?= e($r['catatan']) ?></div>
              <?php endif; ?>
              <?php if (!empty($r['actor_name'])): ?>
                <div class="small text-muted">Oleh: <?= e($r['actor_name']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
