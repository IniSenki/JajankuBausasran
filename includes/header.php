<?php
/**
 * Header Publik Sticky — JajanKu Bausasran
 * Menyertakan kontrol aksesibilitas global (A-/A/A+ & Dark/Light Mode) dan menu mobile.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$currentUser = current_user();
$pageTitle = $pageTitle ?? 'JajanKu Bausasran — Etalase Produk UMKM Lokal';
$activeNav = $activeNav ?? 'beranda';
$headerVariant = $headerVariant ?? 'public'; // 'public' | 'detail' | 'auth'
$backHref = $backHref ?? base_url('catalog.php');
$backLabel = $backLabel ?? 'Kembali ke Katalog';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="Katalog dan pemesanan UMKM resmi Kelurahan Bausasran, Yogyakarta. Minuman, makanan, dan jajanan lokal pesan langsung via WhatsApp.">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>">
  <script>
    (function(){
      try {
        if (localStorage.getItem('bausasran_theme') === 'dark') {
          document.documentElement.classList.add('dark');
        }
        var sc = localStorage.getItem('bausasran_scale');
        if (sc === '120' || sc === '140') {
          document.documentElement.style.fontSize = (16 * Number(sc) / 100) + 'px';
        }
      } catch(e){}
    })();
  </script>
</head>
<body>
<div class="page-shell">
  <a href="#main-content" class="sr-only skip-link">Langsung ke konten utama</a>

  <header class="site-header">
    <div class="container header-inner">
      <?php if ($headerVariant === 'detail' || $headerVariant === 'auth'): ?>
        <div class="flex items-center gap-md min-w-0">
          <a href="<?= e($backHref) ?>" class="btn btn-outline btn-sm">
            <?= icon('arrow_back', 'icon-md') ?>
            <span><?= e($backLabel) ?></span>
          </a>
          <?php if ($headerVariant === 'detail'): ?>
            <div class="brand-sub">
              <span class="brand-title" style="font-size:1rem;">JajanKu Bausasran</span>
              <span class="t-muted" style="font-size:0.8125rem;">Detail Produk &amp; Pemesanan WA</span>
            </div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <a href="<?= e(base_url('index.php')) ?>" class="brand">
          <div class="brand-mark"><?= icon('storefront', 'icon-lg') ?></div>
          <div class="min-w-0">
            <span class="brand-title truncate">JajanKu Bausasran</span>
            <span class="brand-sub">Kelurahan Bausasran, Yogyakarta</span>
          </div>
        </a>

        <nav class="nav-desktop" aria-label="Navigasi Utama">
          <a href="<?= e(base_url('index.php')) ?>" class="nav-link <?= $activeNav === 'beranda' ? 'active' : '' ?>">Beranda</a>
          <a href="<?= e(base_url('catalog.php')) ?>" class="nav-link <?= $activeNav === 'katalog' ? 'active' : '' ?>">Katalog Produk</a>
          <a href="<?= e(base_url('chatbot.php')) ?>" class="nav-link <?= $activeNav === 'chatbot' ? 'active' : '' ?>">
            <?= icon('smart_toy', 'icon-sm') ?>
            <span>Chatbot</span>
          </a>
          <?php if ($currentUser): ?>
            <a href="<?= e(dashboard_url_for_role($currentUser['role'])) ?>" class="btn btn-outline btn-sm">
              <?= icon('admin', 'icon-sm') ?>
              <span>Dashboard</span>
            </a>
          <?php else: ?>
            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline btn-sm">
              <?= icon('admin', 'icon-sm') ?>
              <span>Login Admin</span>
            </a>
          <?php endif; ?>
        </nav>
      <?php endif; ?>

      <div class="header-controls">
        <?php if ($headerVariant !== 'auth'): ?>
          <div role="group" aria-label="Pengaturan ukuran teks" class="scale-group">
            <button type="button" data-scale="100" aria-pressed="true" title="Ukuran teks normal (100%)" aria-label="Ukuran teks normal" class="scale-btn">A-</button>
            <button type="button" data-scale="120" aria-pressed="false" title="Ukuran teks besar (120%)" aria-label="Ukuran teks besar" class="scale-btn">A</button>
            <button type="button" data-scale="140" aria-pressed="false" title="Ukuran teks sangat besar (140%)" aria-label="Ukuran teks sangat besar" class="scale-btn">A+</button>
          </div>
        <?php endif; ?>

        <button type="button" data-theme-toggle aria-pressed="false" aria-label="Aktifkan mode gelap" title="Ubah mode terang/gelap" class="icon-btn">
          <span data-icon-moon><?= icon('moon', 'icon-md') ?></span>
          <span data-icon-sun hidden><?= icon('sun', 'icon-md') ?></span>
        </button>

        <?php if ($headerVariant === 'public'): ?>
          <button id="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-nav" aria-label="Buka menu navigasi" class="icon-btn icon-btn-square menu-toggle-btn">
            <?= icon('menu', 'icon-md') ?>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($headerVariant === 'public'): ?>
      <nav id="mobile-nav" hidden aria-label="Navigasi Mobile" class="nav-mobile">
        <a href="<?= e(base_url('index.php')) ?>" class="<?= $activeNav === 'beranda' ? 'active' : '' ?>">Beranda</a>
        <a href="<?= e(base_url('catalog.php')) ?>" class="<?= $activeNav === 'katalog' ? 'active' : '' ?>">Katalog Produk</a>
        <a href="<?= e(base_url('chatbot.php')) ?>" class="<?= $activeNav === 'chatbot' ? 'active' : '' ?>">
          <?= icon('smart_toy', 'icon-sm') ?>
          <span>Chatbot</span>
        </a>
        <?php if ($currentUser): ?>
          <a href="<?= e(dashboard_url_for_role($currentUser['role'])) ?>">
            <?= icon('admin', 'icon-sm') ?>
            <span>Dashboard (<?= e($currentUser['name']) ?>)</span>
          </a>
        <?php else: ?>
          <a href="<?= e(base_url('login.php')) ?>">
            <?= icon('admin', 'icon-sm') ?>
            <span>Login Admin</span>
          </a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  </header>
