<?php
/**
 * Hapus Entri Knowledge Base Usaha Milik Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$id = (int) ($_POST['id'] ?? 0);
$pdo = get_db();

$stmtChk = $pdo->prepare('SELECT id, umkm_id, title FROM knowledge_entries WHERE id = :id LIMIT 1');
$stmtChk->execute([':id' => $id]);
$existing = $stmtChk->fetch();

if (!$existing) {
    set_flash('danger', 'Entri Knowledge Base tidak ditemukan.');
    redirect('modules/umkm/dashboard.php?tab=kb');
}
if ((int) $existing['umkm_id'] !== $umkmId) {
    render_forbidden('Anda tidak diperbolehkan menghapus Knowledge Base milik UMKM lain.');
}

$stmtDel = $pdo->prepare('DELETE FROM knowledge_entries WHERE id = :id AND umkm_id = :umkm_id');
$stmtDel->execute([':id' => $id, ':umkm_id' => $umkmId]);

set_flash('success', 'Entri Knowledge Base "' . $existing['title'] . '" berhasil dihapus.');
redirect('modules/umkm/dashboard.php?tab=kb');
