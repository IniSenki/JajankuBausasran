<?php
/**
 * Toggle Aktif/Nonaktif Entri Knowledge Base oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = get_db();

$stmt = $pdo->prepare('SELECT id, title, is_active FROM knowledge_entries WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Entri Knowledge Base tidak ditemukan.');
    redirect('modules/admin/dashboard.php?tab=kb');
}

$next = (int) $row['is_active'] === 1 ? 0 : 1;
$upd = $pdo->prepare('UPDATE knowledge_entries SET is_active = :v WHERE id = :id');
$upd->execute([':v' => $next, ':id' => $id]);

set_flash('success', 'Status KB "' . $row['title'] . '" diubah menjadi ' . ($next === 1 ? 'Aktif.' : 'Nonaktif.'));
redirect('modules/admin/dashboard.php?tab=kb');
