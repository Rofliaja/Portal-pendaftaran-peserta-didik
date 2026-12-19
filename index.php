<?php
/**
 * Halaman Beranda Publik — Portal Pendaftaran Online
 */

declare(strict_types=1);

$pageTitle = 'Beranda';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$pdo = get_db();
$stmt = $pdo->prepare(
    'SELECT id, judul, ringkasan, isi, kategori, published_at
     FROM pengumuman
     WHERE is_published = 1
     ORDER BY published_at DESC, id DESC
     LIMIT 6'
);
$stmt->execute();
$announcements = $stmt->fetchAll();

$user = current_user();
?>

<main>
  <div class="container mt-3">
    <?php require __DIR__ . '/includes/alerts.php'; ?>
  </div>

  <!-- Hero Section -->
  <section class="hero-portal py-5 py-lg-6">
    <div class="container py-lg-4">
      <div class="row align-items-center gy-4">
        <div class="col-lg-7">
          <div class="hero-badge mb-3">
            <i class="bi bi-calendar2-check"></i>
            <span>Periode Aktif: <?= e(APP_PERIODE) ?></span>
          </div>
          <h1 class="display-5 fw-bold lh-sm mb-3">
            Portal Pendaftaran Online Peserta Baru
          </h1>
          <p class="lead text-white-50 mb-4" style="max-width: 600px;">
            Sistem terpadu untuk pendaftaran calon peserta secara daring. Lengkapi biodata, unggah dokumen persyaratan, dan pantau progres verifikasi hingga pengumuman seleksi dalam satu portal.
          </p>
          <div class="d-flex flex-wrap gap-3">
            <?php if ($user): ?>
              <?php $dashUrl = $user['role'] === 'admin' ? 'admin/dashboard.php' : 'peserta/dashboard.php'; ?>
              <a href="<?= e(url($dashUrl)) ?>" class="btn btn-accent btn-lg px-4 rounded-3 shadow-sm">
                <i class="bi bi-speedometer2 me-2"></i>Buka Dashboard Saya
              </a>
            <?php else: ?>
              <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-accent btn-lg px-4 rounded-3 shadow-sm">
                <i class="bi bi-person-plus-fill me-2"></i>Daftar Akun Sekarang
              </a>
              <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-light btn-lg px-4 rounded-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login Peserta
              </a>
            <?php endif; ?>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="hero-card-glass p-4">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-3 border-bottom border-light border-opacity-10">
              <div>
                <div class="small text-white-50">Informasi Periode Pendaftaran</div>
                <div class="fw-bold fs-5"><?= e(APP_PERIODE) ?></div>
              </div>
              <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">Dibuka</span>
            </div>

            <div class="d-flex flex-column gap-3">
              <div class="d-flex align-items-start gap-3">
                <div class="rounded-3 p-2 bg-white bg-opacity-10 text-info">
                  <i class="bi bi-clock-history fs-5"></i>
                </div>
                <div>
                  <div class="fw-semibold">Jadwal Pendaftaran</div>
                  <div class="small text-white-50"><?= e(APP_PERIODE_DATES) ?></div>
                </div>
              </div>

              <div class="d-flex align-items-start gap-3">
                <div class="rounded-3 p-2 bg-white bg-opacity-10 text-info">
                  <i class="bi bi-shield-check fs-5"></i>
                </div>
                <div>
                  <div class="fw-semibold">Verifikasi Panitia</div>
                  <div class="small text-white-50">Proses pemeriksaan berkas 1–3 hari kerja setelah pengiriman final.</div>
                </div>
              </div>

              <div class="d-flex align-items-start gap-3">
                <div class="rounded-3 p-2 bg-white bg-opacity-10 text-info">
                  <i class="bi bi-file-earmark-arrow-up fs-5"></i>
                </div>
                <div>
                  <div class="fw-semibold">Dokumen Digital</div>
                  <div class="small text-white-50">Format JPG, PNG, atau PDF (maksimal 2 MB per file).</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Persyaratan Pendaftaran -->
  <section id="persyaratan" class="py-5">
    <div class="container">
      <div class="text-center mb-5">
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill mb-2">Persyaratan</span>
        <h2 class="fw-bold">Kelengkapan yang Harus Disiapkan</h2>
        <p class="text-muted mx-auto" style="max-width: 620px;">
          Sebelum mengisi formulir pendaftaran, pastikan seluruh data dan berkas digital berikut sudah siap.
        </p>
      </div>

      <div class="row g-4">
        <div class="col-md-6 col-lg-3">
          <div class="card-modern card-modern-hover p-4 h-100">
            <div class="stat-icon icon-navy mb-3"><i class="bi bi-person-vcard"></i></div>
            <h3 class="h6 fw-bold mb-2">Data Pribadi &amp; NIK</h3>
            <p class="small text-muted mb-0">Nama sesuai ijazah, NIK 16 digit, tempat/tanggal lahir, alamat lengkap, nomor telepon aktif, dan email valid.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="card-modern card-modern-hover p-4 h-100">
            <div class="stat-icon icon-blue mb-3"><i class="bi bi-mortarboard"></i></div>
            <h3 class="h6 fw-bold mb-2">Data Pendidikan</h3>
            <p class="small text-muted mb-0">Informasi asal sekolah, jurusan, tahun kelulusan, serta nilai rata-rata rapor atau ijazah terakhir.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="card-modern card-modern-hover p-4 h-100">
            <div class="stat-icon icon-sky mb-3"><i class="bi bi-people"></i></div>
            <h3 class="h6 fw-bold mb-2">Data Orang Tua / Wali</h3>
            <p class="small text-muted mb-0">Nama lengkap ayah dan ibu, pekerjaan orang tua/wali, serta nomor telepon keluarga yang dapat dihubungi.</p>
          </div>
        </div>
        <div class="col-md-6 col-lg-3">
          <div class="card-modern card-modern-hover p-4 h-100">
            <div class="stat-icon icon-green mb-3"><i class="bi bi-file-earmark-check"></i></div>
            <h3 class="h6 fw-bold mb-2">Dokumen Persyaratan</h3>
            <p class="small text-muted mb-0">Pas foto resmi, kartu identitas (KTP/Kartu Pelajar/KK), Ijazah atau SKL, dan dokumen pendukung opsional.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Tata Cara Pendaftaran -->
  <section id="tata-cara" class="py-5 bg-white border-top border-bottom">
    <div class="container">
      <div class="text-center mb-5">
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill mb-2">Alur Pendaftaran</span>
        <h2 class="fw-bold">Tata Cara Pendaftaran Online</h2>
        <p class="text-muted">Ikuti empat langkah berikut hingga berkas Anda terverifikasi oleh panitia.</p>
      </div>

      <div class="row g-4">
        <?php
        $steps = [
            ['01', 'Buat Akun Peserta', 'Registrasi menggunakan email aktif dan nomor telepon untuk mendapatkan nomor pendaftaran otomatis.', 'bi-person-plus'],
            ['02', 'Isi Formulir Bertahap', 'Lengkapi data pribadi, pendidikan, dan orang tua. Anda dapat menyimpan sebagai draft sebelum dikirim.', 'bi-ui-checks-grid'],
            ['03', 'Unggah Dokumen & Kirim', 'Upload pas foto, kartu identitas, dan ijazah/SKL lalu tekan Kirim Pendaftaran Final.', 'bi-cloud-upload'],
            ['04', 'Pantau Status Seleksi', 'Lihat progres verifikasi, catatan panitia, riwayat status, dan hasil seleksi di Dashboard Peserta.', 'bi-award'],
        ];
        foreach ($steps as [$num, $title, $desc, $icon]): ?>
          <div class="col-md-6 col-lg-3">
            <div class="p-4 rounded-4 border bg-light-subtle h-100 position-relative">
              <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="badge bg-navy text-white px-3 py-2 rounded-pill" style="background-color: var(--navy-900);">Langkah <?= e($num) ?></span>
                <i class="bi <?= e($icon) ?> fs-4 text-primary"></i>
              </div>
              <h3 class="h6 fw-bold mb-2"><?= e($title) ?></h3>
              <p class="small text-muted mb-0"><?= e($desc) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Pengumuman Terbaru -->
  <section id="pengumuman" class="py-5">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
        <div>
          <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill mb-2">Informasi Resmi</span>
          <h2 class="fw-bold mb-0">Pengumuman Terbaru</h2>
        </div>
        <span class="text-muted small">Diperbarui oleh Panitia Seleksi</span>
      </div>

      <?php if (empty($announcements)): ?>
        <div class="card-modern p-5 text-center text-muted">
          <i class="bi bi-megaphone fs-1 mb-2 d-block"></i>
          Belum ada pengumuman yang dipublikasikan saat ini.
        </div>
      <?php else: ?>
        <div class="row g-4">
          <?php foreach ($announcements as $idx => $item):
              $kat = kategori_meta((string) $item['kategori']);
              $modalId = 'announcementModal' . (int) $item['id'];
          ?>
            <div class="col-md-6 col-lg-4">
              <article class="card-modern card-modern-hover p-4 h-100 d-flex flex-column">
                <div class="d-flex align-items-center justify-content-between mb-3">
                  <span class="badge <?= e($kat['badge']) ?> px-2 py-1"><?= e($kat['label']) ?></span>
                  <small class="text-muted"><i class="bi bi-calendar3 me-1"></i><?= e(format_tanggal($item['published_at'])) ?></small>
                </div>
                <h3 class="h6 fw-bold mb-2"><?= e($item['judul']) ?></h3>
                <p class="small text-muted flex-grow-1 mb-3">
                  <?= e($item['ringkasan'] ?: mb_strimwidth(strip_tags((string) $item['isi']), 0, 140, '...')) ?>
                </p>
                <button type="button" class="btn btn-outline-primary btn-sm align-self-start rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#<?= e($modalId) ?>">
                  Baca Selengkapnya <i class="bi bi-arrow-right ms-1"></i>
                </button>
              </article>
            </div>

            <!-- Modal Detail Pengumuman -->
            <div class="modal fade" id="<?= e($modalId) ?>" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow rounded-4">
                  <div class="modal-header border-bottom">
                    <div>
                      <span class="badge <?= e($kat['badge']) ?> mb-1"><?= e($kat['label']) ?></span>
                      <h5 class="modal-title fw-bold"><?= e($item['judul']) ?></h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                  </div>
                  <div class="modal-body p-4">
                    <div class="small text-muted mb-3">
                      <i class="bi bi-clock me-1"></i>Dipublikasikan: <?= e(format_tanggal($item['published_at'], true)) ?>
                    </div>
                    <div style="white-space: pre-line; line-height: 1.7;"><?= e($item['isi']) ?></div>
                  </div>
                  <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php
log_activity('view_home');
require_once __DIR__ . '/includes/footer.php';
?>
