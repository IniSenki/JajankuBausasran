<?php
/**
 * Halaman Login Portal Admin (Admin UMKM & Super Admin) — JajanKu Bausasran
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$existing = current_user();
if ($existing) {
    header('Location: ' . dashboard_url_for_role($existing['role']));
    exit;
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $emailValue = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf($token)) {
        $error = 'Sesi formulir tidak valid. Silakan coba kirim ulang.';
    } else {
        $result = attempt_login($emailValue, $password);
        if ($result['ok']) {
            set_flash('success', 'Selamat datang kembali, ' . $result['user']['name'] . '!');
            header('Location: ' . dashboard_url_for_role($result['user']['role']));
            exit;
        }
        $error = $result['error'] ?? 'Login gagal.';
    }
}

$pageTitle = 'Login Admin — JajanKu Bausasran';
$headerVariant = 'auth';
$backHref = base_url('index.php');
$backLabel = 'Kembali ke Katalog Publik';
$showFooter = false;
require __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="auth-main">
  <div class="auth-card">
    <div class="flex flex-col gap-sm t-center">
      <div class="auth-icon"><?= icon('admin', 'icon-lg') ?></div>
      <h1 class="t-headline-lg">Masuk Portal Admin</h1>
      <p class="t-body-md t-muted">
        Gunakan akun Admin UMKM atau Super Admin Kelurahan Bausasran untuk mengelola katalog.
      </p>
    </div>

    <?php require __DIR__ . '/includes/flash.php'; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert">
        <?= icon('error', 'icon-md shrink-0') ?>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(base_url('login.php')) ?>" class="flex flex-col gap-base" novalidate>
      <?= csrf_field() ?>

      <div class="form-field">
        <label for="email-input" class="form-label">Email Akun</label>
        <input id="email-input" name="email" type="email" required autocomplete="username" value="<?= e($emailValue) ?>" placeholder="contoh: dimas@umkmbausasran.id" class="form-control">
      </div>

      <div class="form-field">
        <label for="password-input" class="form-label">Kata Sandi</label>
        <div class="input-pw-wrap">
          <input id="password-input" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi" class="form-control">
          <button type="button" data-pw-toggle="password-input" aria-label="Tampilkan kata sandi" class="pw-toggle">
            <span data-eye-open><?= icon('eye', 'icon-md') ?></span>
            <span data-eye-closed hidden><?= icon('eye_off', 'icon-md') ?></span>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg btn-block mt-xs">Masuk ke Dashboard</button>
    </form>

    <!-- Info akun demo untuk pengujian lokal (tanpa bypass autentikasi) -->
    <div class="login-demo-box">
      <span class="t-label-md t-muted">Akun demo pengujian (klik untuk isi formulir):</span>
      <div class="grid-2-equal mt-xs">
        <button type="button" class="btn btn-outline btn-sm" onclick="JajanKu.fillDemo('dimas@umkmbausasran.id','UmkmBausasran2026!')">Isi Admin UMKM</button>
        <button type="button" class="btn btn-outline btn-sm" onclick="JajanKu.fillDemo('admin@kelurahanbausasran.id','AdminBausasran2026!')">Isi Super Admin</button>
      </div>
      <div class="t-muted mt-xs" style="line-height:1.45;">
        <div>UMKM: <code>dimas@umkmbausasran.id</code> / <code>UmkmBausasran2026!</code></div>
        <div>Kelurahan: <code>admin@kelurahanbausasran.id</code> / <code>AdminBausasran2026!</code></div>
        <div>Nonaktif: <code>nonaktif@umkmbausasran.id</code></div>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
