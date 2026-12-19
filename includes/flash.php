<?php
/**
 * Komponen Alert / Flash Message Reusable
 */
$flashes = get_flashes();
if (!empty($flashes)):
    foreach ($flashes as $f):
        $type = $f['type'] ?? 'info';
        $cls = match ($type) {
            'success' => 'alert-success',
            'danger', 'error' => 'alert-danger',
            'warning' => 'alert-warning',
            default => 'alert-info',
        };
        $iconName = match ($type) {
            'success' => 'check_circle',
            'danger', 'error' => 'error',
            default => 'info',
        };
?>
<div class="alert <?= e($cls) ?>" role="<?= $type === 'danger' ? 'alert' : 'status' ?>">
  <?= icon($iconName, 'icon-md shrink-0') ?>
  <div class="flex-1"><?= e($f['message'] ?? '') ?></div>
</div>
<?php
    endforeach;
endif;
