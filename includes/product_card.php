<?php
/**
 * Komponen Kartu Produk Reusable — JajanKu Bausasran
 * Ekspektasi: variabel $p berisi kolom produk + umkm_name, whatsapp_number, producer_location, operating_hours
 */
$loc = trim((string) ($p['location_override'] ?: $p['producer_location']));
$imgUrl = product_image_url($p['photo_url']);
$waValid = is_valid_wa(normalize_wa((string) $p['whatsapp_number']));
$detailUrl = base_url('product.php?id=' . (int) $p['id']);
$waTrackUrl = base_url('wa_track.php?id=' . (int) $p['id']);
$quickPayload = json_encode([
    'id' => (int) $p['id'],
    'name' => $p['name'],
    'category' => category_label($p['category']),
    'price' => format_rp($p['price']),
    'umkm' => $p['umkm_name'],
    'desc' => $p['description'],
    'loc' => $loc,
    'hours' => $p['operating_hours'],
    'img' => $imgUrl,
    'detailUrl' => $detailUrl,
    'waUrl' => $waValid ? $waTrackUrl : '',
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<article class="product-card">
  <a href="<?= e($detailUrl) ?>" class="product-media" aria-label="Lihat detail <?= e($p['name']) ?>">
    <img src="<?= e($imgUrl) ?>" alt="<?= e($p['name']) ?> oleh <?= e($p['umkm_name']) ?>" loading="lazy" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
  </a>
  <div class="product-body">
    <div class="flex items-center justify-between gap-sm">
      <span class="badge"><?= e(category_label($p['category'])) ?></span>
      <span class="t-title-lg t-primary tabular"><?= e(format_rp($p['price'])) ?></span>
    </div>
    <h3 class="t-title-lg">
      <a href="<?= e($detailUrl) ?>" class="product-title-link"><?= e($p['name']) ?></a>
    </h3>
    <p class="t-label-md t-muted m-0"><?= e($p['umkm_name']) ?></p>
    <p class="product-desc m-0"><?= e($p['description']) ?></p>
    <div class="flex items-start gap-xs t-muted" style="font-size:0.875rem;">
      <?= icon('location', 'icon-sm shrink-0') ?>
      <span><?= e($loc) ?></span>
    </div>
  </div>
  <div class="product-footer">
    <?php if ($waValid): ?>
      <a href="<?= e($waTrackUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-lg flex-1">
        <?= icon('chat', 'icon-md') ?>
        <span>Pesan lewat WA</span>
      </a>
    <?php else: ?>
      <button type="button" class="btn btn-outline btn-lg flex-1" disabled>Kontak diperbarui</button>
    <?php endif; ?>
    <button type="button" class="btn btn-outline btn-lg" aria-label="Pratinjau cepat <?= e($p['name']) ?>" onclick='openQuickModal(<?= $quickPayload ?>)'>
      <?= icon('eye', 'icon-md') ?>
    </button>
  </div>
</article>
