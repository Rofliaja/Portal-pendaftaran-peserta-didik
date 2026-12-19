<?php
/**
 * Footer Umum Aplikasi
 */

declare(strict_types=1);

if (!empty($isAdminLayout)): ?>
    </main>
    <footer class="bg-white border-top px-4 py-3 small text-muted d-flex flex-wrap justify-content-between align-items-center">
      <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — <?= e(APP_INSTITUTION) ?></span>
      <span>Mode Panel Administrator</span>
    </footer>
  </div><!-- /.admin-content -->
</div><!-- /.admin-wrapper -->
<?php else: ?>
<footer class="footer-portal py-4 mt-5">
  <div class="container">
    <div class="row align-items-center gy-3">
      <div class="col-md-6">
        <div class="d-flex align-items-center gap-2 text-white fw-bold mb-1">
          <img src="<?= e(url('assets/img/logo-portal.svg')) ?>" alt="Logo" width="26" height="26">
          <span><?= e(APP_NAME) ?></span>
        </div>
        <div class="small text-white-50"><?= e(APP_INSTITUTION) ?> &bull; <?= e(APP_PERIODE) ?></div>
      </div>
      <div class="col-md-6 text-md-end small text-white-50">
        &copy; <?= date('Y') ?> Sistem Portal Pendaftaran Online. Seluruh hak cipta dilindungi.
      </div>
    </div>
  </div>
</footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
