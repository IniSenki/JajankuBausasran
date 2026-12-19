<?php
/**
 * Navigasi Tab/Sidebar Reusable untuk Dashboard Admin UMKM & Super Admin
 * Ekspektasi: $tabs = [['key' => 'produk', 'label' => 'Produk Saya', 'icon' => 'grid', 'href' => '...', 'badge' => 0]]
 *             $activeTab = 'produk'
 */
if (!empty($tabs)):
?>
<nav class="dash-tabs" aria-label="Menu Dashboard">
  <?php foreach ($tabs as $tab):
      $isActive = ($activeTab ?? '') === $tab['key'];
  ?>
    <a href="<?= e($tab['href']) ?>" class="dash-tab <?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
      <?= icon($tab['icon'] ?? 'grid', 'icon-sm') ?>
      <span><?= e($tab['label']) ?></span>
      <?php if (!empty($tab['badge'])): ?>
        <span class="badge badge-pill <?= $isActive ? 'badge-warning' : 'badge-warning' ?>"><?= (int) $tab['badge'] ?></span>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
