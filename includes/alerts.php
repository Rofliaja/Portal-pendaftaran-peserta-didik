<?php
/**
 * Render Flash Messages (Notifikasi Keberhasilan, Peringatan, dan Kesalahan)
 */

declare(strict_types=1);

$flashes = get_flashes();
if (!empty($flashes)):
?>
<div class="mb-3">
  <?php foreach ($flashes as $flash):
      $type = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info';
      $icon = match ($type) {
          'success' => 'bi-check-circle-fill',
          'danger' => 'bi-exclamation-octagon-fill',
          'warning' => 'bi-exclamation-triangle-fill',
          default => 'bi-info-circle-fill',
      };
  ?>
    <div class="alert alert-<?= e($type) ?> alert-dismissible fade show d-flex align-items-center shadow-sm border-0" role="alert">
      <i class="bi <?= e($icon) ?> me-2 fs-5"></i>
      <div><?= e($flash['message']) ?></div>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
