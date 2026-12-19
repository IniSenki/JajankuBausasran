<?php
/**
 * Hapus Foto Galeri Usaha Milik Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$id = (int) ($_POST['id'] ?? 0);
$returnTab = trim((string) ($_POST['return_tab'] ?? 'profil'));
if (!in_array($returnTab, ['profil', 'poster'], true)) {
    $returnTab = 'profil';
}
$redirectUrl = 'modules/umkm/dashboard.php?tab=' . $returnTab;

$pdo = get_db();
$stmtChk = $pdo->prepare('SELECT id, umkm_id, photo_url, category FROM umkm_photos WHERE id = :id LIMIT 1');
$stmtChk->execute([':id' => $id]);
$existing = $stmtChk->fetch();

if (!$existing) {
    set_flash('danger', 'Foto galeri tidak ditemukan.');
    redirect($redirectUrl);
}
if ((int) $existing['umkm_id'] !== $umkmId) {
    render_forbidden('Anda tidak diperbolehkan menghapus foto milik UMKM lain.');
}

$stmtDel = $pdo->prepare('DELETE FROM umkm_photos WHERE id = :id AND umkm_id = :umkm_id');
$stmtDel->execute([':id' => $id, ':umkm_id' => $umkmId]);

// Hapus file fisik bila tersimpan di folder assets/uploads/umkm/
$rel = ltrim((string) $existing['photo_url'], '/\\');
if (str_starts_with($rel, 'assets/uploads/umkm/')) {
    $abs = dirname(__DIR__, 2) . '/' . $rel;
    if (is_file($abs)) {
        @unlink($abs);
    }
}

set_flash('success', 'Foto berhasil dihapus dari galeri usaha.');
redirect($redirectUrl);
