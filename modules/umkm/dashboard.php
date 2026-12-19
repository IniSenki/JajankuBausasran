<?php
/**
 * Dashboard Admin UMKM — JajanKu Bausasran
 * Kelola profil toko, CRUD produk sendiri, dan pengajuan info Knowledge Base usaha.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
$pdo = get_db();

$umkmId = (int) ($user['umkm_id'] ?? 0);
if ($umkmId <= 0) {
    render_forbidden('Profil UMKM belum terhubung dengan akun ini. Hubungi Super Admin Kelurahan.');
}

$activeTab = trim((string) ($_GET['tab'] ?? 'produk'));
if (!in_array($activeTab, ['produk', 'poster', 'kb', 'profil'], true)) {
    $activeTab = 'produk';
}

// Statistik ringkas UMKM
$stmtStats = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(wa_clicks), 0) AS clicks, COALESCE(SUM(is_available), 0) AS avail FROM products WHERE umkm_id = :uid');
$stmtStats->execute([':uid' => $umkmId]);
$stats = $stmtStats->fetch() ?: ['total' => 0, 'clicks' => 0, 'avail' => 0];

// Filter & pagination produk
$q = trim((string) ($_GET['q'] ?? ''));
$cat = trim((string) ($_GET['cat'] ?? 'semua'));
if (!in_array($cat, ['semua', 'minuman', 'makanan', 'jajanan'], true)) {
    $cat = 'semua';
}
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$where = ['umkm_id = :umkm_id'];
$params = [':umkm_id' => $umkmId];
if ($cat !== 'semua') {
    $where[] = 'category = :cat';
    $params[':cat'] = $cat;
}
if ($q !== '') {
    $where[] = '(name LIKE :q1 OR description LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}
$whereSql = implode(' AND ', $where);

$stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE {$whereSql}");
$stmtCnt->execute($params);
$totalProducts = (int) $stmtCnt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmtProd = $pdo->prepare("SELECT * FROM products WHERE {$whereSql} ORDER BY updated_at DESC, id DESC LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) {
    $stmtProd->bindValue($k, $v);
}
$stmtProd->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmtProd->bindValue(':off', $offset, PDO::PARAM_INT);
$stmtProd->execute();
$myProducts = $stmtProd->fetchAll();

// Daftar KB milik UMKM ini
$stmtKb = $pdo->prepare('SELECT * FROM knowledge_entries WHERE umkm_id = :uid ORDER BY updated_at DESC, id DESC');
$stmtKb->execute([':uid' => $umkmId]);
$myKbs = $stmtKb->fetchAll();

$dashTitle = $user['umkm_name'];
$dashSub = 'Dashboard Admin UMKM • ' . $user['umkm_code'];
$dashIcon = 'storefront';
$pageTitle = 'Dashboard UMKM — ' . $user['umkm_name'];
require __DIR__ . '/../../includes/admin_header.php';

$tabs = [
    ['key' => 'produk', 'label' => 'Produk Saya', 'icon' => 'grid', 'href' => base_url('modules/umkm/dashboard.php?tab=produk')],
    ['key' => 'poster', 'label' => 'Studio Poster', 'icon' => 'spark', 'href' => base_url('modules/umkm/dashboard.php?tab=poster')],
    ['key' => 'kb', 'label' => 'Knowledge Base Usaha', 'icon' => 'book', 'href' => base_url('modules/umkm/dashboard.php?tab=kb')],
    ['key' => 'profil', 'label' => 'Profil Usaha', 'icon' => 'storefront', 'href' => base_url('modules/umkm/dashboard.php?tab=profil')],
];
?>

<main id="main-content" class="main-content container section flex flex-col gap-lg">
  <?php require __DIR__ . '/../../includes/flash.php'; ?>

  <!-- Ringkasan Profil Usaha -->
  <section class="card-soft card-pad card-pad-lg flex flex-wrap items-center justify-between gap-base">
    <div class="flex flex-col gap-xs">
      <h1 class="t-headline-md"><?= e($user['umkm_name']) ?></h1>
      <div class="flex flex-wrap items-center gap-lg t-muted t-body-md">
        <span class="inline-flex items-center gap-xs">
          <?= icon('chat', 'icon-sm t-secondary') ?>
          <span>WA: <?= e($user['whatsapp_number']) ?></span>
        </span>
        <span class="inline-flex items-center gap-xs">
          <?= icon('location', 'icon-sm t-primary') ?>
          <span><?= e($user['producer_location']) ?></span>
        </span>
        <span class="inline-flex items-center gap-xs">
          <?= icon('clock', 'icon-sm t-primary') ?>
          <span><?= e($user['operating_hours']) ?></span>
        </span>
      </div>
    </div>
    <a href="<?= e(base_url('modules/umkm/dashboard.php?tab=profil')) ?>" class="btn btn-outline btn-sm">
      <?= icon('edit', 'icon-sm') ?>
      <span>Ubah Profil Toko</span>
    </a>
  </section>

  <!-- 3 Kartu Statistik -->
  <section class="stat-grid">
    <div class="stat-card">
      <span class="t-label-md t-muted">Total Produk</span>
      <span class="stat-value"><?= (int) $stats['total'] ?></span>
    </div>
    <div class="stat-card">
      <span class="t-label-md t-muted">Produk Tersedia</span>
      <span class="stat-value t-secondary"><?= (int) $stats['avail'] ?></span>
    </div>
    <div class="stat-card">
      <span class="t-label-md t-muted">Klik Pesan WA</span>
      <span class="stat-value t-primary"><?= (int) $stats['clicks'] ?></span>
    </div>
  </section>

  <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

  <?php if ($activeTab === 'produk'): ?>
    <!-- TAB: PRODUK SAYA -->
    <section class="flex flex-col gap-base">
      <div class="flex flex-wrap items-center justify-between gap-base">
        <div>
          <h2 class="t-headline-lg">Daftar Produk Saya</h2>
          <p class="t-body-md t-muted m-0"><?= $totalProducts ?> produk terdaftar di katalog publik</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" onclick="openProductCreate()">
          <?= icon('plus', 'icon-md') ?>
          <span>Tambah Produk</span>
        </button>
      </div>

      <!-- Filter & Pencarian -->
      <form method="get" action="<?= e(base_url('modules/umkm/dashboard.php')) ?>" class="filter-panel">
        <input type="hidden" name="tab" value="produk">
        <div class="flex flex-wrap items-center gap-sm">
          <div class="search-bar flex-1" style="min-width:220px;">
            <?= icon('search', 'icon-md t-muted') ?>
            <label for="umkm-search" class="sr-only">Cari produk</label>
            <input id="umkm-search" name="q" type="search" value="<?= e($q) ?>" placeholder="Cari nama atau deskripsi produk...">
          </div>
          <select name="cat" class="form-control" style="width:auto;min-width:170px;" aria-label="Filter kategori">
            <option value="semua" <?= $cat === 'semua' ? 'selected' : '' ?>>Semua Kategori</option>
            <?php foreach (category_labels() as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $cat === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary">Filter</button>
          <?php if ($q !== '' || $cat !== 'semua'): ?>
            <a href="<?= e(base_url('modules/umkm/dashboard.php?tab=produk')) ?>" class="btn btn-outline">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <?php if (empty($myProducts)): ?>
        <div class="empty-state">
          <?= icon('search_off', 'icon-xl t-muted') ?>
          <h3 class="t-title-lg">Belum ada produk</h3>
          <p class="t-body-md t-muted">Tambahkan produk pertama Anda agar langsung tampil di katalog publik JajanKu Bausasran.</p>
          <button type="button" class="btn btn-primary btn-lg mt-sm" onclick="openProductCreate()">Tambah Produk Baru</button>
        </div>
      <?php else: ?>
        <!-- Tabel Desktop -->
        <div class="table-wrap desktop-only">
          <table class="data-table">
            <thead>
              <tr>
                <th>Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Klik WA</th>
                <th>Status</th>
                <th class="t-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myProducts as $p):
                  $img = product_image_url($p['photo_url']);
                  $editPayload = json_encode([
                      'id' => (int) $p['id'],
                      'name' => $p['name'],
                      'category' => $p['category'],
                      'price' => (int) $p['price'],
                      'description' => $p['description'],
                      'location_override' => (string) ($p['location_override'] ?? ''),
                      'is_available' => (int) $p['is_available'],
                      'photo_url' => $img,
                  ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
              ?>
                <tr>
                  <td>
                    <div class="flex items-center gap-md">
                      <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" class="thumb" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
                      <div class="min-w-0">
                        <a href="<?= e(base_url('product.php?id=' . (int) $p['id'])) ?>" class="t-title-md product-title-link" target="_blank"><?= e($p['name']) ?></a>
                        <?php if (!empty($p['location_override'])): ?>
                          <span class="t-muted" style="display:block;font-size:0.8125rem;"><?= e($p['location_override']) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge"><?= e(category_label($p['category'])) ?></span></td>
                  <td class="t-title-md t-primary tabular"><?= e(format_rp($p['price'])) ?></td>
                  <td class="tabular"><?= (int) $p['wa_clicks'] ?></td>
                  <td>
                    <form method="post" action="<?= e(base_url('modules/umkm/product_toggle.php')) ?>" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                      <button type="submit" class="status-toggle <?= (int) $p['is_available'] === 1 ? 'is-on' : 'is-off' ?>" aria-pressed="<?= (int) $p['is_available'] === 1 ? 'true' : 'false' ?>">
                        <?= icon((int) $p['is_available'] === 1 ? 'toggle_on' : 'toggle_off', 'icon-sm') ?>
                        <span><?= (int) $p['is_available'] === 1 ? 'Tersedia' : 'Stok Habis' ?></span>
                      </button>
                    </form>
                  </td>
                  <td class="t-right">
                    <div class="inline-flex items-center gap-xs">
                      <button type="button" class="btn btn-outline btn-sm" onclick='openProductEdit(<?= $editPayload ?>)'>Edit</button>
                      <form method="post" action="<?= e(base_url('modules/umkm/product_delete.php')) ?>" data-confirm="Hapus produk &ldquo;<?= e($p['name']) ?>&rdquo; secara permanen?" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Kartu Bertumpuk Mobile -->
        <div class="mobile-only">
          <?php foreach ($myProducts as $p):
              $img = product_image_url($p['photo_url']);
              $editPayload = json_encode([
                  'id' => (int) $p['id'],
                  'name' => $p['name'],
                  'category' => $p['category'],
                  'price' => (int) $p['price'],
                  'description' => $p['description'],
                  'location_override' => (string) ($p['location_override'] ?? ''),
                  'is_available' => (int) $p['is_available'],
                  'photo_url' => $img,
              ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
          ?>
            <article class="card card-pad flex flex-col gap-md">
              <div class="flex items-start gap-md">
                <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" class="thumb" style="width:76px;height:60px;" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between gap-xs">
                    <span class="badge"><?= e(category_label($p['category'])) ?></span>
                    <span class="t-label-md <?= (int) $p['is_available'] === 1 ? 't-secondary' : 't-error' ?>">
                      <?= (int) $p['is_available'] === 1 ? 'Tersedia' : 'Stok Habis' ?>
                    </span>
                  </div>
                  <h3 class="t-title-md mt-xs"><?= e($p['name']) ?></h3>
                  <p class="t-title-md t-primary tabular mt-xs m-0"><?= e(format_rp($p['price'])) ?></p>
                </div>
              </div>
              <div class="grid-2-equal">
                <button type="button" class="btn btn-outline btn-sm" onclick='openProductEdit(<?= $editPayload ?>)'>Edit</button>
                <form method="post" action="<?= e(base_url('modules/umkm/product_delete.php')) ?>" data-confirm="Hapus produk ini?" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-sm btn-block">Hapus</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?= render_pagination($page, $totalPages, 'modules/umkm/dashboard.php', ['tab' => 'produk', 'q' => $q, 'cat' => $cat !== 'semua' ? $cat : '']) ?>
      <?php endif; ?>
    </section>

  <?php elseif ($activeTab === 'poster'):
      $stmtAllP = $pdo->prepare('SELECT * FROM products WHERE umkm_id = :uid ORDER BY is_available DESC, wa_clicks DESC, updated_at DESC, id DESC');
      $stmtAllP->execute([':uid' => $umkmId]);
      $posterProducts = [];
      foreach ($stmtAllP->fetchAll() as $rp) {
          $posterProducts[] = [
              'id' => (int) $rp['id'],
              'name' => $rp['name'],
              'category' => category_label($rp['category']),
              'price_formatted' => format_rp($rp['price']),
              'description' => $rp['description'],
              'umkm_name' => $user['umkm_name'],
              'whatsapp_number' => normalize_wa((string) $user['whatsapp_number']),
              'location' => trim((string) ($rp['location_override'] ?: $user['producer_location'])),
              'operating_hours' => $user['operating_hours'] ?: '07.00 – 20.00 WIB',
              'photo_url' => product_image_url($rp['photo_url']),
          ];
      }
      $featuredForProfile = array_slice($posterProducts, 0, 3);
      $stmtGalP = $pdo->prepare('SELECT id, label, category, photo_url FROM umkm_photos WHERE umkm_id = :uid ORDER BY id DESC');
      $stmtGalP->execute([':uid' => $umkmId]);
      $galleryPhotos = [];
      foreach ($stmtGalP->fetchAll() as $gp) {
          $galleryPhotos[] = [
              'id' => (int) $gp['id'],
              'label' => $gp['label'] ?: umkm_photo_category_label($gp['category']),
              'category' => $gp['category'],
              'category_label' => umkm_photo_category_label($gp['category']),
              'photo_url' => product_image_url($gp['photo_url']),
          ];
      }
      $profileData = [
          'umkm_name' => $user['umkm_name'],
          'umkm_code' => $user['umkm_code'],
          'rw_area' => $user['rw_area'] ?: '',
          'location' => trim((string) $user['producer_location']),
          'operating_hours' => $user['operating_hours'] ?: '07.00 – 20.00 WIB',
          'whatsapp_number' => normalize_wa((string) $user['whatsapp_number']),
          'featured_products' => $featuredForProfile,
          'gallery_photos' => $galleryPhotos,
          'cover_photo_url' => !empty($galleryPhotos)
              ? $galleryPhotos[0]['photo_url']
              : (!empty($featuredForProfile) ? $featuredForProfile[0]['photo_url'] : base_url('assets/img/placeholder.svg')),
      ];
      $geminiReady = trim((string) (app_config()['gemini_api_key'] ?? '')) !== '';
      $studioConfig = [
          'apiUrl' => base_url('modules/umkm/poster_generate.php'),
          'csrf' => csrf_token(),
          'products' => $posterProducts,
          'profile' => $profileData,
      ];
  ?>
    <!-- TAB: STUDIO POSTER PROMOSI (Opsi A: Hybrid AI Teks + Canvas) -->
    <section class="flex flex-col gap-base">
      <div class="flex flex-wrap items-center justify-between gap-base">
        <div class="flex-1" style="min-width:260px;">
          <h2 class="t-headline-lg">Studio Poster Promosi</h2>
          <p class="t-body-md t-muted m-0 max-prose">Buat poster otomatis untuk <strong>Profil Usaha</strong> (nama, lokasi, jam, WA) atau promosi <strong>Produk Tertentu</strong>. Data selalu akurat dari database.</p>
        </div>
        <?php if ($geminiReady): ?>
          <span class="badge badge-pill badge-success shrink-0"><?= icon('spark', 'icon-sm') ?><span>Gemini AI Aktif</span></span>
        <?php else: ?>
          <span class="badge badge-pill badge-info shrink-0"><?= icon('book', 'icon-sm') ?><span>Mode Lokal Cerdas</span></span>
        <?php endif; ?>
      </div>

      <div class="poster-grid">
        <!-- Panel Kontrol -->
        <div class="card card-pad flex flex-col gap-base">
          <!-- Toggle Jenis Poster -->
          <div class="form-field">
            <span class="form-label">1. Jenis Poster</span>
            <div class="grid-2-equal" role="group" aria-label="Pilih jenis poster">
              <button type="button" id="ps-type-profile" class="chip <?= empty($posterProducts) ? 'active' : '' ?>" style="justify-content:center;" aria-pressed="<?= empty($posterProducts) ? 'true' : 'false' ?>">
                <?= icon('storefront', 'icon-sm') ?>
                <span>Profil Usaha</span>
              </button>
              <button type="button" id="ps-type-product" class="chip <?= !empty($posterProducts) ? 'active' : '' ?>" style="justify-content:center;" aria-pressed="<?= !empty($posterProducts) ? 'true' : 'false' ?>">
                <?= icon('grid', 'icon-sm') ?>
                <span>Poster Produk</span>
              </button>
            </div>
          </div>

          <div class="form-field">
            <label for="ps-product" class="form-label">2. Pilih Produk <span class="t-muted" style="font-weight:400;">(opsional — kosongkan untuk poster profil usaha)</span></label>
            <select id="ps-product" class="form-control">
              <option value="" <?= empty($posterProducts) ? 'selected' : '' ?>>— Tanpa produk (Poster Profil Usaha) —</option>
              <?php foreach ($posterProducts as $idx => $pp): ?>
                <option value="<?= (int) $pp['id'] ?>" <?= $idx === 0 ? 'selected' : '' ?>><?= e($pp['name']) ?> (<?= e($pp['price_formatted']) ?>)</option>
              <?php endforeach; ?>
            </select>
            <span id="ps-mode-hint" class="form-hint"></span>
          </div>

          <!-- Pemilih Foto dari Galeri Usaha (hanya untuk mode Profil Usaha) -->
          <div id="ps-gallery-picker-wrap" class="form-field" hidden>
            <div class="flex flex-wrap items-center justify-between gap-xs">
              <span class="form-label">Foto Galeri Usaha <span class="t-muted" style="font-weight:400;">(pilih maks. 3)</span></span>
              <a href="<?= e(base_url('modules/umkm/dashboard.php?tab=profil#galeri-usaha')) ?>" class="t-label-md t-primary" style="font-size:0.8125rem;text-decoration:underline;">+ Kelola / Upload Foto</a>
            </div>
            <?php if (empty($galleryPhotos)): ?>
              <div class="alert alert-info" style="padding:0.65rem 0.85rem;font-size:0.875rem;">
                <?= icon('info', 'icon-sm shrink-0') ?>
                <span>Belum ada foto tempat usaha atau pemilik. Anda dapat mengunggahnya di tab <strong>Profil Usaha</strong> agar poster tampil lebih personal (saat ini memakai foto produk unggulan otomatis).</span>
              </div>
            <?php else: ?>
              <div class="poster-gallery-grid" role="group" aria-label="Pilih foto galeri untuk poster profil usaha">
                <?php foreach ($galleryPhotos as $gp): ?>
                  <button type="button" class="poster-gallery-item" data-gal-id="<?= (int) $gp['id'] ?>" aria-pressed="false" title="<?= e($gp['label']) ?> — <?= e($gp['category_label']) ?>">
                    <img src="<?= e($gp['photo_url']) ?>" alt="<?= e($gp['label']) ?>" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
                    <span class="poster-gallery-order" hidden>1</span>
                    <span class="poster-gallery-label"><?= e($gp['label']) ?></span>
                  </button>
                <?php endforeach; ?>
              </div>
              <span id="ps-gallery-hint" class="form-hint">Kosongkan pilihan untuk otomatis memakai hingga 3 foto galeri terbaru.</span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="ps-prompt" class="form-label">3. Prompt Gaya &amp; Suasana Poster</label>
            <textarea id="ps-prompt" rows="2" class="form-control" placeholder="Contoh: info jam buka dan lokasi toko, nuansa hangat ramah keluarga..."></textarea>
            <div class="flex flex-wrap gap-xs mt-xs">
              <button type="button" class="chip" style="min-height:34px;padding:0.2rem 0.75rem;font-size:0.8125rem;" data-poster-prompt="Info jam buka, lokasi lengkap, dan kontak WhatsApp toko">Jam &amp; Lokasi</button>
              <button type="button" class="chip" style="min-height:34px;padding:0.2rem 0.75rem;font-size:0.8125rem;" data-poster-prompt="Nuansa hangat sore hari, ramah keluarga, tradisional Jogja">Hangat Sore</button>
              <button type="button" class="chip" style="min-height:34px;padding:0.2rem 0.75rem;font-size:0.8125rem;" data-poster-prompt="Promo spesial weekend ceria warna kuning hangat, bikin ngiler">Promo Ceria</button>
              <button type="button" class="chip" style="min-height:34px;padding:0.2rem 0.75rem;font-size:0.8125rem;" data-poster-prompt="Segar alami nuansa hijau pandan, spesial takjil buka puasa">Segar Takjil</button>
              <button type="button" class="chip" style="min-height:34px;padding:0.2rem 0.75rem;font-size:0.8125rem;" data-poster-prompt="Elegan gelap premium cocok untuk kopi dan menu malam">Elegan Gelap</button>
              <button type="button" class="chip" style="min-height:34px;padding:0.2rem 0.75rem;font-size:0.8125rem;" data-poster-prompt="Terima pesanan snack box arisan dan acara keluarga">Pesanan Acara</button>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-field">
              <label for="ps-aspect" class="form-label">Ukuran / Rasio</label>
              <select id="ps-aspect" class="form-control">
                <option value="1:1">1:1 Feed IG (1080×1080)</option>
                <option value="4:5">4:5 Portrait (1080×1350)</option>
                <option value="9:16">9:16 Status WA / Story (1080×1920)</option>
              </select>
            </div>
            <div class="form-field">
              <label for="ps-layout" class="form-label">Template Desain</label>
              <select id="ps-layout" class="form-control">
                <option value="editorial">Editorial Hangat</option>
                <option value="bold">Banner Tegas (Bold)</option>
                <option value="warm_card">Kartu Bersih</option>
              </select>
            </div>
          </div>

          <button type="button" id="ps-generate-btn" class="btn btn-primary btn-lg btn-block">
            <?= icon('spark', 'icon-md') ?>
            <span>Buat Konsep Poster Otomatis</span>
          </button>

          <div id="ps-status" hidden role="status" class="alert alert-info"></div>

          <div class="divider-top flex flex-col gap-sm">
            <span class="t-label-md">Sesuaikan Teks &amp; Warna (Opsional)</span>
            <div class="form-row-2">
              <div class="form-field">
                <label for="ps-badge" class="form-label">Label Atas</label>
                <input id="ps-badge" type="text" class="form-control" value="SEGAR & TRADISIONAL" maxlength="28">
              </div>
              <div class="form-field">
                <label for="ps-cta" class="form-label">Teks Tombol WA</label>
                <input id="ps-cta" type="text" class="form-control" value="Pesan lewat WhatsApp" maxlength="32">
              </div>
            </div>
            <div class="form-field">
              <label for="ps-headline" class="form-label">Judul Utama Poster</label>
              <input id="ps-headline" type="text" class="form-control" value="Cita Rasa Asli Bausasran" maxlength="44">
            </div>
            <div class="form-field">
              <label for="ps-subheadline" class="form-label">Deskripsi Singkat</label>
              <textarea id="ps-subheadline" rows="2" class="form-control" maxlength="140"></textarea>
            </div>
            <div class="poster-colors">
              <label class="poster-color-item"><span>Latar</span><input id="ps-col-bg" type="color" value="#FFF3EE"></label>
              <label class="poster-color-item"><span>Utama</span><input id="ps-col-primary" type="color" value="#973311"></label>
              <label class="poster-color-item"><span>Aksen</span><input id="ps-col-accent" type="color" value="#1B6B45"></label>
              <label class="poster-color-item"><span>Teks</span><input id="ps-col-text" type="color" value="#241916"></label>
            </div>
          </div>
        </div>

        <!-- Panel Pratinjau Poster & Caption -->
        <div class="flex flex-col gap-base">
          <div class="card card-pad flex flex-col gap-md">
            <div class="flex items-center justify-between gap-sm">
              <span id="ps-preview-title" class="t-title-md">Pratinjau Poster (HD 1080px)</span>
              <button type="button" id="ps-download-btn" class="btn btn-secondary btn-sm">
                <?= icon('arrow_down', 'icon-sm') ?>
                <span>Unduh PNG</span>
              </button>
            </div>
            <div class="poster-canvas-wrap">
              <canvas id="poster-canvas" width="1080" height="1080" aria-label="Pratinjau poster promosi"></canvas>
            </div>
          </div>

          <div class="card card-pad flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
              <label for="ps-caption" class="t-title-md">Caption Siap Bagikan (WA / IG)</label>
              <button type="button" id="ps-copy-caption-btn" class="btn btn-outline btn-sm">Salin Caption</button>
            </div>
            <textarea id="ps-caption" rows="6" class="form-control"></textarea>
          </div>
        </div>
      </div>
      <script>window.POSTER_STUDIO_CONFIG = <?= json_encode($studioConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
      <script src="<?= e(base_url('assets/js/poster-studio.js')) ?>"></script>
    </section>

  <?php elseif ($activeTab === 'kb'): ?>
    <!-- TAB: KNOWLEDGE BASE USAHA -->
    <section class="flex flex-col gap-base">
      <div class="flex flex-wrap items-center justify-between gap-base">
        <div>
          <h2 class="t-headline-lg">Knowledge Base Usaha Saya</h2>
          <p class="t-body-md t-muted m-0">Ajukan informasi khusus usaha (jam buka, paket acara, catatan bahan). Pengajuan baru akan diverifikasi Super Admin sebelum aktif di Chatbot.</p>
        </div>
        <button type="button" class="btn btn-outline-primary btn-lg" onclick="openKbCreate()">
          <?= icon('plus', 'icon-md') ?>
          <span>Ajukan Info KB</span>
        </button>
      </div>

      <?php if (empty($myKbs)): ?>
        <div class="empty-state">
          <?= icon('book', 'icon-xl t-muted') ?>
          <h3 class="t-title-lg">Belum ada entri Knowledge Base usaha</h3>
          <p class="t-body-md t-muted">Tambahkan info tambahan agar Chatbot menjawab pertanyaan pembeli secara akurat.</p>
        </div>
      <?php else: ?>
        <div class="kb-grid">
          <?php foreach ($myKbs as $kb):
              $statusBadge = match ($kb['verification_status']) {
                  'approved' => ((int) $kb['is_active'] === 1 ? ['badge-success', 'Aktif'] : ['badge-warning', 'Disetujui (Nonaktif)']),
                  'rejected' => ['badge-danger', 'Ditolak'],
                  default => ['badge-warning', 'Menunggu Verifikasi'],
              };
              $kbPayload = json_encode([
                  'id' => (int) $kb['id'],
                  'title' => $kb['title'],
                  'category' => $kb['category'],
                  'keywords' => $kb['keywords'],
                  'content' => $kb['content'],
              ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
          ?>
            <article class="card card-pad flex flex-col gap-sm">
              <div class="flex flex-wrap items-center justify-between gap-xs">
                <span class="badge"><?= e(kb_category_label($kb['category'])) ?> • <?= e($kb['code']) ?></span>
                <span class="badge badge-pill <?= e($statusBadge[0]) ?>"><?= e($statusBadge[1]) ?></span>
              </div>
              <h3 class="t-title-md"><?= e($kb['title']) ?></h3>
              <p class="t-body-md t-muted flex-1 m-0"><?= e($kb['content']) ?></p>
              <p class="t-label-md t-muted m-0" style="font-size:0.8125rem;">Kata kunci: <?= e($kb['keywords']) ?></p>
              <div class="flex items-center justify-end gap-xs mt-xs">
                <button type="button" class="btn btn-outline btn-sm" onclick='openKbEdit(<?= $kbPayload ?>)'>Edit</button>
                <form method="post" action="<?= e(base_url('modules/umkm/kb_delete.php')) ?>" data-confirm="Hapus entri Knowledge Base ini?" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $kb['id'] ?>">
                  <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  <?php else:
      $stmtGalList = $pdo->prepare('SELECT * FROM umkm_photos WHERE umkm_id = :uid ORDER BY id DESC');
      $stmtGalList->execute([':uid' => $umkmId]);
      $myPhotos = $stmtGalList->fetchAll();
  ?>
    <!-- TAB: PROFIL USAHA -->
    <div class="flex flex-col gap-lg">
      <section class="card card-pad card-pad-lg" style="max-width:760px;">
        <h2 class="t-headline-md">Ubah Profil Usaha</h2>
        <p class="t-body-md t-muted mt-xs mb-base">Perubahan profil langsung memperbarui nomor WhatsApp, alamat produsen, dan jam layanan di seluruh produk Anda.</p>

        <form method="post" action="<?= e(base_url('modules/umkm/profile_save.php')) ?>" class="flex flex-col gap-base">
          <?= csrf_field() ?>

          <div class="form-row-2">
            <div class="form-field">
              <label for="p-umkm-name" class="form-label">Nama Usaha / UMKM</label>
              <input id="p-umkm-name" name="umkm_name" type="text" required value="<?= e($user['umkm_name']) ?>" class="form-control">
            </div>
            <div class="form-field">
              <label for="p-owner-name" class="form-label">Nama Pengelola</label>
              <input id="p-owner-name" name="owner_name" type="text" required value="<?= e($user['name']) ?>" class="form-control">
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-field">
              <label for="p-wa" class="form-label">Nomor WhatsApp (628...)</label>
              <input id="p-wa" name="whatsapp_number" type="text" required pattern="^(628|08)[0-9]{7,12}$" value="<?= e($user['whatsapp_number']) ?>" class="form-control" placeholder="6281200001001">
              <span class="form-hint">Otomatis dinormalisasi ke format internasional 628...</span>
            </div>
            <div class="form-field">
              <label for="p-rw" class="form-label">Wilayah RW</label>
              <input id="p-rw" name="rw_area" type="text" value="<?= e($user['rw_area'] ?? '') ?>" class="form-control" placeholder="Contoh: RW 05">
            </div>
          </div>

          <div class="form-field">
            <label for="p-hours" class="form-label">Jam Operasional</label>
            <input id="p-hours" name="operating_hours" type="text" required value="<?= e($user['operating_hours']) ?>" class="form-control" placeholder="07.00 – 20.00 WIB">
          </div>

          <div class="form-field">
            <label for="p-location" class="form-label">Alamat Lengkap Produsen</label>
            <textarea id="p-location" name="producer_location" rows="3" required class="form-control"><?= e($user['producer_location']) ?></textarea>
          </div>

          <div class="flex justify-end">
            <button type="submit" class="btn btn-primary btn-lg">Simpan Perubahan Profil</button>
          </div>
        </form>
      </section>

      <!-- Galeri Foto Tempat Usaha / Pemilik / Suasana (untuk Studio Poster) -->
      <section id="galeri-usaha" class="card card-pad card-pad-lg flex flex-col gap-base">
        <div class="flex flex-wrap items-center justify-between gap-base">
          <div class="flex-1" style="min-width:240px;">
            <h2 class="t-headline-md">Galeri Foto Tempat Usaha &amp; Pemilik</h2>
            <p class="t-body-md t-muted mt-xs m-0 max-prose">Unggah foto tempat usaha, foto pemilik, atau suasana berjualan agar dapat dipilih saat membuat <strong>Poster Profil Usaha</strong> di tab Studio Poster.</p>
          </div>
          <a href="<?= e(base_url('modules/umkm/dashboard.php?tab=poster')) ?>" class="btn btn-outline-primary btn-sm shrink-0">
            <?= icon('spark', 'icon-sm') ?>
            <span>Buat Poster Profil</span>
          </a>
        </div>

        <form method="post" action="<?= e(base_url('modules/umkm/photo_save.php')) ?>" enctype="multipart/form-data" class="filter-panel">
          <?= csrf_field() ?>
          <input type="hidden" name="return_tab" value="profil">
          <div class="form-row-2">
            <div class="form-field">
              <label for="gal-cat" class="form-label">Jenis Foto</label>
              <select id="gal-cat" name="category" class="form-control">
                <?php foreach (umkm_photo_category_labels() as $ck => $clbl): ?>
                  <option value="<?= e($ck) ?>"><?= e($clbl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-field">
              <label for="gal-label" class="form-label">Keterangan / Label (Opsional)</label>
              <input id="gal-label" name="label" type="text" maxlength="100" class="form-control" placeholder="Contoh: Tampak Depan Warung / Foto Mas Dimas">
            </div>
          </div>
          <div class="flex flex-wrap items-end gap-base">
            <div class="form-field flex-1" style="min-width:220px;">
              <label for="gal-photo" class="form-label">Pilih File Foto (JPG, PNG, WebP — maks. 2 MB)</label>
              <input id="gal-photo" name="photo" type="file" required accept="image/jpeg,image/png,image/webp" data-preview="gal-photo-preview" class="form-control" style="padding:0.45rem;">
            </div>
            <img id="gal-photo-preview" src="<?= e(base_url('assets/img/placeholder.svg')) ?>" alt="Pratinjau foto galeri" class="img-preview" hidden>
            <button type="submit" class="btn btn-primary btn-lg shrink-0">
              <?= icon('plus', 'icon-md') ?>
              <span>Unggah ke Galeri</span>
            </button>
          </div>
        </form>

        <?php if (empty($myPhotos)): ?>
          <div class="empty-state">
            <?= icon('folder', 'icon-xl t-muted') ?>
            <h3 class="t-title-lg">Galeri foto usaha masih kosong</h3>
            <p class="t-body-md t-muted">Unggah foto tempat usaha, booth, atau pemilik di formulir atas agar dapat dipakai di poster profil usaha.</p>
          </div>
        <?php else: ?>
          <div class="gallery-grid">
            <?php foreach ($myPhotos as $gp):
                $gImg = product_image_url($gp['photo_url']);
                $gTitle = $gp['label'] ?: umkm_photo_category_label($gp['category']);
            ?>
              <article class="gallery-card">
                <div class="gallery-media">
                  <img src="<?= e($gImg) ?>" alt="<?= e($gTitle) ?>" loading="lazy" onerror="this.src='<?= e(base_url('assets/img/placeholder.svg')) ?>'">
                </div>
                <div class="gallery-body">
                  <span class="badge"><?= e(umkm_photo_category_label($gp['category'])) ?></span>
                  <h3 class="t-title-md truncate" title="<?= e($gTitle) ?>"><?= e($gTitle) ?></h3>
                  <form method="post" action="<?= e(base_url('modules/umkm/photo_delete.php')) ?>" data-confirm="Hapus foto &ldquo;<?= e($gTitle) ?>&rdquo; dari galeri?" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $gp['id'] ?>">
                    <input type="hidden" name="return_tab" value="profil">
                    <button type="submit" class="btn btn-danger-outline btn-sm btn-block">
                      <?= icon('trash', 'icon-sm') ?>
                      <span>Hapus Foto</span>
                    </button>
                  </form>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>
</main>

<!-- Modal Form Tambah / Edit Produk -->
<div id="product-modal" hidden role="dialog" aria-modal="true" aria-labelledby="prod-modal-title" class="modal-backdrop">
  <div class="modal-dialog">
    <div class="flex items-center justify-between gap-sm">
      <h2 id="prod-modal-title" class="t-headline-md">Tambah Produk Baru</h2>
      <button type="button" data-modal-close="product-modal" aria-label="Tutup form produk" class="icon-btn"><?= icon('close', 'icon-md') ?></button>
    </div>

    <form method="post" action="<?= e(base_url('modules/umkm/product_save.php')) ?>" enctype="multipart/form-data" class="flex flex-col gap-base">
      <?= csrf_field() ?>
      <input type="hidden" id="f-id" name="id" value="">

      <div class="form-field">
        <label for="f-name" class="form-label">Nama Produk</label>
        <input id="f-name" name="name" type="text" required minlength="3" maxlength="140" class="form-control" placeholder="Contoh: Wedang Ronde Jahe Hangat">
      </div>

      <div class="form-row-2">
        <div class="form-field">
          <label for="f-cat" class="form-label">Kategori</label>
          <select id="f-cat" name="category" required class="form-control">
            <?php foreach (category_labels() as $k => $lbl): ?>
              <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="f-price" class="form-label">Harga (Rp)</label>
          <input id="f-price" name="price" type="number" required min="500" max="50000000" step="100" class="form-control tabular" placeholder="14000">
        </div>
      </div>

      <div class="form-field">
        <label for="f-desc" class="form-label">Deskripsi Produk</label>
        <textarea id="f-desc" name="description" rows="3" required minlength="10" class="form-control" placeholder="Jelaskan bahan, porsi, atau keunggulan produk..."></textarea>
      </div>

      <div class="form-field">
        <label for="f-loc" class="form-label">Lokasi Produsen Khusus (Opsional)</label>
        <input id="f-loc" name="location_override" type="text" class="form-control" placeholder="Kosongkan jika sama dengan alamat utama toko">
      </div>

      <div class="form-field">
        <label for="f-photo" class="form-label">Foto Produk (JPG, PNG, WebP — maks. 2 MB)</label>
        <input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-preview="f-photo-preview" class="form-control" style="padding:0.45rem;">
        <img id="f-photo-preview" src="<?= e(base_url('assets/img/placeholder.svg')) ?>" alt="Pratinjau foto produk" class="img-preview mt-xs" hidden>
      </div>

      <label class="inline-flex items-center gap-sm t-label-md" style="cursor:pointer;">
        <input type="checkbox" id="f-avail" name="is_available" value="1" checked style="width:18px;height:18px;">
        <span>Produk tersedia hari ini</span>
      </label>

      <div class="flex items-center justify-end gap-sm mt-xs">
        <button type="button" data-modal-close="product-modal" class="btn btn-outline">Batal</button>
        <button type="submit" class="btn btn-primary btn-lg">Simpan Produk</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Form Ajukan / Edit KB Usaha -->
<div id="kb-modal" hidden role="dialog" aria-modal="true" aria-labelledby="kb-modal-title" class="modal-backdrop">
  <div class="modal-dialog">
    <div class="flex items-center justify-between gap-sm">
      <h2 id="kb-modal-title" class="t-headline-md">Ajukan Info Knowledge Base</h2>
      <button type="button" data-modal-close="kb-modal" aria-label="Tutup form KB" class="icon-btn"><?= icon('close', 'icon-md') ?></button>
    </div>

    <form method="post" action="<?= e(base_url('modules/umkm/kb_save.php')) ?>" class="flex flex-col gap-base">
      <?= csrf_field() ?>
      <input type="hidden" id="kb-id" name="id" value="">

      <div class="form-field">
        <label for="kb-title" class="form-label">Judul Informasi</label>
        <input id="kb-title" name="title" type="text" required class="form-control" placeholder="Contoh: Paket Pesanan Acara / Arisan">
      </div>

      <div class="form-field">
        <label for="kb-cat" class="form-label">Kategori</label>
        <select id="kb-cat" name="category" class="form-control">
          <?php foreach (kb_category_labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>" <?= $k === 'katalog_produk' ? 'selected' : '' ?>><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-field">
        <label for="kb-kw" class="form-label">Kata Kunci (pisahkan koma)</label>
        <input id="kb-kw" name="keywords" type="text" required class="form-control" placeholder="arisan, acara, pesan banyak, paket">
      </div>

      <div class="form-field">
        <label for="kb-content" class="form-label">Isi Informasi Resmi</label>
        <textarea id="kb-content" name="content" rows="4" required class="form-control" placeholder="Tuliskan info jelas yang boleh dijawab oleh Chatbot..."></textarea>
        <span class="form-hint">Setiap pengajuan/perubahan akan berstatus Menunggu Verifikasi oleh Super Admin Kelurahan.</span>
      </div>

      <div class="flex items-center justify-end gap-sm">
        <button type="button" data-modal-close="kb-modal" class="btn btn-outline">Batal</button>
        <button type="submit" class="btn btn-primary btn-lg">Kirim untuk Verifikasi</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openProductCreate() {
  document.getElementById('prod-modal-title').textContent = 'Tambah Produk Baru';
  document.getElementById('f-id').value = '';
  document.getElementById('f-name').value = '';
  document.getElementById('f-cat').value = 'minuman';
  document.getElementById('f-price').value = '';
  document.getElementById('f-desc').value = '';
  document.getElementById('f-loc').value = '';
  document.getElementById('f-photo').value = '';
  document.getElementById('f-photo-preview').hidden = true;
  document.getElementById('f-avail').checked = true;
  JajanKu.openModal('product-modal');
}
function openProductEdit(p) {
  document.getElementById('prod-modal-title').textContent = 'Edit Produk';
  document.getElementById('f-id').value = p.id;
  document.getElementById('f-name').value = p.name;
  document.getElementById('f-cat').value = p.category;
  document.getElementById('f-price').value = p.price;
  document.getElementById('f-desc').value = p.description;
  document.getElementById('f-loc').value = p.location_override || '';
  document.getElementById('f-photo').value = '';
  const prev = document.getElementById('f-photo-preview');
  prev.src = p.photo_url;
  prev.hidden = false;
  document.getElementById('f-avail').checked = Number(p.is_available) === 1;
  JajanKu.openModal('product-modal');
}
function openKbCreate() {
  document.getElementById('kb-modal-title').textContent = 'Ajukan Info Knowledge Base';
  document.getElementById('kb-id').value = '';
  document.getElementById('kb-title').value = '';
  document.getElementById('kb-cat').value = 'katalog_produk';
  document.getElementById('kb-kw').value = '';
  document.getElementById('kb-content').value = '';
  JajanKu.openModal('kb-modal');
}
function openKbEdit(k) {
  document.getElementById('kb-modal-title').textContent = 'Ubah Info Knowledge Base';
  document.getElementById('kb-id').value = k.id;
  document.getElementById('kb-title').value = k.title;
  document.getElementById('kb-cat').value = k.category;
  document.getElementById('kb-kw').value = k.keywords;
  document.getElementById('kb-content').value = k.content;
  JajanKu.openModal('kb-modal');
}
</script>
HTML;
$showFooter = false;
require __DIR__ . '/../../includes/footer.php';
?>
