<?php
/**
 * Ajukan / Ubah Info Knowledge Base Usaha oleh Admin UMKM (Status awal: pending)
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$id = (int) ($_POST['id'] ?? 0);
$title = trim((string) ($_POST['title'] ?? ''));
$category = trim((string) ($_POST['category'] ?? 'katalog_produk'));
$keywords = trim((string) ($_POST['keywords'] ?? ''));
$content = trim((string) ($_POST['content'] ?? ''));

$allowedCats = array_keys(kb_category_labels());
if (!in_array($category, $allowedCats, true)) {
    $category = 'katalog_produk';
}
if ($title === '' || $keywords === '' || $content === '') {
    set_flash('danger', 'Judul, kata kunci, dan isi informasi KB wajib dilengkapi.');
    redirect('modules/umkm/dashboard.php?tab=kb');
}

$pdo = get_db();

if ($id > 0) {
    $stmtChk = $pdo->prepare('SELECT id, umkm_id FROM knowledge_entries WHERE id = :id LIMIT 1');
    $stmtChk->execute([':id' => $id]);
    $existing = $stmtChk->fetch();
    if (!$existing) {
        set_flash('danger', 'Entri Knowledge Base tidak ditemukan.');
        redirect('modules/umkm/dashboard.php?tab=kb');
    }
    if ((int) $existing['umkm_id'] !== $umkmId) {
        render_forbidden('Anda tidak diperbolehkan mengubah Knowledge Base milik UMKM lain.');
    }

    $stmtUpd = $pdo->prepare("
        UPDATE knowledge_entries
        SET title = :title, category = :category, keywords = :keywords, content = :content,
            verification_status = 'pending', is_active = 0
        WHERE id = :id AND umkm_id = :umkm_id
    ");
    $stmtUpd->execute([
        ':title' => $title,
        ':category' => $category,
        ':keywords' => $keywords,
        ':content' => $content,
        ':id' => $id,
        ':umkm_id' => $umkmId,
    ]);
    set_flash('success', 'Perubahan info Knowledge Base dikirim ulang untuk verifikasi Super Admin.');
} else {
    $code = 'KB-U' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $stmtIns = $pdo->prepare("
        INSERT INTO knowledge_entries (code, owner_role, umkm_id, title, category, keywords, content, verification_status, is_active)
        VALUES (:code, 'umkm_admin', :umkm_id, :title, :category, :keywords, :content, 'pending', 0)
    ");
    $stmtIns->execute([
        ':code' => $code,
        ':umkm_id' => $umkmId,
        ':title' => $title,
        ':category' => $category,
        ':keywords' => $keywords,
        ':content' => $content,
    ]);
    set_flash('success', 'Pengajuan info Knowledge Base berhasil dikirim untuk verifikasi Super Admin.');
}

redirect('modules/umkm/dashboard.php?tab=kb');
