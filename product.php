<?php
/**
 * Halaman Detail Produk & Pesan lewat WhatsApp — JajanKu Bausasran
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT p.*, m.umkm_name, m.whatsapp_number, m.producer_location, m.rw_area, m.operating_hours
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE p.id = :id AND u.is_active = 1
    LIMIT 1
');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Produk Tidak Ditemukan — JajanKu Bausasran';
    $headerVariant = 'detail';
    require __DIR__ . '/includes/header.php';
    echo '<main id="main-content" class="main-content container section"><div class="empty-state" style="max-width:560px;margin:2rem auto;">';
    echo icon('search_off', 'icon-xl t-muted');
    echo '<h1 class="t-headline-md">Produk tidak ditemukan</h1>';
    echo '<p class="t-body-md t-muted">Produk ini mungkin sudah dihapus atau toko sedang dinonaktifkan oleh pengelola Kelurahan Bausasran.</p>';
    echo '<a href="' . e(base_url('catalog.php')) . '" class="btn btn-primary btn-lg mt-sm">Kembali ke Katalog</a>';
    echo '</div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$loc = trim((string) ($product['location_override'] ?: $product['producer_location']));
$imgUrl = product_image_url($product['photo_url']);
$waValid = is_valid_wa(normalize_wa((string) $product['whatsapp_number']));
$waTrackUrl = base_url('wa_track.php?id=' . (int) $product['id']);
$autoMsg = wa_message_text($product['name']);

// Ambil 3 produk terkait lainnya dari akun UMKM aktif
$stmtRel = $pdo->prepare('
    SELECT p.id, p.name, p.category, p.price, p.photo_url, m.umkm_name, m.whatsapp_number
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE u.is_active = 1 AND p.is_available = 1 AND p.id <> :id
    ORDER BY (p.category = :cat) DESC, p.wa_clicks DESC, p.id ASC
    LIMIT 3
');
$stmtRel->execute([':id' => $id, ':cat' => $product['category']]);
$related = $stmtRel->fetchAll();

$pageTitle = $product['name'] . ' — JajanKu Bausasran';
$headerVariant = 'detail';
$backHref = base_url('catalog.php');
$backLabel = 'Kembali ke Katalog';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="main-content container section flex flex-col gap-xl">
  <!-- Breadcrumb -->
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(build_query_url('catalog.php', ['cat' => $product['category']])) ?>"><?= e(category_label($product['category'])) ?></a>
    <span aria-hidden="true">/</span>
    <span style="color:var(--on-surface);"><?= e($product['name']) ?></span>
  </nav>

  <!-- Detail Grid -->
  <section class="detail-grid">
    <!-- Left: Photo & Producer Card -->
    <div class="flex flex-col gap-lg">
      <div class="detail-photo">
        <img src="<?= e($imgUrl) ?>" alt="<?= e($product['name']) ?> oleh <?= e($product['umkm_name']) ?>" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
      </div>

      <div class="card-soft card-pad card-pad-lg flex flex-col gap-md">
        <div class="flex items-center gap-md">
          <div class="quick-cat-icon" style="border-radius:9999px;"><?= icon('storefront', 'icon-lg') ?></div>
          <div>
            <h2 class="t-title-lg"><?= e($product['umkm_name']) ?></h2>
            <p class="t-label-md t-muted m-0">UMKM Terdaftar Kelurahan Bausasran <?= $product['rw_area'] ? '• ' . e($product['rw_area']) : '' ?></p>
          </div>
        </div>
        <div class="flex items-start gap-sm t-muted">
          <?= icon('location', 'icon-md t-primary shrink-0') ?>
          <div>
            <span class="t-label-md" style="display:block;color:var(--on-surface);">Lokasi Produsen</span>
            <span class="t-body-md"><?= e($loc) ?></span>
          </div>
        </div>
        <div class="flex items-start gap-sm t-muted">
          <?= icon('clock', 'icon-md t-primary shrink-0') ?>
          <div>
            <span class="t-label-md" style="display:block;color:var(--on-surface);">Jam Layanan</span>
            <span class="t-body-md"><?= e($product['operating_hours'] ?: '07.00 – 20.00 WIB') ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Right: Product Info & Direct WA Order -->
    <div class="flex flex-col gap-lg">
      <div class="flex flex-col gap-sm">
        <div class="flex flex-wrap items-center gap-sm">
          <span class="badge"><?= e(category_label($product['category'])) ?></span>
          <?php if ((int) $product['is_available'] === 1): ?>
            <span class="inline-flex items-center gap-xs t-label-md t-secondary">
              <?= icon('check_circle', 'icon-sm') ?>
              <span>Tersedia Hari Ini</span>
            </span>
          <?php else: ?>
            <span class="badge badge-danger">Stok Sementara Habis</span>
          <?php endif; ?>
        </div>

        <h1 class="t-display"><?= e($product['name']) ?></h1>
        <p class="t-headline-lg t-primary tabular m-0"><?= e(format_rp($product['price'])) ?></p>
      </div>

      <div class="flex flex-col gap-xs">
        <h2 class="t-title-md">Tentang Produk Ini</h2>
        <p class="t-body-lg t-muted max-prose"><?= nl2br(e($product['description'])) ?></p>
      </div>

      <!-- Direct WA Order Panel -->
      <div class="card card-pad card-pad-lg flex flex-col gap-base">
        <div>
          <h2 class="t-title-lg">Pesan Langsung ke Penjual</h2>
          <p class="t-body-md t-muted mt-xs">
            Tanpa keranjang belanja atau formulir panjang. Anda akan langsung terhubung ke WhatsApp <?= e($product['umkm_name']) ?>.
          </p>
        </div>

        <div class="wa-preview">
          <span class="t-label-md t-muted">Pratinjau pesan otomatis WhatsApp:</span>
          <p class="t-body-md m-0">&ldquo;<?= e($autoMsg) ?>&rdquo;</p>
        </div>

        <?php if (!$waValid): ?>
          <div class="alert alert-warning" role="status">
            <?= icon('info', 'icon-md shrink-0') ?>
            <span>Kontak WhatsApp penjual sedang diperbarui. Silakan cek kembali beberapa saat lagi atau hubungi pengelola Kelurahan Bausasran.</span>
          </div>
        <?php elseif ((int) $product['is_available'] !== 1): ?>
          <button type="button" class="btn btn-outline btn-lg btn-block" disabled>Produk Sedang Habis</button>
        <?php else: ?>
          <a href="<?= e($waTrackUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-lg btn-block">
            <?= icon('chat', 'icon-lg') ?>
            <span>Pesan lewat WA</span>
          </a>
        <?php endif; ?>

        <p class="t-label-md t-muted t-center m-0">
          Jumlah porsi dan cara pengambilan dapat langsung disepakati di chat WhatsApp.
        </p>
      </div>
    </div>
  </section>

  <!-- Related Products -->
  <?php if (!empty($related)): ?>
  <section class="divider-top flex flex-col gap-lg">
    <div class="flex items-center justify-between gap-base">
      <h2 class="t-headline-lg">Produk UMKM Bausasran Lainnya</h2>
      <a href="<?= e(base_url('catalog.php')) ?>" class="t-label-lg t-primary" style="text-decoration:underline;">Lihat Semua</a>
    </div>
    <div class="product-grid">
      <?php foreach ($related as $r):
          $rWaValid = is_valid_wa(normalize_wa((string) $r['whatsapp_number']));
      ?>
        <article class="product-card">
          <a href="<?= e(base_url('product.php?id=' . (int) $r['id'])) ?>" class="product-media">
            <img src="<?= e(product_image_url($r['photo_url'])) ?>" alt="<?= e($r['name']) ?> oleh <?= e($r['umkm_name']) ?>" loading="lazy" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
          </a>
          <div class="product-body">
            <div class="flex items-center justify-between gap-sm">
              <span class="badge"><?= e(category_label($r['category'])) ?></span>
              <span class="t-title-lg t-primary tabular"><?= e(format_rp($r['price'])) ?></span>
            </div>
            <h3 class="t-title-lg"><a href="<?= e(base_url('product.php?id=' . (int) $r['id'])) ?>" class="product-title-link"><?= e($r['name']) ?></a></h3>
            <p class="t-label-md t-muted m-0"><?= e($r['umkm_name']) ?></p>
          </div>
          <div class="product-footer">
            <?php if ($rWaValid): ?>
              <a href="<?= e(base_url('wa_track.php?id=' . (int) $r['id'])) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-lg btn-block">
                <?= icon('chat', 'icon-md') ?>
                <span>Pesan lewat WA</span>
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-outline btn-lg btn-block" disabled>Kontak diperbarui</button>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
