<?php
/**
 * Topbar Dashboard Admin (UMKM & Super Admin) — JajanKu Bausasran
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
$dashTitle = $dashTitle ?? 'Dashboard';
$dashSub = $dashSub ?? 'JajanKu Bausasran';
$dashIcon = $dashIcon ?? 'storefront';
$pageTitle = $pageTitle ?? ($dashTitle . ' — JajanKu Bausasran');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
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
  <a href="#main-content" class="sr-only skip-link">Langsung ke konten dashboard</a>

  <header class="site-header">
    <div class="container header-inner">
      <div class="brand">
        <div class="brand-mark"><?= icon($dashIcon, 'icon-lg') ?></div>
        <div class="min-w-0">
          <span class="brand-title truncate"><?= e($dashTitle) ?></span>
          <span class="brand-sub" style="display:block;"><?= e($dashSub) ?></span>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-sm">
        <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline btn-sm">
          <?= icon('eye', 'icon-sm') ?>
          <span class="desktop-only">Lihat Katalog Publik</span>
        </a>
        <div role="group" aria-label="Pengaturan ukuran teks" class="scale-group desktop-only" style="display:none;"></div>
        <button type="button" data-theme-toggle aria-pressed="false" aria-label="Aktifkan mode gelap" title="Ubah mode terang/gelap" class="icon-btn">
          <span data-icon-moon><?= icon('moon', 'icon-md') ?></span>
          <span data-icon-sun hidden><?= icon('sun', 'icon-md') ?></span>
        </button>
        <form method="post" action="<?= e(base_url('logout.php')) ?>" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-ghost-danger btn-sm" aria-label="Keluar dari dashboard">
            <?= icon('logout', 'icon-sm') ?>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </div>
  </header>
