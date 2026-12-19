<?php
/**
 * Beranda — Profil Kelurahan & Rekomendasi Produk Pilihan — JajanKu Bausasran
 * Katalog lengkap dipisahkan ke catalog.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

// Ambil profil singkat kelurahan
$village = $pdo->query('SELECT * FROM village_profile WHERE id = 1 LIMIT 1')->fetch() ?: [
    'title' => 'Cita Rasa Asli UMKM Kelurahan Bausasran',
    'subtitle' => 'Etalase Resmi Warga & Pelaku Usaha Lokal',
    'content' => 'Kelurahan Bausasran di Kecamatan Danurejan, Yogyakarta, menjadi rumah bagi puluhan perajin kuliner rumahan. Pilih produknya dan pesan langsung lewat WhatsApp tanpa perantara.',
];

// Hitung jumlah produk aktif per kategori (hanya dari akun UMKM aktif)
$catCounts = ['semua' => 0, 'minuman' => 0, 'makanan' => 0, 'jajanan' => 0];
$stmtCount = $pdo->query('
    SELECT p.category, COUNT(*) AS total
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE u.is_active = 1 AND p.is_available = 1
    GROUP BY p.category
');
foreach ($stmtCount->fetchAll() as $row) {
    $catCounts[$row['category']] = (int) $row['total'];
    $catCounts['semua'] += (int) $row['total'];
}

// Ambil 6 produk rekomendasi pilihan (2 produk terpopuler per kategori)
$recommended = [];
foreach (['minuman', 'makanan', 'jajanan'] as $catKey) {
    $stmtRec = $pdo->prepare('
        SELECT p.id, p.name, p.category, p.price, p.photo_url, p.description, p.location_override,
               m.umkm_name, m.whatsapp_number, m.producer_location, m.operating_hours
        FROM products p
        INNER JOIN umkm_profiles m ON m.id = p.umkm_id
        INNER JOIN users u ON u.id = m.user_id
        WHERE u.is_active = 1 AND p.is_available = 1 AND p.category = :cat
        ORDER BY p.wa_clicks DESC, p.id ASC
        LIMIT 2
    ');
    $stmtRec->execute([':cat' => $catKey]);
    foreach ($stmtRec->fetchAll() as $item) {
        $recommended[] = $item;
    }
}

$pageTitle = 'JajanKu Bausasran — Beranda & Produk Rekomendasi UMKM';
$activeNav = 'beranda';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="main-content">
  <!-- S-01: Hero & Profil Kelurahan Bausasran -->
  <section id="beranda" class="hero">
    <div class="container hero-grid">
      <div class="flex flex-col items-start gap-lg">
        <span class="badge badge-pill">
          <?= icon('verified', 'icon-sm') ?>
          <span><?= e($village['subtitle']) ?></span>
        </span>

        <h1 class="t-display"><?= e($village['title']) ?></h1>

        <p class="t-body-lg t-muted max-prose"><?= e($village['content']) ?></p>

        <div class="flex flex-wrap items-center gap-base">
          <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-primary btn-lg">
            <span>Jelajahi Katalog UMKM</span>
            <?= icon('chevron_right', 'icon-md') ?>
          </a>
          <a href="<?= e(base_url('chatbot.php')) ?>" class="btn btn-outline btn-lg">
            <?= icon('smart_toy', 'icon-md') ?>
            <span>Tanya Chatbot</span>
          </a>
        </div>
      </div>

      <!-- 3 Kartu Akses Cepat Kategori menuju halaman Katalog terpisah -->
      <div class="flex flex-col gap-base">
        <a href="<?= e(build_query_url('catalog.php', ['cat' => 'minuman'])) ?>" class="quick-cat-card">
          <div class="quick-cat-icon"><?= icon('cafe', 'icon-lg') ?></div>
          <div class="flex-1">
            <h2 class="t-title-lg">Minuman Tradisional</h2>
            <p class="t-body-md t-muted"><?= $catCounts['minuman'] ?> produk siap seduh &amp; segar</p>
          </div>
          <?= icon('chevron_right', 'icon-md t-muted') ?>
        </a>

        <a href="<?= e(build_query_url('catalog.php', ['cat' => 'makanan'])) ?>" class="quick-cat-card">
          <div class="quick-cat-icon"><?= icon('restaurant', 'icon-lg') ?></div>
          <div class="flex-1">
            <h2 class="t-title-lg">Makanan Rumahan</h2>
            <p class="t-body-md t-muted"><?= $catCounts['makanan'] ?> menu lauk &amp; nasi hangat</p>
          </div>
          <?= icon('chevron_right', 'icon-md t-muted') ?>
        </a>

        <a href="<?= e(build_query_url('catalog.php', ['cat' => 'jajanan'])) ?>" class="quick-cat-card">
          <div class="quick-cat-icon"><?= icon('bakery', 'icon-lg') ?></div>
          <div class="flex-1">
            <h2 class="t-title-lg">Jajanan Pasar</h2>
            <p class="t-body-md t-muted"><?= $catCounts['jajanan'] ?> kue basah &amp; gorengan acara</p>
          </div>
          <?= icon('chevron_right', 'icon-md t-muted') ?>
        </a>
      </div>
    </div>
  </section>

  <!-- Rekomendasi Produk Pilihan (terpisah dari Katalog Lengkap) -->
  <section id="rekomendasi" class="container section flex flex-col gap-lg">
    <?php require __DIR__ . '/includes/flash.php'; ?>

    <div class="flex flex-wrap items-end justify-between gap-base">
      <div>
        <span class="badge badge-pill mb-base" style="margin-bottom:0.5rem;">Pilihan Populer Warga</span>
        <h2 class="t-headline-lg">Rekomendasi Produk Pilihan</h2>
        <p class="t-body-md t-muted mt-xs m-0">
          Menampilkan <?= count($recommended) ?> produk unggulan dari kategori Minuman, Makanan, dan Jajanan Bausasran.
        </p>
      </div>

      <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-outline-primary btn-lg">
        <span>Lihat Semua Katalog (<?= $catCounts['semua'] ?>)</span>
        <?= icon('chevron_right', 'icon-md') ?>
      </a>
    </div>

    <?php if (empty($recommended)): ?>
      <div class="empty-state">
        <?= icon('search_off', 'icon-xl t-muted') ?>
        <h3 class="t-title-lg">Belum ada produk rekomendasi</h3>
        <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-outline mt-sm">Buka Halaman Katalog</a>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($recommended as $p): ?>
          <?php require __DIR__ . '/includes/product_card.php'; ?>
        <?php endforeach; ?>
      </div>

      <div class="flex justify-center mt-sm">
        <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-primary btn-lg">
          <?= icon('grid', 'icon-md') ?>
          <span>Jelajahi Seluruh <?= $catCounts['semua'] ?> Produk di Katalog</span>
        </a>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require __DIR__ . '/includes/product_modal.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
