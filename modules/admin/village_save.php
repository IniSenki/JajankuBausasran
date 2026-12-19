<?php
/**
 * Simpan Perubahan Profil Singkat Kelurahan oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$subtitle = trim((string) ($_POST['subtitle'] ?? ''));
$title = trim((string) ($_POST['title'] ?? ''));
$content = trim((string) ($_POST['content'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));

if ($subtitle === '' || $title === '' || $content === '' || $address === '') {
    set_flash('danger', 'Seluruh kolom profil kelurahan wajib diisi.');
    redirect('modules/admin/dashboard.php?tab=kelurahan');
}

$pdo = get_db();
$stmt = $pdo->prepare('
    INSERT INTO village_profile (id, title, subtitle, content, address)
    VALUES (1, :title, :subtitle, :content, :address)
    ON DUPLICATE KEY UPDATE
      title = VALUES(title),
      subtitle = VALUES(subtitle),
      content = VALUES(content),
      address = VALUES(address)
');
$stmt->execute([
    ':title' => $title,
    ':subtitle' => $subtitle,
    ':content' => $content,
    ':address' => $address,
]);

set_flash('success', 'Profil singkat Kelurahan Bausasran berhasil diperbarui.');
redirect('modules/admin/dashboard.php?tab=kelurahan');
