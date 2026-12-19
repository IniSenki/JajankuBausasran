<?php
/**
 * Dashboard Super Admin Kelurahan — JajanKu Bausasran
 * Pengawasan akun UMKM, verifikasi & CRUD Knowledge Base, profil kelurahan, dan log chatbot.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('super_admin');
$pdo = get_db();

$activeTab = trim((string) ($_GET['tab'] ?? 'umkm'));
if (!in_array($activeTab, ['umkm', 'kb', 'kelurahan', 'log'], true)) {
    $activeTab = 'umkm';
}

// Statistik real-time
$totalUmkm = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'umkm_admin'")->fetchColumn();
$activeUmkm = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'umkm_admin' AND is_active = 1")->fetchColumn();
$publicProducts = (int) $pdo->query('
    SELECT COUNT(*)
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE u.is_active = 1 AND p.is_available = 1
')->fetchColumn();
$pendingKb = (int) $pdo->query("SELECT COUNT(*) FROM knowledge_entries WHERE verification_status = 'pending'")->fetchColumn();

$tabs = [
    ['key' => 'umkm', 'label' => 'Akun Admin UMKM', 'icon' => 'storefront', 'href' => base_url('modules/admin/dashboard.php?tab=umkm')],
    ['key' => 'kb', 'label' => 'Knowledge Base Chatbot', 'icon' => 'book', 'href' => base_url('modules/admin/dashboard.php?tab=kb'), 'badge' => $pendingKb],
    ['key' => 'kelurahan', 'label' => 'Profil Kelurahan', 'icon' => 'bank', 'href' => base_url('modules/admin/dashboard.php?tab=kelurahan')],
    ['key' => 'log', 'label' => 'Riwayat Chatbot', 'icon' => 'history', 'href' => base_url('modules/admin/dashboard.php?tab=log')],
];

// Data per tab
$perPage = 8;
$page = max(1, (int) ($_GET['page'] ?? 1));
$q = trim((string) ($_GET['q'] ?? ''));

$dashTitle = 'Super Admin Kelurahan Bausasran';
$dashSub = 'Pengawasan Akun, Katalog UMKM & Knowledge Base';
$dashIcon = 'bank';
$pageTitle = 'Dashboard Super Admin — JajanKu Bausasran';
require __DIR__ . '/../../includes/admin_header.php';
?>

<main id="main-content" class="main-content container section flex flex-col gap-lg">
  <?php require __DIR__ . '/../../includes/flash.php'; ?>

  <!-- 3 Summary Stat Cards (sesuai desain Stitch) -->
  <section class="stat-grid">
    <div class="stat-card">
      <span class="t-label-md t-muted">Total UMKM</span>
      <span class="stat-value"><?= $totalUmkm ?></span>
    </div>
    <div class="stat-card">
      <span class="t-label-md t-muted">Akun Aktif</span>
      <span class="stat-value t-secondary"><?= $activeUmkm ?></span>
    </div>
    <div class="stat-card">
      <span class="t-label-md t-muted">Produk Publik</span>
      <span class="stat-value t-primary"><?= $publicProducts ?></span>
    </div>
  </section>

  <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

  <?php if ($activeTab === 'umkm'):
      $statusFilter = trim((string) ($_GET['status'] ?? 'semua'));
      if (!in_array($statusFilter, ['semua', 'aktif', 'nonaktif'], true)) {
          $statusFilter = 'semua';
      }
      $where = ["u.role = 'umkm_admin'"];
      $params = [];
      if ($statusFilter === 'aktif') {
          $where[] = 'u.is_active = 1';
      } elseif ($statusFilter === 'nonaktif') {
          $where[] = 'u.is_active = 0';
      }
      if ($q !== '') {
          $where[] = '(u.name LIKE :q1 OR u.email LIKE :q2 OR m.umkm_name LIKE :q3 OR m.whatsapp_number LIKE :q4)';
          $like = '%' . $q . '%';
          $params = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
      }
      $whereSql = implode(' AND ', $where);

      $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN umkm_profiles m ON m.user_id = u.id WHERE {$whereSql}");
      $stmtCnt->execute($params);
      $totalRows = (int) $stmtCnt->fetchColumn();
      $totalPages = max(1, (int) ceil($totalRows / $perPage));
      if ($page > $totalPages) { $page = $totalPages; }
      $offset = ($page - 1) * $perPage;

      $stmtAcc = $pdo->prepare("
          SELECT u.id, u.name, u.email, u.is_active, u.created_at,
                 m.id AS umkm_id, m.umkm_code, m.umkm_name, m.whatsapp_number, m.rw_area,
                 (SELECT COUNT(*) FROM products p WHERE p.umkm_id = m.id) AS product_count
          FROM users u
          LEFT JOIN umkm_profiles m ON m.user_id = u.id
          WHERE {$whereSql}
          ORDER BY u.is_active DESC, u.id ASC
          LIMIT :lim OFFSET :off
      ");
      foreach ($params as $k => $v) { $stmtAcc->bindValue($k, $v); }
      $stmtAcc->bindValue(':lim', $perPage, PDO::PARAM_INT);
      $stmtAcc->bindValue(':off', $offset, PDO::PARAM_INT);
      $stmtAcc->execute();
      $accounts = $stmtAcc->fetchAll();
  ?>
    <!-- TAB: AKUN ADMIN UMKM -->
    <section class="flex flex-col gap-base">
      <div class="flex flex-wrap items-center justify-between gap-base">
        <div>
          <h1 class="t-headline-lg">Daftar Akun Admin UMKM</h1>
          <p class="t-body-md t-muted m-0">Menonaktifkan akun akan otomatis menyembunyikan seluruh produk UMKM tersebut dari katalog publik dan memblokir login.</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" onclick="JajanKu.openModal('create-umkm-modal')">
          <?= icon('user_plus', 'icon-md') ?>
          <span>Buat Akun UMKM</span>
        </button>
      </div>

      <form method="get" action="<?= e(base_url('modules/admin/dashboard.php')) ?>" class="filter-panel">
        <input type="hidden" name="tab" value="umkm">
        <div class="flex flex-wrap items-center gap-sm">
          <div class="search-bar flex-1" style="min-width:220px;">
            <?= icon('search', 'icon-md t-muted') ?>
            <label for="sa-umkm-q" class="sr-only">Cari akun UMKM</label>
            <input id="sa-umkm-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Cari nama UMKM, pengelola, email, atau WA...">
          </div>
          <select name="status" class="form-control" style="width:auto;min-width:160px;" aria-label="Filter status akun">
            <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
            <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $statusFilter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
          </select>
          <button type="submit" class="btn btn-primary">Filter</button>
          <?php if ($q !== '' || $statusFilter !== 'semua'): ?>
            <a href="<?= e(base_url('modules/admin/dashboard.php?tab=umkm')) ?>" class="btn btn-outline">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <?php if (empty($accounts)): ?>
        <div class="empty-state">
          <?= icon('search_off', 'icon-xl t-muted') ?>
          <h3 class="t-title-lg">Tidak ada akun UMKM yang cocok</h3>
          <a href="<?= e(base_url('modules/admin/dashboard.php?tab=umkm')) ?>" class="btn btn-outline">Reset Filter</a>
        </div>
      <?php else: ?>
        <div class="table-wrap desktop-only">
          <table class="data-table">
            <thead>
              <tr>
                <th>Nama UMKM &amp; Pengelola</th>
                <th>Email &amp; WhatsApp</th>
                <th>Produk</th>
                <th>Status Akses</th>
                <th class="t-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($accounts as $a): ?>
                <tr>
                  <td>
                    <span class="t-title-md" style="display:block;"><?= e($a['umkm_name'] ?: '-') ?></span>
                    <span class="t-body-md t-muted"><?= e($a['name']) ?> <?= $a['rw_area'] ? '• ' . e($a['rw_area']) : '' ?></span>
                  </td>
                  <td>
                    <span style="display:block;"><?= e($a['email']) ?></span>
                    <span class="t-label-md t-muted tabular"><?= e($a['whatsapp_number'] ?: '-') ?></span>
                  </td>
                  <td class="t-title-md tabular"><?= (int) $a['product_count'] ?></td>
                  <td>
                    <form method="post" action="<?= e(base_url('modules/admin/umkm_toggle.php')) ?>" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>">
                      <button type="submit" role="switch" aria-checked="<?= (int) $a['is_active'] === 1 ? 'true' : 'false' ?>" class="status-toggle <?= (int) $a['is_active'] === 1 ? 'is-on' : 'is-off' ?>">
                        <?= icon((int) $a['is_active'] === 1 ? 'toggle_on' : 'toggle_off', 'icon-sm') ?>
                        <span><?= (int) $a['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span>
                      </button>
                    </form>
                  </td>
                  <td class="t-right">
                    <button type="button" class="btn btn-outline btn-sm" onclick="openResetPw(<?= (int) $a['id'] ?>, <?= e(json_encode($a['umkm_name'] ?: $a['name'])) ?>)">
                      <?= icon('key', 'icon-sm') ?>
                      <span>Reset Sandi</span>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="mobile-only">
          <?php foreach ($accounts as $a): ?>
            <article class="card card-pad flex flex-col gap-sm">
              <div class="flex items-start justify-between gap-sm">
                <div class="min-w-0">
                  <h3 class="t-title-md"><?= e($a['umkm_name'] ?: '-') ?></h3>
                  <p class="t-body-md t-muted m-0"><?= e($a['name']) ?> • <?= (int) $a['product_count'] ?> produk</p>
                  <p class="t-label-md t-muted m-0" style="font-size:0.8125rem;"><?= e($a['email']) ?></p>
                </div>
                <form method="post" action="<?= e(base_url('modules/admin/umkm_toggle.php')) ?>" class="m-0 shrink-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>">
                  <button type="submit" class="status-toggle <?= (int) $a['is_active'] === 1 ? 'is-on' : 'is-off' ?>">
                    <?= (int) $a['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                  </button>
                </form>
              </div>
              <button type="button" class="btn btn-outline btn-sm" onclick="openResetPw(<?= (int) $a['id'] ?>, <?= e(json_encode($a['umkm_name'] ?: $a['name'])) ?>)">Reset Sandi</button>
            </article>
          <?php endforeach; ?>
        </div>

        <?= render_pagination($page, $totalPages, 'modules/admin/dashboard.php', ['tab' => 'umkm', 'q' => $q, 'status' => $statusFilter !== 'semua' ? $statusFilter : '']) ?>
      <?php endif; ?>
    </section>

  <?php elseif ($activeTab === 'kb'):
      $kbCat = trim((string) ($_GET['kb_cat'] ?? 'semua'));
      $kbStatus = trim((string) ($_GET['kb_status'] ?? 'semua'));
      $where = ['1=1'];
      $params = [];
      if (array_key_exists($kbCat, kb_category_labels())) {
          $where[] = 'k.category = :cat';
          $params[':cat'] = $kbCat;
      } else {
          $kbCat = 'semua';
      }
      if (in_array($kbStatus, ['approved', 'pending', 'rejected'], true)) {
          $where[] = 'k.verification_status = :vst';
          $params[':vst'] = $kbStatus;
      } else {
          $kbStatus = 'semua';
      }
      if ($q !== '') {
          $where[] = '(k.title LIKE :q1 OR k.keywords LIKE :q2 OR k.content LIKE :q3 OR k.code LIKE :q4)';
          $like = '%' . $q . '%';
          $params[':q1'] = $like;
          $params[':q2'] = $like;
          $params[':q3'] = $like;
          $params[':q4'] = $like;
      }
      $whereSql = implode(' AND ', $where);

      $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM knowledge_entries k WHERE {$whereSql}");
      $stmtCnt->execute($params);
      $totalRows = (int) $stmtCnt->fetchColumn();
      $totalPages = max(1, (int) ceil($totalRows / $perPage));
      if ($page > $totalPages) { $page = $totalPages; }
      $offset = ($page - 1) * $perPage;

      $stmtKb = $pdo->prepare("
          SELECT k.*, m.umkm_name
          FROM knowledge_entries k
          LEFT JOIN umkm_profiles m ON m.id = k.umkm_id
          WHERE {$whereSql}
          ORDER BY FIELD(k.verification_status, 'pending', 'approved', 'rejected'), k.updated_at DESC, k.id DESC
          LIMIT :lim OFFSET :off
      ");
      foreach ($params as $k => $v) { $stmtKb->bindValue($k, $v); }
      $stmtKb->bindValue(':lim', $perPage, PDO::PARAM_INT);
      $stmtKb->bindValue(':off', $offset, PDO::PARAM_INT);
      $stmtKb->execute();
      $kbList = $stmtKb->fetchAll();
  ?>
    <!-- TAB: KNOWLEDGE BASE CHATBOT -->
    <section class="flex flex-col gap-base">
      <div class="flex flex-wrap items-center justify-between gap-base">
        <div>
          <h1 class="t-headline-lg">Knowledge Base Chatbot</h1>
          <p class="t-body-md t-muted m-0">Kelola entri informasi resmi kelurahan dan verifikasi pengajuan dari Admin UMKM.</p>
        </div>
        <button type="button" class="btn btn-outline-primary btn-lg" onclick="openSaKbCreate()">
          <?= icon('plus', 'icon-md') ?>
          <span>Tambah Entri KB</span>
        </button>
      </div>

      <form method="get" action="<?= e(base_url('modules/admin/dashboard.php')) ?>" class="filter-panel">
        <input type="hidden" name="tab" value="kb">
        <div class="flex flex-wrap items-center gap-sm">
          <div class="search-bar flex-1" style="min-width:200px;">
            <?= icon('search', 'icon-md t-muted') ?>
            <label for="sa-kb-q" class="sr-only">Cari entri KB</label>
            <input id="sa-kb-q" name="q" type="search" value="<?= e($q) ?>" placeholder="Cari kode, judul, kata kunci, atau isi...">
          </div>
          <select name="kb_cat" class="form-control" style="width:auto;min-width:170px;" aria-label="Filter kategori KB">
            <option value="semua" <?= $kbCat === 'semua' ? 'selected' : '' ?>>Semua Kategori</option>
            <?php foreach (kb_category_labels() as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $kbCat === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="kb_status" class="form-control" style="width:auto;min-width:170px;" aria-label="Filter status verifikasi">
            <option value="semua" <?= $kbStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
            <option value="pending" <?= $kbStatus === 'pending' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
            <option value="approved" <?= $kbStatus === 'approved' ? 'selected' : '' ?>>Disetujui</option>
            <option value="rejected" <?= $kbStatus === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
          </select>
          <button type="submit" class="btn btn-primary">Filter</button>
          <?php if ($q !== '' || $kbCat !== 'semua' || $kbStatus !== 'semua'): ?>
            <a href="<?= e(base_url('modules/admin/dashboard.php?tab=kb')) ?>" class="btn btn-outline">Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <div class="table-wrap desktop-only">
        <table class="data-table">
          <thead>
            <tr>
              <th>Judul &amp; Kategori</th>
              <th>Kata Kunci</th>
              <th>Verifikasi</th>
              <th>Status Aktif</th>
              <th class="t-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($kbList as $kb):
                $kbPayload = json_encode([
                    'id' => (int) $kb['id'],
                    'title' => $kb['title'],
                    'category' => $kb['category'],
                    'keywords' => $kb['keywords'],
                    'content' => $kb['content'],
                    'is_active' => (int) $kb['is_active'],
                ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
              <tr>
                <td style="max-width:300px;">
                  <span class="t-title-md" style="display:block;"><?= e($kb['title']) ?></span>
                  <div class="flex flex-wrap gap-xs mt-xs">
                    <span class="badge"><?= e($kb['code']) ?> • <?= e(kb_category_label($kb['category'])) ?></span>
                    <?php if ($kb['umkm_name']): ?>
                      <span class="badge badge-info"><?= e($kb['umkm_name']) ?></span>
                    <?php endif; ?>
                  </div>
                </td>
                <td class="t-muted" style="max-width:200px;font-size:0.875rem;"><?= e($kb['keywords']) ?></td>
                <td>
                  <?php if ($kb['verification_status'] === 'pending'): ?>
                    <div class="flex flex-wrap gap-xs">
                      <form method="post" action="<?= e(base_url('modules/admin/kb_verify.php')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $kb['id'] ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-secondary btn-sm">Setujui</button>
                      </form>
                      <form method="post" action="<?= e(base_url('modules/admin/kb_verify.php')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $kb['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" class="btn btn-danger-outline btn-sm">Tolak</button>
                      </form>
                    </div>
                  <?php elseif ($kb['verification_status'] === 'rejected'): ?>
                    <span class="badge badge-danger badge-pill">Ditolak</span>
                  <?php else: ?>
                    <span class="badge badge-success badge-pill">Disetujui</span>
                  <?php endif; ?>
                </td>
                <td>
                  <form method="post" action="<?= e(base_url('modules/admin/kb_toggle.php')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $kb['id'] ?>">
                    <button type="submit" class="status-toggle <?= (int) $kb['is_active'] === 1 ? 'is-on' : 'is-off' ?>">
                      <?= (int) $kb['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                    </button>
                  </form>
                </td>
                <td class="t-right">
                  <div class="inline-flex gap-xs">
                    <button type="button" class="btn btn-outline btn-sm" onclick='openSaKbEdit(<?= $kbPayload ?>)'>Edit</button>
                    <form method="post" action="<?= e(base_url('modules/admin/kb_delete.php')) ?>" data-confirm="Hapus entri Knowledge Base ini?" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $kb['id'] ?>">
                      <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="mobile-only">
        <?php foreach ($kbList as $kb):
            $kbPayload = json_encode([
                'id' => (int) $kb['id'],
                'title' => $kb['title'],
                'category' => $kb['category'],
                'keywords' => $kb['keywords'],
                'content' => $kb['content'],
                'is_active' => (int) $kb['is_active'],
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        ?>
          <article class="card card-pad flex flex-col gap-xs">
            <div class="flex flex-wrap items-center justify-between gap-xs">
              <span class="badge"><?= e($kb['code']) ?> • <?= e(kb_category_label($kb['category'])) ?></span>
              <span class="badge badge-pill <?= $kb['verification_status'] === 'pending' ? 'badge-warning' : ((int) $kb['is_active'] === 1 ? 'badge-success' : 'badge-danger') ?>">
                <?= $kb['verification_status'] === 'pending' ? 'Menunggu' : ((int) $kb['is_active'] === 1 ? 'Aktif' : 'Nonaktif') ?>
              </span>
            </div>
            <h3 class="t-title-md"><?= e($kb['title']) ?></h3>
            <p class="t-body-md t-muted m-0" style="font-size:0.875rem;">Kata kunci: <?= e($kb['keywords']) ?></p>
            <div class="flex flex-wrap gap-xs mt-xs">
              <?php if ($kb['verification_status'] === 'pending'): ?>
                <form method="post" action="<?= e(base_url('modules/admin/kb_verify.php')) ?>" class="m-0">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $kb['id'] ?>"><input type="hidden" name="action" value="approve">
                  <button type="submit" class="btn btn-secondary btn-sm">Setujui</button>
                </form>
              <?php endif; ?>
              <button type="button" class="btn btn-outline btn-sm" onclick='openSaKbEdit(<?= $kbPayload ?>)'>Edit</button>
              <form method="post" action="<?= e(base_url('modules/admin/kb_delete.php')) ?>" data-confirm="Hapus entri ini?" class="m-0">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $kb['id'] ?>">
                <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <?= render_pagination($page, $totalPages, 'modules/admin/dashboard.php', ['tab' => 'kb', 'q' => $q, 'kb_cat' => $kbCat !== 'semua' ? $kbCat : '', 'kb_status' => $kbStatus !== 'semua' ? $kbStatus : '']) ?>
    </section>

  <?php elseif ($activeTab === 'kelurahan'):
      $vp = $pdo->query('SELECT * FROM village_profile WHERE id = 1 LIMIT 1')->fetch() ?: ['title' => '', 'subtitle' => '', 'content' => '', 'address' => ''];
  ?>
    <!-- TAB: PROFIL KELURAHAN -->
    <section class="card card-pad card-pad-lg" style="max-width:760px;">
      <h1 class="t-headline-md">Kelola Profil Singkat Kelurahan</h1>
      <p class="t-body-md t-muted mt-xs mb-base">Teks ini ditampilkan di bagian hero beranda dan footer publik JajanKu Bausasran.</p>
      <form method="post" action="<?= e(base_url('modules/admin/village_save.php')) ?>" class="flex flex-col gap-base">
        <?= csrf_field() ?>
        <div class="form-field">
          <label for="vp-sub" class="form-label">Label Singkat (Badge)</label>
          <input id="vp-sub" name="subtitle" type="text" required value="<?= e($vp['subtitle']) ?>" class="form-control">
        </div>
        <div class="form-field">
          <label for="vp-title" class="form-label">Judul Utama Beranda</label>
          <input id="vp-title" name="title" type="text" required value="<?= e($vp['title']) ?>" class="form-control">
        </div>
        <div class="form-field">
          <label for="vp-content" class="form-label">Deskripsi Profil Kelurahan</label>
          <textarea id="vp-content" name="content" rows="4" required class="form-control"><?= e($vp['content']) ?></textarea>
        </div>
        <div class="form-field">
          <label for="vp-address" class="form-label">Alamat Kantor Kelurahan (Footer)</label>
          <input id="vp-address" name="address" type="text" required value="<?= e($vp['address']) ?>" class="form-control">
        </div>
        <div class="flex justify-end">
          <button type="submit" class="btn btn-primary btn-lg">Simpan Profil Kelurahan</button>
        </div>
      </form>
    </section>

  <?php else:
      $logs = $pdo->query('SELECT * FROM chatbot_logs ORDER BY id DESC LIMIT 30')->fetchAll();
  ?>
    <!-- TAB: RIWAYAT CHATBOT -->
    <section class="flex flex-col gap-base">
      <div>
        <h1 class="t-headline-lg">Riwayat Interaksi Chatbot</h1>
        <p class="t-body-md t-muted m-0">30 pertanyaan terakhir untuk memantau kualitas jawaban Knowledge Base (pertanyaan sensitif otomatis disamarkan).</p>
      </div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Pertanyaan Pengguna</th>
              <th>Kode KB Cocok</th>
              <th>Mode</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($logs)): ?>
              <tr><td colspan="4" class="t-center t-muted">Belum ada interaksi Chatbot.</td></tr>
            <?php else: foreach ($logs as $l): ?>
              <tr>
                <td class="t-muted tabular" style="white-space:nowrap;font-size:0.875rem;"><?= e($l['created_at']) ?></td>
                <td><?= e($l['question']) ?></td>
                <td><?= $l['matched_kb_code'] ? '<span class="badge">' . e($l['matched_kb_code']) . '</span>' : '<span class="t-muted">-</span>' ?></td>
                <td>
                  <?php
                  $mBadge = match ($l['mode']) {
                      'gemini_grounded' => ['badge-info', 'Gemini Grounded'],
                      'local_kb' => ['badge-success', 'KB Lokal'],
                      'privacy_blocked' => ['badge-danger', 'Blokir Privasi'],
                      default => ['badge-warning', 'Fallback'],
                  };
                  ?>
                  <span class="badge badge-pill <?= $mBadge[0] ?>"><?= $mBadge[1] ?></span>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>

<!-- Modal Buat Akun Admin UMKM -->
<div id="create-umkm-modal" hidden role="dialog" aria-modal="true" aria-labelledby="cu-title" class="modal-backdrop">
  <div class="modal-dialog">
    <div class="flex items-center justify-between gap-sm">
      <h2 id="cu-title" class="t-headline-md">Buat Akun Admin UMKM</h2>
      <button type="button" data-modal-close="create-umkm-modal" aria-label="Tutup modal" class="icon-btn"><?= icon('close', 'icon-md') ?></button>
    </div>
    <form method="post" action="<?= e(base_url('modules/admin/umkm_save.php')) ?>" class="flex flex-col gap-sm">
      <?= csrf_field() ?>
      <div class="form-field">
        <label for="u-name" class="form-label">Nama UMKM</label>
        <input id="u-name" name="umkm_name" type="text" required class="form-control" placeholder="Contoh: Wedang Jahe Bu Tini">
      </div>
      <div class="form-row-2">
        <div class="form-field">
          <label for="u-owner" class="form-label">Nama Pengelola</label>
          <input id="u-owner" name="owner_name" type="text" required class="form-control" placeholder="Ibu Tini">
        </div>
        <div class="form-field">
          <label for="u-rw" class="form-label">Wilayah RW</label>
          <input id="u-rw" name="rw_area" type="text" class="form-control" placeholder="RW 04">
        </div>
      </div>
      <div class="form-field">
        <label for="u-email" class="form-label">Email Login</label>
        <input id="u-email" name="email" type="email" required class="form-control" placeholder="butini@umkmbausasran.id">
      </div>
      <div class="form-row-2">
        <div class="form-field">
          <label for="u-wa" class="form-label">Nomor WA (628...)</label>
          <input id="u-wa" name="whatsapp_number" type="text" required class="form-control" placeholder="6281200009901">
        </div>
        <div class="form-field">
          <label for="u-pw" class="form-label">Kata Sandi Awal</label>
          <input id="u-pw" name="password" type="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
        </div>
      </div>
      <div class="form-field">
        <label for="u-loc" class="form-label">Alamat Produsen</label>
        <input id="u-loc" name="producer_location" type="text" required class="form-control" placeholder="Jl. Bausasran Gg. Melati No. 12">
      </div>
      <div class="flex justify-end gap-sm mt-xs">
        <button type="button" data-modal-close="create-umkm-modal" class="btn btn-outline">Batal</button>
        <button type="submit" class="btn btn-primary btn-lg">Simpan Akun</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Reset Sandi UMKM -->
<div id="reset-pw-modal" hidden role="dialog" aria-modal="true" aria-labelledby="rp-title" class="modal-backdrop">
  <div class="modal-dialog" style="max-width:440px;">
    <div class="flex items-center justify-between gap-sm">
      <h2 id="rp-title" class="t-headline-md">Reset Kata Sandi</h2>
      <button type="button" data-modal-close="reset-pw-modal" aria-label="Tutup modal" class="icon-btn"><?= icon('close', 'icon-md') ?></button>
    </div>
    <p class="t-body-md t-muted m-0">Atur ulang kata sandi untuk akun <strong id="rp-name"></strong>.</p>
    <form method="post" action="<?= e(base_url('modules/admin/umkm_reset_pw.php')) ?>" class="flex flex-col gap-base">
      <?= csrf_field() ?>
      <input type="hidden" id="rp-uid" name="user_id" value="">
      <div class="form-field">
        <label for="rp-new" class="form-label">Kata Sandi Baru</label>
        <input id="rp-new" name="new_password" type="password" required minlength="6" class="form-control" placeholder="Minimal 6 karakter">
      </div>
      <div class="flex justify-end gap-sm">
        <button type="button" data-modal-close="reset-pw-modal" class="btn btn-outline">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Sandi Baru</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tambah / Edit KB Resmi -->
<div id="sa-kb-modal" hidden role="dialog" aria-modal="true" aria-labelledby="sakb-title" class="modal-backdrop">
  <div class="modal-dialog">
    <div class="flex items-center justify-between gap-sm">
      <h2 id="sakb-title" class="t-headline-md">Tambah Entri Knowledge Base</h2>
      <button type="button" data-modal-close="sa-kb-modal" aria-label="Tutup modal" class="icon-btn"><?= icon('close', 'icon-md') ?></button>
    </div>
    <form method="post" action="<?= e(base_url('modules/admin/kb_save.php')) ?>" class="flex flex-col gap-sm">
      <?= csrf_field() ?>
      <input type="hidden" id="sakb-id" name="id" value="">
      <div class="form-field">
        <label for="sakb-entry-title" class="form-label">Judul Topik</label>
        <input id="sakb-entry-title" name="title" type="text" required class="form-control" placeholder="Contoh: Aturan Pemesanan WhatsApp">
      </div>
      <div class="form-field">
        <label for="sakb-cat" class="form-label">Kategori</label>
        <select id="sakb-cat" name="category" class="form-control">
          <?php foreach (kb_category_labels() as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field">
        <label for="sakb-kw" class="form-label">Kata Kunci (pisahkan koma)</label>
        <input id="sakb-kw" name="keywords" type="text" required class="form-control" placeholder="pesan, wa, order, whatsapp">
      </div>
      <div class="form-field">
        <label for="sakb-content" class="form-label">Isi Jawaban Resmi</label>
        <textarea id="sakb-content" name="content" rows="4" required class="form-control" placeholder="Tuliskan informasi resmi..."></textarea>
      </div>
      <label class="inline-flex items-center gap-sm t-label-md" style="cursor:pointer;">
        <input type="checkbox" id="sakb-active" name="is_active" value="1" checked style="width:18px;height:18px;">
        <span>Aktifkan di Chatbot publik</span>
      </label>
      <div class="flex justify-end gap-sm mt-xs">
        <button type="button" data-modal-close="sa-kb-modal" class="btn btn-outline">Batal</button>
        <button type="submit" class="btn btn-primary btn-lg">Simpan Entri</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openResetPw(id, name) {
  document.getElementById('rp-uid').value = id;
  document.getElementById('rp-name').textContent = name;
  document.getElementById('rp-new').value = '';
  JajanKu.openModal('reset-pw-modal');
}
function openSaKbCreate() {
  document.getElementById('sakb-title').textContent = 'Tambah Entri Knowledge Base';
  document.getElementById('sakb-id').value = '';
  document.getElementById('sakb-entry-title').value = '';
  document.getElementById('sakb-cat').value = 'profil_kelurahan';
  document.getElementById('sakb-kw').value = '';
  document.getElementById('sakb-content').value = '';
  document.getElementById('sakb-active').checked = true;
  JajanKu.openModal('sa-kb-modal');
}
function openSaKbEdit(k) {
  document.getElementById('sakb-title').textContent = 'Edit Entri Knowledge Base';
  document.getElementById('sakb-id').value = k.id;
  document.getElementById('sakb-entry-title').value = k.title;
  document.getElementById('sakb-cat').value = k.category;
  document.getElementById('sakb-kw').value = k.keywords;
  document.getElementById('sakb-content').value = k.content;
  document.getElementById('sakb-active').checked = Number(k.is_active) === 1;
  JajanKu.openModal('sa-kb-modal');
}
</script>
HTML;
$showFooter = false;
require __DIR__ . '/../../includes/footer.php';
?>
