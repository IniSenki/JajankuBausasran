<?php
/**
 * Reset Kata Sandi Akun Admin UMKM oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$userId = (int) ($_POST['user_id'] ?? 0);
$newPassword = (string) ($_POST['new_password'] ?? '');

if (mb_strlen($newPassword) < 6) {
    set_flash('danger', 'Kata sandi baru minimal 6 karakter.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}

$pdo = get_db();
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = :id AND role = 'umkm_admin' LIMIT 1");
$stmt->execute([':id' => $userId]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Akun Admin UMKM tidak ditemukan.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}

$hash = password_hash($newPassword, PASSWORD_BCRYPT);
$upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
$upd->execute([':hash' => $hash, ':id' => $userId]);

set_flash('success', 'Kata sandi akun "' . $row['name'] . '" berhasil direset.');
redirect('modules/admin/dashboard.php?tab=umkm');
