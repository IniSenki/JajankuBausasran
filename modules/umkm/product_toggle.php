<?php
/**
 * Toggle Ketersediaan Stok Produk Milik Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$id = (int) ($_POST['id'] ?? 0);
$pdo = get_db();

$stmtChk = $pdo->prepare('SELECT id, umkm_id, name, is_available FROM products WHERE id = :id LIMIT 1');
$stmtChk->execute([':id' => $id]);
$existing = $stmtChk->fetch();

if (!$existing) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}
if ((int) $existing['umkm_id'] !== $umkmId) {
    render_forbidden('Anda tidak diperbolehkan mengubah status produk milik UMKM lain.');
}

$next = (int) $existing['is_available'] === 1 ? 0 : 1;
$stmtUpd = $pdo->prepare('UPDATE products SET is_available = :v WHERE id = :id AND umkm_id = :umkm_id');
$stmtUpd->execute([':v' => $next, ':id' => $id, ':umkm_id' => $umkmId]);

set_flash('success', 'Status "' . $existing['name'] . '" diubah menjadi ' . ($next === 1 ? 'Tersedia.' : 'Stok Habis.'));
redirect('modules/umkm/dashboard.php?tab=produk');
