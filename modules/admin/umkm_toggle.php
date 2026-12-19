<?php
/**
 * Aktifkan / Nonaktifkan Akun Admin UMKM oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$userId = (int) ($_POST['user_id'] ?? 0);
$pdo = get_db();

$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.is_active, m.umkm_name
    FROM users u
    LEFT JOIN umkm_profiles m ON m.user_id = u.id
    WHERE u.id = :id AND u.role = 'umkm_admin'
    LIMIT 1
");
$stmt->execute([':id' => $userId]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Akun Admin UMKM tidak ditemukan.');
    redirect('modules/admin/dashboard.php?tab=umkm');
}

$next = (int) $row['is_active'] === 1 ? 0 : 1;
$upd = $pdo->prepare('UPDATE users SET is_active = :v WHERE id = :id');
$upd->execute([':v' => $next, ':id' => $userId]);

$label = $row['umkm_name'] ?: $row['name'];
if ($next === 1) {
    set_flash('success', 'Akun "' . $label . '" diaktifkan kembali. Produknya kini tampil di katalog publik.');
} else {
    set_flash('warning', 'Akun "' . $label . '" dinonaktifkan. Seluruh produknya disembunyikan dari katalog publik.');
}

redirect('modules/admin/dashboard.php?tab=umkm');
