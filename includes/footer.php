<?php
/**
 * Footer Publik & Script Global — JajanKu Bausasran
 */
declare(strict_types=1);

$showFooter = $showFooter ?? true;
if ($showFooter):
    $footerAddress = 'Jl. Bausasran No. 32, Kec. Danurejan, Kota Yogyakarta • Layanan UMKM Warga';
    try {
        $vpRow = get_db()->query('SELECT address FROM village_profile WHERE id = 1 LIMIT 1')->fetch();
        if ($vpRow && !empty($vpRow['address'])) {
            $footerAddress = $vpRow['address'];
        }
    } catch (Throwable) {
        // Fallback aman jika tabel belum tersedia
    }
?>
  <footer class="site-footer">
    <div class="container footer-inner">
      <div>
        <p class="t-title-md">Kantor Kelurahan Bausasran</p>
        <p class="t-body-md t-muted"><?= e($footerAddress) ?></p>
      </div>
      <div class="flex flex-wrap items-center gap-base">
        <a href="<?= e(base_url('chatbot.php')) ?>" class="t-label-md t-primary" style="text-decoration:underline;">Asisten Chatbot</a>
        <a href="<?= e(base_url('login.php')) ?>" class="t-label-md t-primary" style="text-decoration:underline;">Portal Admin UMKM &amp; Kelurahan</a>
      </div>
    </div>
  </footer>
<?php endif; ?>
</div>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)): echo $extraScripts; endif; ?>
</body>
</html>
