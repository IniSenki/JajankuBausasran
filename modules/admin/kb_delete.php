<?php
/**
 * Hapus Entri Knowledge Base oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$id = (int) ($_POST['id'] ?? 0);
$pdo = get_db();

$stmt = $pdo->prepare('SELECT id, title FROM knowledge_entries WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Entri Knowledge Base tidak ditemukan.');
    redirect('modules/admin/dashboard.php?tab=kb');
}

$del = $pdo->prepare('DELETE FROM knowledge_entries WHERE id = :id');
$del->execute([':id' => $id]);

set_flash('success', 'Entri Knowledge Base "' . $row['title'] . '" berhasil dihapus.');
redirect('modules/admin/dashboard.php?tab=kb');
