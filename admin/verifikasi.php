<?php
/**
 * Antrean Verifikasi & Handler Perubahan Status Pendaftaran oleh Admin
 */

declare(strict_types=1);

$pageTitle = 'Verifikasi Pendaftaran';
$adminHeading = 'Verifikasi Pendaftaran';
$adminSubheading = 'Periksa berkas masuk dan tetapkan status verifikasi maupun kelulusan peserta';
$isAdminLayout = true;

require_once __DIR__ . '/../includes/header.php';
$user = require_role('admin');
$pdo = get_db();

$allowedStatuses = ['draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pesertaId = (int) ($_POST['peserta_id'] ?? 0);
    $pendaftaranId = (int) ($_POST['pendaftaran_id'] ?? 0);
    $redirectTarget = $pesertaId > 0 ? 'admin/detail_peserta.php?id=' . $pesertaId : 'admin/verifikasi.php';

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        redirect($redirectTarget);
    }

    $statusBaru = trim((string) ($_POST['status_baru'] ?? ''));
    $catatan = trim((string) ($_POST['catatan_admin'] ?? ''));

    if ($pendaftaranId <= 0 || !in_array($statusBaru, $allowedStatuses, true)) {
        set_flash('danger', 'Data verifikasi tidak valid.');
        redirect($redirectTarget);
    }

    $curStmt = $pdo->prepare('SELECT id, peserta_id, status FROM pendaftaran WHERE id = :id LIMIT 1');
    $curStmt->execute([':id' => $pendaftaranId]);
    $current = $curStmt->fetch();

    if (!$current) {
        set_flash('danger', 'Data pendaftaran tidak ditemukan.');
        redirect('admin/verifikasi.php');
    }

    $pesertaId = (int) $current['peserta_id'];
    $redirectTarget = 'admin/detail_peserta.php?id=' . $pesertaId;
    $statusLama = (string) $current['status'];

    try {
        $pdo->beginTransaction();

        $isVerifiedState = in_array($statusBaru, ['diverifikasi', 'ditolak', 'diterima'], true);
        $upd = $pdo->prepare(
            'UPDATE pendaftaran
             SET status = :status,
                 catatan_admin = :catatan,
                 verified_at = CASE WHEN :is_ver = 1 THEN NOW() ELSE verified_at END,
                 verified_by = CASE WHEN :is_ver2 = 1 THEN :admin_id ELSE verified_by END
             WHERE id = :id'
        );
        $upd->execute([
            ':status' => $statusBaru,
            ':catatan' => $catatan !== '' ? $catatan : null,
            ':is_ver' => $isVerifiedState ? 1 : 0,
            ':is_ver2' => $isVerifiedState ? 1 : 0,
            ':admin_id' => (int) $user['id'],
            ':id' => $pendaftaranId,
        ]);

        $riwayatCatatan = $catatan !== ''
            ? $catatan
            : ('Status diperbarui oleh admin menjadi ' . status_meta($statusBaru)['label'] . '.');

        $pdo->prepare(
            'INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, catatan, diubah_oleh)
             VALUES (:pend_id, :lama, :baru, :catatan, :uid)'
        )->execute([
            ':pend_id' => $pendaftaranId,
            ':lama' => $statusLama,
            ':baru' => $statusBaru,
            ':catatan' => $riwayatCatatan,
            ':uid' => (int) $user['id'],
        ]);

        $pdo->commit();

        log_activity('admin_verifikasi_update', [
            'pendaftaran_id' => $pendaftaranId,
            'from' => $statusLama,
            'to' => $statusBaru,
        ]);
        set_flash('success', 'Status pendaftaran berhasil diperbarui menjadi "' . status_meta($statusBaru)['label'] . '".');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[Verifikasi Error] ' . $e->getMessage());
        set_flash('danger', 'Gagal memperbarui status verifikasi.');
    }

    redirect($redirectTarget);
}

// Halaman Antrean Verifikasi (GET)
$tab = (string) ($_GET['tab'] ?? 'menunggu_verifikasi');
if (!in_array($tab, ['menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima'], true)) {
    $tab = 'menunggu_verifikasi';
}

$stmt = $pdo->prepare(
    'SELECT reg.id AS pendaftaran_id, reg.nomor_pendaftaran, reg.status, reg.submitted_at, reg.verified_at, reg.catatan_admin,
            p.id AS peserta_id, p.nama_lengkap, p.email, p.no_telepon,
            pend.asal_sekolah, pend.nilai_rata_rata,
            (SELECT COUNT(*) FROM dokumen d WHERE d.peserta_id = p.id) AS jumlah_dokumen
     FROM pendaftaran reg
     INNER JOIN peserta p ON p.id = reg.peserta_id
     LEFT JOIN pendidikan pend ON pend.peserta_id = p.id
     WHERE reg.status = :st
     ORDER BY COALESCE(reg.submitted_at, reg.created_at) ASC'
);
$stmt->execute([':st' => $tab]);
$list = $stmt->fetchAll();

require_once __DIR__ . '/../includes/sidebar.php';
log_activity('view_admin_verifikasi', ['tab' => $tab]);
?>

<ul class="nav nav-pills mb-4 gap-2">
  <?php
  $tabs = [
      'menunggu_verifikasi' => 'Menunggu Verifikasi',
      'diverifikasi' => 'Sudah Diverifikasi',
      'diterima' => 'Diterima',
      'ditolak' => 'Ditolak',
  ];
  foreach ($tabs as $tKey => $tLabel): ?>
    <li class="nav-item">
      <a class="nav-link rounded-pill <?= $tab === $tKey ? 'active bg-navy' : 'bg-white border text-dark' ?>"
         style="<?= $tab === $tKey ? 'background-color: var(--navy-900);' : '' ?>"
         href="<?= e(url('admin/verifikasi.php?tab=' . $tKey)) ?>">
        <?= e($tLabel) ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="card-modern p-4">
  <?php if (empty($list)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-check2-all fs-1 d-block mb-2"></i>
      Tidak ada pendaftar pada status <strong><?= e($tabs[$tab]) ?></strong>.
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-modern table-hover mb-0">
        <thead>
          <tr>
            <th>No. Pendaftaran</th>
            <th>Nama Peserta</th>
            <th>Asal Sekolah</th>
            <th>Nilai</th>
            <th>Berkas</th>
            <th>Dikirim</th>
            <th class="text-end">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $row): ?>
            <tr>
              <td class="fw-semibold"><?= e($row['nomor_pendaftaran']) ?></td>
              <td>
                <div class="fw-semibold"><?= e($row['nama_lengkap']) ?></div>
                <div class="small text-muted"><?= e($row['email']) ?></div>
              </td>
              <td><?= e($row['asal_sekolah'] ?: '-') ?></td>
              <td><?= e($row['nilai_rata_rata'] !== null ? (string) $row['nilai_rata_rata'] : '-') ?></td>
              <td><span class="badge bg-light text-dark border"><?= (int) $row['jumlah_dokumen'] ?> file</span></td>
              <td class="small"><?= e(format_tanggal($row['submitted_at'], true)) ?></td>
              <td class="text-end">
                <a href="<?= e(url('admin/detail_peserta.php?id=' . (int) $row['peserta_id'])) ?>" class="btn btn-navy btn-sm rounded-pill px-3">
                  <i class="bi bi-search me-1"></i>Periksa &amp; Putuskan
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
