<?php
/**
 * Formulir Pendaftaran Multi-Step (Data Pribadi, Pendidikan, Orang Tua, Dokumen & Kirim)
 */

declare(strict_types=1);

$pageTitle = 'Formulir Pendaftaran';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/peserta_data.php';

$user = require_role('peserta');
$pdo = get_db();
$bundle = load_peserta_bundle($pdo, (int) $user['id']);

$peserta = $bundle['peserta'];
$pendidikan = $bundle['pendidikan'];
$orangTua = $bundle['orang_tua'];
$pendaftaran = $bundle['pendaftaran'];
$dokumenMap = $bundle['dokumen'];
$completeness = $bundle['completeness'];

$pesertaId = (int) $peserta['id'];
$isEditable = ($pendaftaran['status'] === 'draft');
$initialStep = max(1, min(4, (int) ($_GET['step'] ?? $_POST['active_step'] ?? 1)));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isEditable) {
        set_flash('warning', 'Formulir sudah dikirim dan tidak dapat diubah lagi.');
        redirect('peserta/formulir.php');
    }

    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.';
    } else {
        $action = (string) ($_POST['form_action'] ?? 'save_draft');
        $isFinalSubmit = ($action === 'submit_final');

        // Ambil input Data Pribadi
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $nik = trim((string) ($_POST['nik'] ?? ''));
        $tempatLahir = trim((string) ($_POST['tempat_lahir'] ?? ''));
        $tanggalLahir = trim((string) ($_POST['tanggal_lahir'] ?? ''));
        $jenisKelamin = trim((string) ($_POST['jenis_kelamin'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $noTelepon = trim((string) ($_POST['no_telepon'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        // Ambil input Data Pendidikan
        $asalSekolah = trim((string) ($_POST['asal_sekolah'] ?? ''));
        $jurusan = trim((string) ($_POST['jurusan'] ?? ''));
        $tahunLulusRaw = trim((string) ($_POST['tahun_lulus'] ?? ''));
        $nilaiRaw = str_replace(',', '.', trim((string) ($_POST['nilai_rata_rata'] ?? '')));

        // Ambil input Data Orang Tua
        $namaAyah = trim((string) ($_POST['nama_ayah'] ?? ''));
        $namaIbu = trim((string) ($_POST['nama_ibu'] ?? ''));
        $pekerjaanOrtu = trim((string) ($_POST['pekerjaan_ortu'] ?? ''));
        $noTeleponOrtu = trim((string) ($_POST['no_telepon_ortu'] ?? ''));

        // Validasi format field jika diisi (atau wajib saat submit_final)
        if ($nama === '' || mb_strlen($nama) < 3 || mb_strlen($nama) > 150) {
            $errors[] = 'Nama lengkap harus diisi (3–150 karakter).';
        }
        if ($nik !== '' || $isFinalSubmit) {
            if (!preg_match('/^\d{16}$/', $nik)) {
                $errors[] = 'NIK harus terdiri dari tepat 16 digit angka.';
            } else {
                $nikChk = $pdo->prepare('SELECT id FROM peserta WHERE nik = :nik AND id <> :pid LIMIT 1');
                $nikChk->execute([':nik' => $nik, ':pid' => $pesertaId]);
                if ($nikChk->fetch()) {
                    $errors[] = 'NIK tersebut sudah terdaftar pada peserta lain.';
                }
            }
        }
        if ($isFinalSubmit && $tempatLahir === '') {
            $errors[] = 'Tempat lahir wajib diisi.';
        }
        if ($tanggalLahir !== '' || $isFinalSubmit) {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $tanggalLahir);
            if (!$dt || $dt->format('Y-m-d') !== $tanggalLahir || $dt > new DateTimeImmutable('today')) {
                $errors[] = 'Tanggal lahir tidak valid.';
            }
        }
        if (($jenisKelamin !== '' && !in_array($jenisKelamin, ['L', 'P'], true)) || ($isFinalSubmit && $jenisKelamin === '')) {
            $errors[] = 'Pilih jenis kelamin yang valid.';
        }
        if ($isFinalSubmit && mb_strlen($alamat) < 10) {
            $errors[] = 'Alamat lengkap minimal 10 karakter.';
        }
        if (($noTelepon !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $noTelepon)) || ($isFinalSubmit && $noTelepon === '')) {
            $errors[] = 'Nomor telepon peserta tidak valid.';
        }
        if (($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) || ($isFinalSubmit && $email === '')) {
            $errors[] = 'Email peserta tidak valid.';
        }

        if ($isFinalSubmit && $asalSekolah === '') {
            $errors[] = 'Asal sekolah wajib diisi.';
        }
        if ($isFinalSubmit && $jurusan === '') {
            $errors[] = 'Jurusan asal sekolah wajib diisi.';
        }
        $tahunLulus = null;
        if ($tahunLulusRaw !== '' || $isFinalSubmit) {
            if (!preg_match('/^\d{4}$/', $tahunLulusRaw) || (int) $tahunLulusRaw < 1990 || (int) $tahunLulusRaw > ((int) date('Y') + 1)) {
                $errors[] = 'Tahun lulus tidak valid.';
            } else {
                $tahunLulus = (int) $tahunLulusRaw;
            }
        }
        $nilaiRata = null;
        if ($nilaiRaw !== '' || $isFinalSubmit) {
            if (!is_numeric($nilaiRaw) || (float) $nilaiRaw < 0 || (float) $nilaiRaw > 100) {
                $errors[] = 'Nilai rata-rata harus berupa angka antara 0 hingga 100.';
            } else {
                $nilaiRata = round((float) $nilaiRaw, 2);
            }
        }

        if ($isFinalSubmit && ($namaAyah === '' || $namaIbu === '' || $pekerjaanOrtu === '')) {
            $errors[] = 'Data nama ayah, nama ibu, dan pekerjaan orang tua wajib diisi.';
        }
        if (($noTeleponOrtu !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $noTeleponOrtu)) || ($isFinalSubmit && $noTeleponOrtu === '')) {
            $errors[] = 'Nomor telepon orang tua tidak valid.';
        }

        // Proses upload file jika ada file dipilih di Step 4
        if (empty($errors)) {
            foreach (array_keys(dokumen_types()) as $jenis) {
                if (isset($_FILES['dokumen_' . $jenis]) && (int) $_FILES['dokumen_' . $jenis]['error'] !== UPLOAD_ERR_NO_FILE) {
                    $upRes = handle_document_upload($_FILES['dokumen_' . $jenis], $jenis, $pesertaId, $pdo);
                    if (!$upRes['ok']) {
                        $errors[] = dokumen_types()[$jenis]['label'] . ': ' . $upRes['error'];
                    }
                }
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $pdo->prepare(
                    'UPDATE peserta
                     SET nama_lengkap = :nama, nik = :nik, tempat_lahir = :tl, tanggal_lahir = :tgl,
                         jenis_kelamin = :jk, alamat = :alamat, no_telepon = :telp, email = :email
                     WHERE id = :pid'
                )->execute([
                    ':nama' => $nama,
                    ':nik' => $nik !== '' ? $nik : null,
                    ':tl' => $tempatLahir !== '' ? $tempatLahir : null,
                    ':tgl' => $tanggalLahir !== '' ? $tanggalLahir : null,
                    ':jk' => $jenisKelamin !== '' ? $jenisKelamin : null,
                    ':alamat' => $alamat !== '' ? $alamat : null,
                    ':telp' => $noTelepon !== '' ? $noTelepon : null,
                    ':email' => $email !== '' ? $email : null,
                    ':pid' => $pesertaId,
                ]);

                $pdo->prepare(
                    'UPDATE pendidikan
                     SET asal_sekolah = :sekolah, jurusan = :jurusan, tahun_lulus = :tahun, nilai_rata_rata = :nilai
                     WHERE peserta_id = :pid'
                )->execute([
                    ':sekolah' => $asalSekolah !== '' ? $asalSekolah : null,
                    ':jurusan' => $jurusan !== '' ? $jurusan : null,
                    ':tahun' => $tahunLulus,
                    ':nilai' => $nilaiRata,
                    ':pid' => $pesertaId,
                ]);

                $pdo->prepare(
                    'UPDATE orang_tua
                     SET nama_ayah = :ayah, nama_ibu = :ibu, pekerjaan_ortu = :kerja, no_telepon_ortu = :telp
                     WHERE peserta_id = :pid'
                )->execute([
                    ':ayah' => $namaAyah !== '' ? $namaAyah : null,
                    ':ibu' => $namaIbu !== '' ? $namaIbu : null,
                    ':kerja' => $pekerjaanOrtu !== '' ? $pekerjaanOrtu : null,
                    ':telp' => $noTeleponOrtu !== '' ? $noTeleponOrtu : null,
                    ':pid' => $pesertaId,
                ]);

                if ($isFinalSubmit) {
                    // Cek kelengkapan dokumen wajib di DB setelah upload
                    $docChk = $pdo->prepare('SELECT jenis_dokumen FROM dokumen WHERE peserta_id = :pid');
                    $docChk->execute([':pid' => $pesertaId]);
                    $uploadedTypes = $docChk->fetchAll(PDO::FETCH_COLUMN);
                    $missingDocs = array_diff(['foto', 'kartu_identitas', 'ijazah'], $uploadedTypes);

                    if (!empty($missingDocs)) {
                        $pdo->commit();
                        $labels = [];
                        foreach ($missingDocs as $md) {
                            $labels[] = dokumen_types()[$md]['label'];
                        }
                        $errors[] = 'Data tersimpan sebagai Draft, tetapi dokumen wajib belum lengkap: ' . implode(', ', $labels);
                        $initialStep = 4;
                    } else {
                        $pdo->prepare(
                            'UPDATE pendaftaran
                             SET status = :st, submitted_at = NOW()
                             WHERE id = :id'
                        )->execute([
                            ':st' => 'menunggu_verifikasi',
                            ':id' => (int) $pendaftaran['id'],
                        ]);

                        $pdo->prepare(
                            'INSERT INTO riwayat_status (pendaftaran_id, status_lama, status_baru, catatan, diubah_oleh)
                             VALUES (:pend_id, :lama, :baru, :catatan, :uid)'
                        )->execute([
                            ':pend_id' => (int) $pendaftaran['id'],
                            ':lama' => 'draft',
                            ':baru' => 'menunggu_verifikasi',
                            ':catatan' => 'Peserta mengirimkan formulir pendaftaran final.',
                            ':uid' => (int) $user['id'],
                        ]);

                        $pdo->commit();
                        log_activity('submit_pendaftaran');
                        set_flash('success', 'Formulir pendaftaran berhasil dikirim! Status Anda kini Menunggu Verifikasi.');
                        redirect('peserta/status.php');
                    }
                } else {
                    $pdo->commit();
                    log_activity('save_draft_formulir', ['step' => $initialStep]);
                    set_flash('success', 'Perubahan formulir berhasil disimpan sebagai Draft.');
                    redirect('peserta/formulir.php?step=' . $initialStep);
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('[Formulir Error] ' . $e->getMessage());
                $errors[] = 'Terjadi kesalahan saat menyimpan formulir.';
            }
        }

        // Muat ulang bundle agar tampilan terbaru ter-render jika ada error validasi
        $bundle = load_peserta_bundle($pdo, (int) $user['id']);
        $peserta = $bundle['peserta'];
        $pendidikan = $bundle['pendidikan'];
        $orangTua = $bundle['orang_tua'];
        $pendaftaran = $bundle['pendaftaran'];
        $dokumenMap = $bundle['dokumen'];
        $completeness = $bundle['completeness'];

        // Pertahankan input yang baru diketik pengguna saat error
        $peserta['nama_lengkap'] = $nama ?? $peserta['nama_lengkap'];
        $peserta['nik'] = $nik ?? $peserta['nik'];
        $peserta['tempat_lahir'] = $tempatLahir ?? $peserta['tempat_lahir'];
        $peserta['tanggal_lahir'] = $tanggalLahir ?? $peserta['tanggal_lahir'];
        $peserta['jenis_kelamin'] = $jenisKelamin ?? $peserta['jenis_kelamin'];
        $peserta['alamat'] = $alamat ?? $peserta['alamat'];
        $peserta['no_telepon'] = $noTelepon ?? $peserta['no_telepon'];
        $peserta['email'] = $email ?? $peserta['email'];

        $pendidikan['asal_sekolah'] = $asalSekolah ?? $pendidikan['asal_sekolah'];
        $pendidikan['jurusan'] = $jurusan ?? $pendidikan['jurusan'];
        $pendidikan['tahun_lulus'] = $tahunLulusRaw ?? $pendidikan['tahun_lulus'];
        $pendidikan['nilai_rata_rata'] = $nilaiRaw ?? $pendidikan['nilai_rata_rata'];

        $orangTua['nama_ayah'] = $namaAyah ?? $orangTua['nama_ayah'];
        $orangTua['nama_ibu'] = $namaIbu ?? $orangTua['nama_ibu'];
        $orangTua['pekerjaan_ortu'] = $pekerjaanOrtu ?? $orangTua['pekerjaan_ortu'];
        $orangTua['no_telepon_ortu'] = $noTeleponOrtu ?? $orangTua['no_telepon_ortu'];
    }
}

$statusInfo = status_meta((string) $pendaftaran['status']);
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="py-4">
  <div class="container">
    <?php require __DIR__ . '/../includes/alerts.php'; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h1 class="h3 fw-bold mb-1">Formulir Pendaftaran</h1>
        <p class="text-muted small mb-0">No. Pendaftaran: <strong><?= e($pendaftaran['nomor_pendaftaran']) ?></strong> &bull; Kelengkapan saat ini: <strong><?= (int) $completeness['percent'] ?>%</strong></p>
      </div>
      <span class="badge <?= e($statusInfo['badge']) ?> px-3 py-2 rounded-pill">
        <i class="bi <?= e($statusInfo['icon']) ?> me-1"></i><?= e($statusInfo['label']) ?>
      </span>
    </div>

    <?php if (!$isEditable): ?>
      <div class="alert alert-info border-0 shadow-sm mb-4">
        <i class="bi bi-lock-fill me-2"></i>Formulir telah dikirimkan dan saat ini berstatus <strong><?= e($statusInfo['label']) ?></strong>. Data ditampilkan dalam mode baca-saja.
      </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-danger border-0 shadow-sm mb-4">
        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Terdapat kesalahan pada isian Anda:</div>
        <ul class="mb-0 ps-3 small">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <!-- Indikator Kelengkapan -->
    <div class="card-modern p-3 mb-4">
      <div class="d-flex justify-content-between align-items-center small mb-1">
        <span class="fw-semibold">Indikator Kelengkapan Formulir</span>
        <span class="fw-bold text-primary"><?= (int) $completeness['percent'] ?>%</span>
      </div>
      <div class="progress" style="height: 9px;">
        <div class="progress-bar <?= $completeness['percent'] === 100 ? 'bg-success' : 'bg-primary' ?>"
             style="width: <?= (int) $completeness['percent'] ?>%"></div>
      </div>
    </div>

    <div id="registrationWizard" data-initial-step="<?= (int) $initialStep ?>">
      <!-- Stepper Header -->
      <div class="wizard-steps mb-4">
        <button type="button" class="wizard-step-btn <?= $completeness['sections']['pribadi']['ok'] ? 'completed' : '' ?>" data-step="1">
          <span class="step-num">1</span>
          <div>
            <div class="small text-muted">Langkah 1</div>
            <div class="fw-bold small">Data Pribadi</div>
          </div>
        </button>
        <button type="button" class="wizard-step-btn <?= $completeness['sections']['pendidikan']['ok'] ? 'completed' : '' ?>" data-step="2">
          <span class="step-num">2</span>
          <div>
            <div class="small text-muted">Langkah 2</div>
            <div class="fw-bold small">Pendidikan</div>
          </div>
        </button>
        <button type="button" class="wizard-step-btn <?= $completeness['sections']['orang_tua']['ok'] ? 'completed' : '' ?>" data-step="3">
          <span class="step-num">3</span>
          <div>
            <div class="small text-muted">Langkah 3</div>
            <div class="fw-bold small">Orang Tua</div>
          </div>
        </button>
        <button type="button" class="wizard-step-btn <?= $completeness['sections']['dokumen']['ok'] ? 'completed' : '' ?>" data-step="4">
          <span class="step-num">4</span>
          <div>
            <div class="small text-muted">Langkah 4</div>
            <div class="fw-bold small">Dokumen &amp; Kirim</div>
          </div>
        </button>
      </div>

      <form method="post" action="<?= e(url('peserta/formulir.php')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="active_step" id="activeStepInput" value="<?= (int) $initialStep ?>">
        <?php $ro = $isEditable ? '' : 'disabled'; ?>

        <!-- Step 1: Data Pribadi -->
        <div class="card-modern p-4 wizard-pane" data-step="1">
          <h2 class="h5 fw-bold mb-3 pb-2 border-bottom">1. Data Pribadi Calon Peserta</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($peserta['nama_lengkap']) ?>" required maxlength="150" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="nik" class="form-label fw-semibold">NIK (16 Digit) <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nik" name="nik" value="<?= e($peserta['nik']) ?>" pattern="\d{16}" maxlength="16" placeholder="16 digit angka sesuai KTP/KK" <?= $ro ?>>
            </div>
            <div class="col-md-4">
              <label for="tempat_lahir" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" value="<?= e($peserta['tempat_lahir']) ?>" maxlength="100" <?= $ro ?>>
            </div>
            <div class="col-md-4">
              <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($peserta['tanggal_lahir']) ?>" max="<?= date('Y-m-d') ?>" <?= $ro ?>>
            </div>
            <div class="col-md-4">
              <label for="jenis_kelamin" class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
              <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" <?= $ro ?>>
                <option value="">-- Pilih --</option>
                <option value="L" <?= $peserta['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                <option value="P" <?= $peserta['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="no_telepon" class="form-label fw-semibold">Nomor Telepon <span class="text-danger">*</span></label>
              <input type="tel" class="form-control" id="no_telepon" name="no_telepon" value="<?= e($peserta['no_telepon']) ?>" maxlength="20" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="email" name="email" value="<?= e($peserta['email']) ?>" maxlength="190" <?= $ro ?>>
            </div>
            <div class="col-12">
              <label for="alamat" class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
              <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten" <?= $ro ?>><?= e($peserta['alamat']) ?></textarea>
            </div>
          </div>

          <div class="d-flex justify-content-between mt-4 pt-3 border-top">
            <?php if ($isEditable): ?>
              <button type="submit" name="form_action" value="save_draft" class="btn btn-outline-primary rounded-pill px-4">
                <i class="bi bi-save me-1"></i>Simpan Draft
              </button>
            <?php else: ?>
              <span></span>
            <?php endif; ?>
            <button type="button" class="btn btn-navy rounded-pill px-4" data-wizard-next>
              Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </div>
        </div>

        <!-- Step 2: Data Pendidikan -->
        <div class="card-modern p-4 wizard-pane d-none" data-step="2">
          <h2 class="h5 fw-bold mb-3 pb-2 border-bottom">2. Data Pendidikan Terakhir</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="asal_sekolah" class="form-label fw-semibold">Asal Sekolah <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="asal_sekolah" name="asal_sekolah" value="<?= e($pendidikan['asal_sekolah']) ?>" placeholder="Contoh: SMA Negeri 1 Jakarta" maxlength="150" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="jurusan" class="form-label fw-semibold">Jurusan / Peminatan <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="jurusan" name="jurusan" value="<?= e($pendidikan['jurusan']) ?>" placeholder="Contoh: IPA / IPS / TKJ" maxlength="100" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="tahun_lulus" class="form-label fw-semibold">Tahun Lulus <span class="text-danger">*</span></label>
              <input type="number" class="form-control" id="tahun_lulus" name="tahun_lulus" value="<?= e($pendidikan['tahun_lulus']) ?>" min="1990" max="<?= (int) date('Y') + 1 ?>" placeholder="<?= date('Y') ?>" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="nilai_rata_rata" class="form-label fw-semibold">Nilai Rata-Rata (0–100) <span class="text-danger">*</span></label>
              <input type="number" step="0.01" min="0" max="100" class="form-control" id="nilai_rata_rata" name="nilai_rata_rata" value="<?= e($pendidikan['nilai_rata_rata']) ?>" placeholder="Contoh: 87.50" <?= $ro ?>>
            </div>
          </div>

          <div class="d-flex justify-content-between mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-wizard-prev>
              <i class="bi bi-arrow-left me-1"></i>Sebelumnya
            </button>
            <div class="d-flex gap-2">
              <?php if ($isEditable): ?>
                <button type="submit" name="form_action" value="save_draft" class="btn btn-outline-primary rounded-pill px-4">
                  <i class="bi bi-save me-1"></i>Simpan Draft
                </button>
              <?php endif; ?>
              <button type="button" class="btn btn-navy rounded-pill px-4" data-wizard-next>
                Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Step 3: Data Orang Tua -->
        <div class="card-modern p-4 wizard-pane d-none" data-step="3">
          <h2 class="h5 fw-bold mb-3 pb-2 border-bottom">3. Data Orang Tua / Wali</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="nama_ayah" class="form-label fw-semibold">Nama Ayah <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nama_ayah" name="nama_ayah" value="<?= e($orangTua['nama_ayah']) ?>" maxlength="150" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="nama_ibu" class="form-label fw-semibold">Nama Ibu <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nama_ibu" name="nama_ibu" value="<?= e($orangTua['nama_ibu']) ?>" maxlength="150" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="pekerjaan_ortu" class="form-label fw-semibold">Pekerjaan Orang Tua <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="pekerjaan_ortu" name="pekerjaan_ortu" value="<?= e($orangTua['pekerjaan_ortu']) ?>" placeholder="Contoh: Wiraswasta / PNS / Karyawan Swasta" maxlength="150" <?= $ro ?>>
            </div>
            <div class="col-md-6">
              <label for="no_telepon_ortu" class="form-label fw-semibold">Nomor Telepon Orang Tua <span class="text-danger">*</span></label>
              <input type="tel" class="form-control" id="no_telepon_ortu" name="no_telepon_ortu" value="<?= e($orangTua['no_telepon_ortu']) ?>" maxlength="20" <?= $ro ?>>
            </div>
          </div>

          <div class="d-flex justify-content-between mt-4 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-wizard-prev>
              <i class="bi bi-arrow-left me-1"></i>Sebelumnya
            </button>
            <div class="d-flex gap-2">
              <?php if ($isEditable): ?>
                <button type="submit" name="form_action" value="save_draft" class="btn btn-outline-primary rounded-pill px-4">
                  <i class="bi bi-save me-1"></i>Simpan Draft
                </button>
              <?php endif; ?>
              <button type="button" class="btn btn-navy rounded-pill px-4" data-wizard-next>
                Selanjutnya <i class="bi bi-arrow-right ms-1"></i>
              </button>
            </div>
          </div>
        </div>

        <!-- Step 4: Dokumen & Kirim -->
        <div class="card-modern p-4 wizard-pane d-none" data-step="4">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom gap-2">
            <h2 class="h5 fw-bold mb-0">4. Dokumen Persyaratan &amp; Pengiriman</h2>
            <a href="<?= e(url('peserta/dokumen.php')) ?>" class="btn btn-outline-primary btn-sm rounded-pill">
              <i class="bi bi-folder2-open me-1"></i>Kelola Dokumen Terpisah
            </a>
          </div>

          <div class="row g-3 mb-4">
            <?php foreach (dokumen_types() as $jenis => $meta):
                $existing = $dokumenMap[$jenis] ?? null;
            ?>
              <div class="col-md-6">
                <div class="p-3 rounded-3 border h-100 bg-light-subtle">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <label for="dokumen_<?= e($jenis) ?>" class="form-label fw-bold mb-0">
                      <?= e($meta['label']) ?>
                      <?php if ($meta['required']): ?><span class="text-danger">*</span><?php endif; ?>
                    </label>
                    <?php if ($existing): ?>
                      <span class="badge bg-success-subtle text-success">Sudah Diunggah</span>
                    <?php elseif ($meta['required']): ?>
                      <span class="badge bg-warning-subtle text-warning-emphasis">Wajib</span>
                    <?php endif; ?>
                  </div>

                  <div class="small text-muted mb-2"><?= e($meta['hint']) ?></div>

                  <?php if ($existing): ?>
                    <div class="d-flex align-items-center justify-content-between bg-white border rounded-2 px-2 py-1 mb-2 small">
                      <span class="text-truncate me-2"><i class="bi bi-paperclip me-1"></i><?= e($existing['nama_file_asli']) ?></span>
                      <a href="<?= e(url('peserta/dokumen_view.php?id=' . (int) $existing['id'])) ?>" target="_blank" class="text-decoration-none fw-semibold flex-shrink-0">Lihat</a>
                    </div>
                  <?php endif; ?>

                  <?php if ($isEditable): ?>
                    <input type="file" class="form-control form-control-sm" id="dokumen_<?= e($jenis) ?>"
                           name="dokumen_<?= e($jenis) ?>" accept="<?= e($meta['accept']) ?>" data-max-size="<?= MAX_UPLOAD_SIZE ?>">
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="alert alert-warning border-0 small mb-4">
            <i class="bi bi-info-circle-fill me-2"></i>
            Pastikan seluruh data sudah benar sebelum menekan tombol <strong>Kirim Pendaftaran Final</strong>. Setelah dikirim, formulir akan dikunci untuk proses verifikasi panitia.
          </div>

          <div class="d-flex flex-wrap justify-content-between gap-2 pt-3 border-top">
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-wizard-prev>
              <i class="bi bi-arrow-left me-1"></i>Sebelumnya
            </button>
            <?php if ($isEditable): ?>
              <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="form_action" value="save_draft" class="btn btn-outline-primary rounded-pill px-4">
                  <i class="bi bi-save me-1"></i>Simpan Draft
                </button>
                <button type="submit" name="form_action" value="submit_final" class="btn btn-accent rounded-pill px-4"
                        data-confirm="Kirim pendaftaran final sekarang? Data tidak dapat diubah setelah dikirim.">
                  <i class="bi bi-send-check-fill me-1"></i>Kirim Pendaftaran Final
                </button>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </form>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
