<?php
/**
 * Buat Akun Admin UMKM Baru oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$umkmName = trim((string) ($_POST['umkm_name'] ?? ''));
$ownerName = trim((string) ($_POST['owner_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$waClean = normalize_wa((string) ($_POST['whatsapp_number'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$location = trim((string) ($_POST['producer_location'] ?? ''));
$rwArea = trim((string) ($_POST['rw_area'] ?? ''));

if ($umkmName === '' || $ownerName === '' || $location === '') {
    set_flash('danger', 'Nama UMKM, nama pengelola, dan alamat produsen wajib diisi.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('danger', 'Format email login tidak valid.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}
if (!is_valid_wa($waClean)) {
    set_flash('danger', 'Nomor WhatsApp harus valid dengan format Indonesia (628...).');
    redirect('modules/admin/dashboard.php?tab=umkm');
}
if (mb_strlen($password) < 6) {
    set_flash('danger', 'Kata sandi awal minimal 6 karakter.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}

$pdo = get_db();
$chk = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = :email LIMIT 1');
$chk->execute([':email' => $email]);
if ($chk->fetch()) {
    set_flash('danger', 'Email "' . $email . '" sudah terdaftar. Gunakan email lain.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}

$pdo->beginTransaction();
try {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmtU = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, is_active) VALUES (:name, :email, :hash, 'umkm_admin', 1)");
    $stmtU->execute([':name' => $ownerName, ':email' => $email, ':hash' => $hash]);
    $userId = (int) $pdo->lastInsertId();

    $code = sprintf('UMKM-%02d', $userId);
    $stmtP = $pdo->prepare('
        INSERT INTO umkm_profiles (user_id, umkm_code, umkm_name, whatsapp_number, producer_location, rw_area)
        VALUES (:uid, :code, :uname, :wa, :loc, :rw)
    ');
    $stmtP->execute([
        ':uid' => $userId,
        ':code' => $code,
        ':uname' => $umkmName,
        ':wa' => $waClean,
        ':loc' => $location,
        ':rw' => $rwArea !== '' ? $rwArea : null,
    ]);
    $pdo->commit();
    set_flash('success', 'Akun Admin UMKM "' . $umkmName . '" (' . $email . ') berhasil dibuat.');
} catch (Throwable) {
    $pdo->rollBack();
    set_flash('danger', 'Gagal membuat akun UMKM baru. Silakan coba lagi.');
}

redirect('modules/admin/dashboard.php?tab=umkm');
