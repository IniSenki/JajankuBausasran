<?php
/**
 * Hapus Produk Milik Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$id = (int) ($_POST['id'] ?? 0);
$pdo = get_db();

$stmtChk = $pdo->prepare('SELECT id, umkm_id, name FROM products WHERE id = :id LIMIT 1');
$stmtChk->execute([':id' => $id]);
$existing = $stmtChk->fetch();

if (!$existing) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}
if ((int) $existing['umkm_id'] !== $umkmId) {
    render_forbidden('Anda tidak diperbolehkan menghapus produk milik UMKM lain.');
}

$stmtDel = $pdo->prepare('DELETE FROM products WHERE id = :id AND umkm_id = :umkm_id');
$stmtDel->execute([':id' => $id, ':umkm_id' => $umkmId]);

set_flash('success', 'Produk "' . $existing['name'] . '" berhasil dihapus dari katalog.');
redirect('modules/umkm/dashboard.php?tab=produk');
