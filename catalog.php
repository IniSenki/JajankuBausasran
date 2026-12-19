<?php
/**
 * Halaman Katalog Produk UMKM Lengkap — JajanKu Bausasran
 * Menyediakan pencarian, filter kategori, filter rentang harga, dan pagination.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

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

// Parameter pencarian, filter, & pagination
$q = trim((string) ($_GET['q'] ?? ''));
$cat = trim((string) ($_GET['cat'] ?? 'semua'));
$price = trim((string) ($_GET['price'] ?? 'semua'));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;

if (!in_array($cat, ['semua', 'minuman', 'makanan', 'jajanan'], true)) {
    $cat = 'semua';
}
if (!in_array($price, ['semua', 'under15', '15to30', 'over30'], true)) {
    $price = 'semua';
}

$where = ['u.is_active = 1', 'p.is_available = 1'];
$params = [];

if ($cat !== 'semua') {
    $where[] = 'p.category = :cat';
    $params[':cat'] = $cat;
}
if ($q !== '') {
    $where[] = '(p.name LIKE :q1 OR p.description LIKE :q2 OR m.umkm_name LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($price === 'under15') {
    $where[] = 'p.price < 15000';
} elseif ($price === '15to30') {
    $where[] = 'p.price BETWEEN 15000 AND 30000';
} elseif ($price === 'over30') {
    $where[] = 'p.price > 30000';
}

$whereSql = implode(' AND ', $where);

$stmtTotal = $pdo->prepare("
    SELECT COUNT(*)
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE {$whereSql}
");
$stmtTotal->execute($params);
$totalRows = (int) $stmtTotal->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "
    SELECT p.id, p.name, p.category, p.price, p.photo_url, p.description, p.location_override,
           m.umkm_name, m.whatsapp_number, m.producer_location, m.operating_hours
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE {$whereSql}
    ORDER BY FIELD(p.category, 'minuman', 'makanan', 'jajanan'), p.id ASC
    LIMIT :limit OFFSET :offset
";
$stmtItems = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmtItems->bindValue($k, $v);
}
$stmtItems->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtItems->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtItems->execute();
$products = $stmtItems->fetchAll();

$baseParams = ['q' => $q, 'cat' => $cat !== 'semua' ? $cat : '', 'price' => $price !== 'semua' ? $price : ''];

$pageTitle = 'Katalog Produk UMKM — JajanKu Bausasran';
$activeNav = 'katalog';
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="main-content container section flex flex-col gap-lg">
  <?php require __DIR__ . '/includes/flash.php'; ?>

  <!-- Breadcrumb & Header Halaman -->
  <div class="flex flex-col gap-sm" style="border-bottom:1px solid var(--outline-variant);padding-bottom:1.25rem;">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
      <span aria-hidden="true">/</span>
      <span style="color:var(--on-surface);">Katalog Produk</span>
    </nav>

    <div class="flex flex-wrap items-end justify-between gap-base">
      <div>
        <h1 class="t-headline-lg">Katalog Produk UMKM</h1>
        <p class="t-body-md t-muted mt-xs m-0" aria-live="polite">
          Menampilkan <?= count($products) ?> dari <?= $totalRows ?> produk aktif warga Bausasran
          <?php if ($q !== ''): ?> untuk kata kunci &ldquo;<?= e($q) ?>&rdquo;<?php endif; ?>
        </p>
      </div>

      <form method="get" action="<?= e(base_url('catalog.php')) ?>" role="search" class="flex flex-wrap items-center gap-sm w-full" style="max-width:440px;">
        <?php if ($cat !== 'semua'): ?><input type="hidden" name="cat" value="<?= e($cat) ?>"><?php endif; ?>
        <?php if ($price !== 'semua'): ?><input type="hidden" name="price" value="<?= e($price) ?>"><?php endif; ?>
        <div class="search-bar flex-1">
          <?= icon('search', 'icon-md t-muted') ?>
          <label for="search-input" class="sr-only">Cari nama atau deskripsi produk</label>
          <input id="search-input" name="q" type="search" value="<?= e($q) ?>" placeholder="Cari wedang, gudeg, klepon...">
        </div>
        <button type="submit" class="btn btn-primary btn-lg">Cari</button>
      </form>
    </div>
  </div>

  <!-- Filter Panel (Kategori + Rentang Harga) -->
  <div class="filter-panel">
    <div class="flex flex-wrap items-center gap-sm" role="group" aria-label="Filter kategori produk">
      <span class="t-label-md t-muted">Kategori:</span>
      <?php
      $catOptions = [
          'semua' => "Semua ({$catCounts['semua']})",
          'minuman' => "Minuman ({$catCounts['minuman']})",
          'makanan' => "Makanan ({$catCounts['makanan']})",
          'jajanan' => "Jajanan ({$catCounts['jajanan']})",
      ];
      foreach ($catOptions as $key => $label):
          $active = $cat === $key;
          $url = build_query_url('catalog.php', ['q' => $q, 'price' => $price !== 'semua' ? $price : '', 'cat' => $key !== 'semua' ? $key : '']);
      ?>
        <a href="<?= e($url) ?>" class="chip <?= $active ? 'active' : '' ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="flex flex-wrap items-center gap-sm" role="group" aria-label="Filter rentang harga">
      <span class="t-label-md t-muted">Harga:</span>
      <?php
      $priceOptions = [
          'semua' => 'Semua Harga',
          'under15' => 'Di bawah Rp15.000',
          '15to30' => 'Rp15.000 – Rp30.000',
          'over30' => 'Di atas Rp30.000',
      ];
      foreach ($priceOptions as $key => $label):
          $active = $price === $key;
          $url = build_query_url('catalog.php', ['q' => $q, 'cat' => $cat !== 'semua' ? $cat : '', 'price' => $key !== 'semua' ? $key : '']);
      ?>
        <a href="<?= e($url) ?>" class="chip <?= $active ? 'active' : '' ?>" aria-pressed="<?= $active ? 'true' : 'false' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>

      <?php if ($q !== '' || $cat !== 'semua' || $price !== 'semua'): ?>
        <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-outline btn-sm">Reset Filter</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <?= icon('search_off', 'icon-xl t-muted') ?>
      <h2 class="t-title-lg">Produk tidak ditemukan</h2>
      <p class="t-body-md t-muted" style="max-width:440px;">
        Belum ada produk UMKM yang cocok dengan kata kunci atau rentang harga yang dipilih.
      </p>
      <a href="<?= e(base_url('catalog.php')) ?>" class="btn btn-outline btn-lg mt-sm">Reset Filter</a>
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <?php require __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>

    <?= render_pagination($page, $totalPages, 'catalog.php', $baseParams, 'page') ?>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/product_modal.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
